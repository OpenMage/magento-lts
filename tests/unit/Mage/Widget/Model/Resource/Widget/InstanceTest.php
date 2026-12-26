<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Widget\Model\Resource\Widget;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Core_Model_Config;
use Mage_Core_Model_Logger;
use Mage_Core_Model_Resource_Setup;
use Mage_Widget_Model_Resource_Widget_Instance as Subject;
use Mage_Widget_Model_Widget_Instance;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Widget\Model\Resource\Widget\InstanceTrait;
use Override;
use Throwable;
use Varien_Db_Adapter_Pdo_Mysql;
use Zend_Db_Expr;

/**
 * The layout update cleanups of the Mage_Widget 1.6.0.2 and 1.6.0.3 data upgrades, against the database
 *
 * Each test runs in a transaction that is rolled back. Without a database connection the tests are skipped.
 */
final class InstanceTest extends OpenMageTest
{
    use InstanceTrait;

    private const DECLARED_TYPE = 'cms/widget_page_link';

    private const UNDECLARED_TYPE = 'core/text_list';

    private const LOGGER_KEY = '_singleton/core/logger';

    private const UPGRADE_FILE = 'app/code/core/Mage/Widget/data/widget_setup/data-upgrade-1.6.0.1-1.6.0.2.php';

    private const PARAMETERS_UPGRADE_FILE = 'app/code/core/Mage/Widget/data/widget_setup/data-upgrade-1.6.0.2-1.6.0.3.php';

    private const VIEWED_TYPE = 'reports/product_widget_viewed';

    /**
     * Stored widget_parameters that are not a serialized array: they do not unserialize, or hold something else
     */
    private const UNREADABLE_PARAMETERS = ['not serialized', 'a:1:{s:1:"x";', 'N;', 'b:0;', 'b:1;', 's:1:"x";', 'i:1;', 'O:8:"stdClass":0:{}', ''];

    private static Subject $subject;

    private static Varien_Db_Adapter_Pdo_Mysql $adapter;

    private int $foreignKeyChecks = 1;

    /**
     * The design directory to restore, when a test reads themes from the fixtures
     */
    private ?string $designDir = null;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        try {
            $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
            if (!$adapter instanceof Varien_Db_Adapter_Pdo_Mysql) {
                self::markTestSkipped('Needs a MySQL database connection.');
            }

            $adapter->fetchOne('SELECT 1');
        } catch (Throwable $throwable) {
            self::markTestSkipped('Needs a database connection: ' . $throwable->getMessage());
        }

        self::$adapter = $adapter;
        self::$subject = Mage::getResourceModel('widget/widget_instance');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->foreignKeyChecks = (int) self::$adapter->fetchOne('SELECT @@FOREIGN_KEY_CHECKS');
        self::$adapter->beginTransaction();
    }

    protected function tearDown(): void
    {
        self::$adapter->rollBack();
        self::$adapter->query('SET FOREIGN_KEY_CHECKS = ' . $this->foreignKeyChecks);
        Mage::unregister(self::LOGGER_KEY);
        if ($this->designDir !== null) {
            Mage::getConfig()?->getOptions()->setData('design_dir', $this->designDir);
            $this->designDir = null;
        }

        parent::tearDown();
    }

    /**
     * Unexpected layout updates are reported before they are deleted, with their links and widget page rows;
     * expected ones, the widget instances and their page groups are kept, and a second run removes nothing.
     */
    #[Group('Model')]
    #[DataProvider('provideCleanupBatchData')]
    public function testDeleteUnexpectedLayoutUpdates(int $batchSize, bool $foreignKeyChecks): void
    {
        $declared   = $this->createInstance(self::DECLARED_TYPE);
        $tampered   = $this->createInstance(self::DECLARED_TYPE);
        $undeclared = $this->createInstance(self::UNDECLARED_TYPE);

        $unexpectedXml = Mage_Widget_Model_Widget_Instance::LAYOUT_UPDATE_UNEXPECTED_XML;
        $undeclaredType = Mage_Widget_Model_Widget_Instance::LAYOUT_UPDATE_UNDECLARED_TYPE;
        $templateXml = '<reference name="content"><block type="cms/widget_page_link" name="x">'
            . '<action method="setData"><name>template</name><value>page/html/header.phtml</value></action>'
            . '</block></reference>';

        // Interleaved, so batch boundaries fall between kept and removed updates
        $kept = [];
        $removed = [];
        $kept[] = $this->addLayoutUpdate($declared, $this->generatedXml(self::DECLARED_TYPE));
        $id = $this->addLayoutUpdate($tampered, '<reference name="content"><block type="core/text" name="x"/></reference>');
        $removed[$id] = [$tampered, self::DECLARED_TYPE, $unexpectedXml];
        $kept[] = $this->addLayoutUpdate($declared, '');
        $id = $this->addLayoutUpdate($undeclared, $this->generatedXml(self::UNDECLARED_TYPE));
        $removed[$id] = [$undeclared, self::UNDECLARED_TYPE, $undeclaredType];
        $kept[] = $this->addLayoutUpdate($undeclared, '');
        $kept[] = $this->addLayoutUpdate($tampered, $this->generatedXml(self::DECLARED_TYPE));
        $id = $this->addLayoutUpdate($tampered, $templateXml);
        $removed[$id] = [$tampered, self::DECLARED_TYPE, $unexpectedXml];

        if (!$foreignKeyChecks) {
            self::$adapter->query('SET FOREIGN_KEY_CHECKS = 0');
        }

        $reported = [];
        $deleted = self::$subject->deleteUnexpectedLayoutUpdates(function (array $removals) use (&$reported): void {
            foreach ($removals as $removal) {
                // Reported while the row still exists
                self::assertSame(1, $this->countRows('core/layout_update', $removal['layout_update_id']));
                $reported[$removal['layout_update_id']] = $removal;
            }
        }, $batchSize);

        self::assertSame(count($reported), $deleted);
        self::assertEqualsCanonicalizing(array_keys($removed), array_keys(array_intersect_key($reported, $removed + array_flip($kept))));

        foreach ($removed as $layoutUpdateId => [$instanceId, $type, $reason]) {
            $removal = $reported[$layoutUpdateId];
            self::assertSame($instanceId, $removal['instance_id']);
            self::assertSame($type, $removal['type']);
            self::assertSame($reason, $removal['reason']);
            self::assertSame('default', $removal['handle']);
            self::assertNotSame('', $removal['xml']);
            self::assertSame([['store_id' => 0, 'area' => 'frontend', 'package' => 'base', 'theme' => 'default']], $removal['links']);

            foreach (['core/layout_update', 'core/layout_link', 'widget/widget_instance_page_layout'] as $table) {
                self::assertSame(0, $this->countRows($table, $layoutUpdateId), $table);
            }
        }

        foreach ($kept as $layoutUpdateId) {
            foreach (['core/layout_update', 'core/layout_link', 'widget/widget_instance_page_layout'] as $table) {
                self::assertSame(1, $this->countRows($table, $layoutUpdateId), $table);
            }
        }

        foreach ([$declared, $tampered, $undeclared] as $instanceId) {
            self::assertSame(1, $this->countInstanceRows('widget/widget_instance', $instanceId));
        }

        self::assertSame(3, $this->countInstanceRows('widget/widget_instance_page', $tampered));

        self::assertSame(0, self::$subject->deleteUnexpectedLayoutUpdates(static function (): void {
            self::fail('A second run has nothing to remove.');
        }, $batchSize));
    }

    /**
     * Only linked layout updates without a widget instance whose XML the generator would not produce are reported; nothing is deleted.
     */
    #[Group('Model')]
    public function testReportUnownedLayoutUpdates(): void
    {
        $foreign = '<reference name="head"><action method="addJs"><script>test.js</script></action></reference>';
        $instance = $this->createInstance(self::DECLARED_TYPE);

        $unowned = $this->addLayoutUpdate(null, $foreign);
        $notReported = [
            $this->addLayoutUpdate(null, $this->generatedXml(self::DECLARED_TYPE)),
            $this->addLayoutUpdate(null, ''),
            $this->addLayoutUpdate(null, $foreign, false),
            $this->addLayoutUpdate($instance, $foreign),
        ];
        $unownedUndeclared = $this->addLayoutUpdate(null, $this->generatedXml(self::UNDECLARED_TYPE));

        $reported = [];
        $count = self::$subject->reportUnownedLayoutUpdates(static function (array $layoutUpdates) use (&$reported): void {
            foreach ($layoutUpdates as $layoutUpdate) {
                $reported[$layoutUpdate['layout_update_id']] = $layoutUpdate;
            }
        }, 1);

        self::assertSame(count($reported), $count);
        self::assertArrayHasKey($unowned, $reported);
        self::assertArrayHasKey($unownedUndeclared, $reported);
        self::assertSame($foreign, $reported[$unowned]['xml']);
        self::assertSame([['store_id' => 0, 'area' => 'frontend', 'package' => 'base', 'theme' => 'default']], $reported[$unowned]['links']);
        foreach ($notReported as $layoutUpdateId) {
            self::assertArrayNotHasKey($layoutUpdateId, $reported);
        }

        foreach ([$unowned, $unownedUndeclared, ...$notReported] as $layoutUpdateId) {
            self::assertSame(1, $this->countRows('core/layout_update', $layoutUpdateId));
        }
    }

    /**
     * The data upgrade logs each removal with its XML before deleting it, and logs unowned layout updates it keeps.
     */
    #[Group('Model')]
    public function testDataUpgrade(): void
    {
        $messages = [];
        $logger = $this->createMock(Mage_Core_Model_Logger::class);
        $logger->method('log')->willReturnCallback(static function (string $message, $level, string $file) use (&$messages): void {
            if ($file === 'widget_instance_cleanup.log') {
                $messages[] = $message;
            }
        });
        Mage::unregister(self::LOGGER_KEY);
        Mage::register(self::LOGGER_KEY, $logger);

        $tamperedXml = '<reference name="content"><block type="core/text" name="x"/></reference>';
        $removed = $this->addLayoutUpdate($this->createInstance(self::DECLARED_TYPE), $tamperedXml);
        $unowned = $this->addLayoutUpdate(null, '<remove name="content"/>');

        $setup = new Mage_Core_Model_Resource_Setup('widget_setup');
        $file = Mage::getBaseDir() . DS . self::UPGRADE_FILE;
        // Bound to the setup object, as Mage_Core_Model_Resource_Setup runs data upgrade files
        $result = (fn() => include $file)->call($setup);

        self::assertNotFalse($result);
        self::assertSame(0, $this->countRows('core/layout_update', $removed));
        self::assertSame(1, $this->countRows('core/layout_update', $unowned));

        $removalMessage = $this->findMessage($messages, sprintf('Removing layout update #%d ', $removed));
        self::assertStringContainsString('unexpected layout update XML. Review the widget instance and save it again', $removalMessage);
        self::assertStringContainsString(json_encode($tamperedXml, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $removalMessage);
        self::assertStringContainsString('belongs to no widget instance', $this->findMessage($messages, sprintf('Kept layout update #%d:', $unowned)));
    }

    /**
     * Undeclared parameters are removed from stored widget instances, and reported with the stored value first;
     * instances of undeclared types, parameters that are not a serialized array (whatever else they unserialize to)
     * and clean instances are left alone, and a second run changes nothing.
     */
    #[Group('Model')]
    #[DataProvider('provideParameterCleanupBatchData')]
    public function testRemoveUndeclaredInstanceParameters(int $batchSize): void
    {
        $dirtyParameters = ['page_size' => '5', 'customer_id' => '42', 'template' => 'reports/widget/viewed/content/viewed_list.phtml'];
        $unchanged = [
            $this->createInstance(self::DECLARED_TYPE, ['page_id' => '2', 'anchor_text' => 'About']),
            $this->createInstance(self::UNDECLARED_TYPE, ['text' => 'x']),
        ];
        foreach (self::UNREADABLE_PARAMETERS as $stored) {
            $unchanged[] = $this->createInstance(self::DECLARED_TYPE, $stored);
        }

        // After the unreadable ones, so a failure on them would leave it unchanged
        $dirty = $this->createInstance(self::VIEWED_TYPE, $dirtyParameters);
        $before = array_combine($unchanged, array_map($this->getStoredParameters(...), $unchanged));

        $reported = [];
        $updated = self::$subject->removeUndeclaredInstanceParameters(function (array $updates) use (&$reported): void {
            foreach ($updates as $update) {
                // Reported while the row still holds the old value
                self::assertSame($update['widget_parameters'], $this->getStoredParameters($update['instance_id']));
                $reported[$update['instance_id']] = $update;
            }
        }, $batchSize);

        self::assertSame(count($reported), $updated);
        self::assertArrayHasKey($dirty, $reported);
        self::assertSame(self::VIEWED_TYPE, $reported[$dirty]['type']);
        self::assertSame(['customer_id'], $reported[$dirty]['removed']);
        self::assertSame(serialize($dirtyParameters), $reported[$dirty]['widget_parameters']);
        self::assertSame(
            serialize(['page_size' => '5', 'template' => 'reports/widget/viewed/content/viewed_list.phtml']),
            $this->getStoredParameters($dirty),
        );

        foreach ($before as $instanceId => $stored) {
            self::assertArrayNotHasKey($instanceId, $reported);
            self::assertSame($stored, $this->getStoredParameters($instanceId));
        }

        self::assertSame(0, self::$subject->removeUndeclaredInstanceParameters(static function (): void {
            self::fail('A second run has nothing to change.');
        }, $batchSize));
    }

    /**
     * Stored layout updates are rebuilt in place without undeclared parameters, and reported with their XML first;
     * their id, handle, links and widget page rows are kept, and a second run changes nothing.
     */
    #[Group('Model')]
    #[DataProvider('provideParameterCleanupBatchData')]
    public function testRebuildLayoutUpdatesWithUndeclaredParameters(int $batchSize): void
    {
        $viewed = $this->createInstance(self::VIEWED_TYPE, ['page_size' => '5', 'customer_id' => '42']);
        $link = $this->createInstance(self::DECLARED_TYPE);
        $block = '<block type="' . self::VIEWED_TYPE . '" name="0123456789abcdef" template="reports/widget/viewed/column/viewed_default_list.phtml">';
        $dirtyXml = '<reference name="right">' . $block
            . '<action method="setData"><name>customer_id</name><value>42</value></action>'
            . '<action method="setData"><name>page_size</name><value>5</value></action>'
            . '</block></reference>';
        $cleanXml = '<reference name="right">' . $block
            . '<action method="setData"><name>page_size</name><value>5</value></action>'
            . '</block></reference>';

        // Interleaved, so batch boundaries fall between kept and rebuilt updates
        $unchanged = [];
        $unchanged[$this->addLayoutUpdate($link, $this->generatedXml(self::DECLARED_TYPE))] = $this->generatedXml(self::DECLARED_TYPE);
        $dirty = $this->addLayoutUpdate($viewed, $dirtyXml);
        $unchanged[$this->addLayoutUpdate($viewed, $cleanXml)] = $cleanXml;
        $unchanged[$this->addLayoutUpdate($viewed, '')] = '';
        $dirtyTwo = $this->addLayoutUpdate($viewed, $dirtyXml);

        $reported = [];
        $rebuilt = self::$subject->rebuildLayoutUpdatesWithUndeclaredParameters(function (array $updates) use (&$reported): void {
            foreach ($updates as $update) {
                // Reported while the row still holds the old XML
                self::assertSame($update['xml'], $this->getStoredXml($update['layout_update_id']));
                $reported[$update['layout_update_id']] = $update;
            }
        }, $batchSize);

        self::assertSame(count($reported), $rebuilt);
        foreach ([$dirty, $dirtyTwo] as $layoutUpdateId) {
            self::assertArrayHasKey($layoutUpdateId, $reported);
            self::assertSame($viewed, $reported[$layoutUpdateId]['instance_id']);
            self::assertSame(self::VIEWED_TYPE, $reported[$layoutUpdateId]['type']);
            self::assertSame(['customer_id'], $reported[$layoutUpdateId]['removed']);
            self::assertSame($dirtyXml, $reported[$layoutUpdateId]['xml']);
            self::assertSame($cleanXml, $reported[$layoutUpdateId]['new_xml']);
            self::assertSame($cleanXml, $this->getStoredXml($layoutUpdateId));
            foreach (['core/layout_update', 'core/layout_link', 'widget/widget_instance_page_layout'] as $table) {
                self::assertSame(1, $this->countRows($table, $layoutUpdateId), $table);
            }
        }

        foreach ($unchanged as $layoutUpdateId => $xml) {
            self::assertArrayNotHasKey($layoutUpdateId, $reported);
            self::assertSame($xml, $this->getStoredXml($layoutUpdateId));
        }

        self::assertSame(0, self::$subject->rebuildLayoutUpdatesWithUndeclaredParameters(static function (): void {
            self::fail('A second run has nothing to change.');
        }, $batchSize));
    }

    /**
     * A layout update shared by several widget instances is checked for each of them, whatever the batch size.
     */
    #[Group('Model')]
    #[DataProvider('provideParameterCleanupBatchData')]
    public function testSharedLayoutUpdatesAreCheckedForEveryOwner(int $batchSize): void
    {
        // In this order, so the owner that decides comes second for each shared layout update
        $link = $this->createInstance(self::DECLARED_TYPE);
        $undeclared = $this->createInstance(self::UNDECLARED_TYPE);
        $viewed = $this->createInstance(self::VIEWED_TYPE, ['page_size' => '5']);

        $dirtyXml = '<reference name="right"><block type="' . self::VIEWED_TYPE . '" name="abc">'
            . '<action method="setData"><name>customer_id</name><value>42</value></action>'
            . '</block></reference>';
        // Its first owner's type is not declared, so only its second owner can rebuild it
        $rebuilt = $this->addLayoutUpdate($undeclared, $dirtyXml);
        $this->linkLayoutUpdate($viewed, $rebuilt);
        // Its first owner would generate it, its second owner's type is not declared
        $removed = $this->addLayoutUpdate($link, $this->generatedXml(self::DECLARED_TYPE));
        $this->linkLayoutUpdate($undeclared, $removed);

        $rebuilds = [];
        self::$subject->rebuildLayoutUpdatesWithUndeclaredParameters(static function (array $updates) use (&$rebuilds): void {
            foreach ($updates as $update) {
                $rebuilds[$update['layout_update_id']] = $update;
            }
        }, $batchSize);

        self::assertArrayNotHasKey($removed, $rebuilds);
        self::assertSame($viewed, $rebuilds[$rebuilt]['instance_id'] ?? null);
        self::assertSame(['customer_id'], $rebuilds[$rebuilt]['removed']);

        $removals = [];
        self::$subject->deleteUnexpectedLayoutUpdates(static function (array $layoutUpdates) use (&$removals): void {
            foreach ($layoutUpdates as $layoutUpdate) {
                $removals[$layoutUpdate['layout_update_id']] = $layoutUpdate;
            }
        }, $batchSize);

        self::assertSame($undeclared, $removals[$removed]['instance_id'] ?? null);
        self::assertSame(0, $this->countRows('core/layout_update', $removed));
        self::assertSame(0, $this->countRows('widget/widget_instance_page_layout', $removed));
    }

    /**
     * Parameters that only the instance's theme declares, in its etc/widget.xml, are kept in the instance and its
     * layout updates; an instance of the same type in a theme that does not declare them loses them.
     */
    #[Group('Model')]
    public function testParameterCleanupReadsEachThemeDeclarations(): void
    {
        $this->useFixtureDesign();
        $parameters = ['page_size' => '5', 'show_title' => '1', 'customer_id' => '42'];
        $xml = '<reference name="right"><block type="' . self::VIEWED_TYPE . '" name="abc">'
            . '<action method="setData"><name>page_size</name><value>5</value></action>'
            . '<action method="setData"><name>show_title</name><value>1</value></action>'
            . '<action method="setData"><name>customer_id</name><value>42</value></action>'
            . '</block></reference>';

        // The theme that declares more first and last, so one list of declared parameters per type would fail either way
        $themes = ['acme/extended', 'acme/plain', 'acme/extended'];
        $instances = [];
        foreach ($themes as $index => $packageTheme) {
            $instanceId = $this->createInstance(self::VIEWED_TYPE, $parameters, $packageTheme);
            $instances[$index] = [$instanceId, $this->addLayoutUpdate($instanceId, $xml)];
        }

        self::$subject->removeUndeclaredInstanceParameters(null, 1);
        self::$subject->rebuildLayoutUpdatesWithUndeclaredParameters(null, 1);

        foreach ($themes as $index => $packageTheme) {
            [$instanceId, $layoutUpdateId] = $instances[$index];
            $kept = $packageTheme === 'acme/extended' ? ['page_size' => '5', 'show_title' => '1'] : ['page_size' => '5'];
            self::assertSame(serialize($kept), $this->getStoredParameters($instanceId), $packageTheme);

            $expectedXml = '<reference name="right"><block type="' . self::VIEWED_TYPE . '" name="abc">';
            foreach ($kept as $name => $value) {
                $expectedXml .= '<action method="setData"><name>' . $name . '</name><value>' . $value . '</value></action>';
            }

            self::assertSame($expectedXml . '</block></reference>', $this->getStoredXml($layoutUpdateId), $packageTheme);
        }
    }

    /**
     * The 1.6.0.3 data upgrade cleans both the instance and its layout update, and logs the previous values first.
     * It removes the layout updates of instances whose type is not declared now, whose parameters cannot be checked,
     * and leaves parameters that are not a serialized array as they are.
     */
    #[Group('Model')]
    public function testParametersDataUpgrade(): void
    {
        $messages = [];
        $logger = $this->createMock(Mage_Core_Model_Logger::class);
        $logger->method('log')->willReturnCallback(static function (string $message, $level, string $file) use (&$messages): void {
            if ($file === 'widget_instance_cleanup.log') {
                $messages[] = $message;
            }
        });
        Mage::unregister(self::LOGGER_KEY);
        Mage::register(self::LOGGER_KEY, $logger);

        $instance = $this->createInstance(self::VIEWED_TYPE, ['page_size' => '5', 'customer_id' => '42']);
        $dirtyXml = '<reference name="right"><block type="' . self::VIEWED_TYPE . '" name="abc">'
            . '<action method="setData"><name>customer_id</name><value>42</value></action>'
            . '<action method="setData"><name>page_size</name><value>5</value></action>'
            . '</block></reference>';
        $layoutUpdate = $this->addLayoutUpdate($instance, $dirtyXml);

        // A type whose module is disabled: which of its parameters are declared is not known now
        $undeclared = $this->createInstance(self::UNDECLARED_TYPE, ['text' => 'x']);
        $undeclaredXml = '<reference name="right"><block type="' . self::UNDECLARED_TYPE . '" name="abc">'
            . '<action method="setData"><name>text</name><value>x</value></action>'
            . '</block></reference>';
        $undeclaredLayoutUpdate = $this->addLayoutUpdate($undeclared, $undeclaredXml);

        $unreadable = [];
        foreach (self::UNREADABLE_PARAMETERS as $stored) {
            $unreadable[$this->createInstance(self::VIEWED_TYPE, $stored)] = $stored;
        }

        $setup = new Mage_Core_Model_Resource_Setup('widget_setup');
        $file = Mage::getBaseDir() . DS . self::PARAMETERS_UPGRADE_FILE;
        // Bound to the setup object, as Mage_Core_Model_Resource_Setup runs data upgrade files
        $result = (fn() => include $file)->call($setup);

        self::assertNotFalse($result);
        foreach ($unreadable as $instanceId => $stored) {
            self::assertSame($stored, $this->getStoredParameters($instanceId));
        }

        self::assertSame(0, $this->countRows('core/layout_update', $undeclaredLayoutUpdate));
        self::assertSame(serialize(['text' => 'x']), $this->getStoredParameters($undeclared));
        $removalMessage = $this->findMessage($messages, sprintf('Removing layout update #%d of widget instance #%d ', $undeclaredLayoutUpdate, $undeclared));
        self::assertStringContainsString('undeclared widget type', $removalMessage);
        self::assertStringContainsString(json_encode($undeclaredXml, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $removalMessage);

        self::assertSame(serialize(['page_size' => '5']), $this->getStoredParameters($instance));
        self::assertSame(
            '<reference name="right"><block type="' . self::VIEWED_TYPE . '" name="abc">'
            . '<action method="setData"><name>page_size</name><value>5</value></action>'
            . '</block></reference>',
            $this->getStoredXml($layoutUpdate),
        );

        $instanceMessage = $this->findMessage($messages, sprintf('Removing parameters ["customer_id"] from widget instance #%d ', $instance));
        self::assertStringContainsString('"customer_id\";s:2:\"42\"', $instanceMessage);
        $layoutMessage = $this->findMessage($messages, sprintf('Rebuilding layout update #%d of widget instance #%d ', $layoutUpdate, $instance));
        self::assertStringContainsString(json_encode($dirtyXml, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $layoutMessage);
    }

    private function getStoredParameters(int $instanceId): string
    {
        return (string) self::$adapter->fetchOne(
            self::$adapter->select()
                ->from(self::$subject->getMainTable(), ['widget_parameters'])
                ->where('instance_id = ?', $instanceId),
        );
    }

    private function getStoredXml(int $layoutUpdateId): string
    {
        return (string) self::$adapter->fetchOne(
            self::$adapter->select()
                ->from(self::$subject->getTable('core/layout_update'), ['xml'])
                ->where('layout_update_id = ?', $layoutUpdateId),
        );
    }

    /**
     * @param array<string, mixed>|string $parameters widget parameters, or the stored value as it is
     */
    private function createInstance(string $type, array|string $parameters = [], string $packageTheme = 'base/default'): int
    {
        $table = self::$subject->getMainTable();
        self::$adapter->insert($table, [
            'instance_type'     => $type,
            'package_theme'     => $packageTheme,
            'title'             => 'Layout update cleanup test',
            'store_ids'         => '0',
            'widget_parameters' => is_array($parameters) ? serialize($parameters) : $parameters,
            'sort_order'        => 0,
        ]);

        return (int) self::$adapter->lastInsertId($table);
    }

    /**
     * Add a layout update the way a widget instance page group stores it
     *
     * @param null|int $instanceId widget instance it belongs to, or null for none
     * @param bool     $linked     whether it is linked to a store and theme, so it renders
     */
    private function addLayoutUpdate(?int $instanceId, string $xml, bool $linked = true): int
    {
        $layoutUpdateTable = self::$subject->getTable('core/layout_update');
        self::$adapter->insert($layoutUpdateTable, ['handle' => 'default', 'xml' => $xml, 'sort_order' => 0]);
        $layoutUpdateId = (int) self::$adapter->lastInsertId($layoutUpdateTable);

        if ($linked) {
            self::$adapter->insert(self::$subject->getTable('core/layout_link'), [
                'store_id'         => 0,
                'area'             => 'frontend',
                'package'          => 'base',
                'theme'            => 'default',
                'layout_update_id' => $layoutUpdateId,
            ]);
        }

        if ($instanceId !== null) {
            $this->linkLayoutUpdate($instanceId, $layoutUpdateId);
        }

        return $layoutUpdateId;
    }

    /**
     * Make a layout update belong to a widget instance, through a page group of the instance
     */
    private function linkLayoutUpdate(int $instanceId, int $layoutUpdateId): void
    {
        $pageTable = self::$subject->getTable('widget/widget_instance_page');
        self::$adapter->insert($pageTable, [
            'instance_id'     => $instanceId,
            'page_group'      => 'all_pages',
            'layout_handle'   => 'default',
            'block_reference' => 'content',
            'page_for'        => 'all',
            'entities'        => '',
            'page_template'   => '',
        ]);
        self::$adapter->insert(self::$subject->getTable('widget/widget_instance_page_layout'), [
            'page_id'          => (int) self::$adapter->lastInsertId($pageTable),
            'layout_update_id' => $layoutUpdateId,
        ]);
    }

    /**
     * Read themes from tests/unit/fixtures/design, where the acme/extended theme declares one more widget parameter
     */
    private function useFixtureDesign(): void
    {
        $config = Mage::getConfig();
        self::assertInstanceOf(Mage_Core_Model_Config::class, $config);
        $options = $config->getOptions();
        $this->designDir = $options->getDesignDir();
        $options->setData('design_dir', dirname(__DIR__, 5) . DIRECTORY_SEPARATOR . 'fixtures' . DIRECTORY_SEPARATOR . 'design');
    }

    private function generatedXml(string $type): string
    {
        return '<reference name="content"><block type="' . $type . '" name="0123456789abcdef0123456789abcdef">'
            . '<action method="setData"><name>anchor_text</name><value>Fish &amp; chips</value></action>'
            . '</block></reference>';
    }

    private function countRows(string $table, int $layoutUpdateId): int
    {
        return (int) self::$adapter->fetchOne(
            self::$adapter->select()
                ->from(self::$subject->getTable($table), [new Zend_Db_Expr('COUNT(*)')])
                ->where('layout_update_id = ?', $layoutUpdateId),
        );
    }

    private function countInstanceRows(string $table, int $instanceId): int
    {
        return (int) self::$adapter->fetchOne(
            self::$adapter->select()
                ->from(self::$subject->getTable($table), [new Zend_Db_Expr('COUNT(*)')])
                ->where('instance_id = ?', $instanceId),
        );
    }

    /**
     * @param list<string> $messages
     */
    private function findMessage(array $messages, string $prefix): string
    {
        foreach ($messages as $message) {
            if (str_starts_with($message, $prefix)) {
                return $message;
            }
        }

        self::fail('No log message starts with ' . $prefix);
    }
}
