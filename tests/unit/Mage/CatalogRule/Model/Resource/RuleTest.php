<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\CatalogRule\Model\Resource;

use PHPUnit\Framework\Attributes\Group;
use Carbon\Carbon;
use Mage;
use Mage_Catalog_Helper_Product_Flat;
use Mage_CatalogRule_Model_Resource_Rule as Subject;
use Mage_CatalogRule_Model_Rule;
use Mage_Core_Model_Factory;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogRule\Model\Resource\RuleTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;
use Varien_Db_Adapter_Pdo_Mysql;

/**
 * The time window and the price actions insertRuleData() indexes for a rule, against the database
 *
 * A missing From or To date means no limit (0); a date that is set is stored as Mage_Core_Model_Date::gmtTimestamp()
 * gives it, the To date plus one day minus a second. Each test runs in a transaction that is rolled back. Without a
 * database connection the tests are skipped.
 */
final class RuleTest extends OpenMageTest
{
    use RuleTrait;

    private static Varien_Db_Adapter_Pdo_Mysql $adapter;

    private Subject $subject;

    /**
     * Temporary flat product tables a test created
     *
     * @var list<string>
     */
    private array $flatTables = [];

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
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::$adapter->beginTransaction();
        $this->subject = Mage::getResourceModel('catalogrule/rule');
    }

    protected function tearDown(): void
    {
        self::$adapter->rollBack();
        foreach ($this->flatTables as $table) {
            self::$adapter->query('DROP TEMPORARY TABLE IF EXISTS ' . self::$adapter->quoteIdentifier($table));
        }

        $this->flatTables = [];
        parent::tearDown();
    }

    /**
     * With the flat catalog, the price actions reach the SQL as string literals
     *
     * The operator list is extended as an extension could, by codes containing quote characters, so the SQL gets
     * values it has to escape. The index must hold them as they are.
     */
    #[Group('Model')]
    public function testInsertRuleDataStoresThePriceActionsLiterallyWithTheFlatCatalog(): void
    {
        $websiteId = (int) Mage::app()->getDefaultStoreView()->getWebsiteId();
        $productId = $this->createProduct();
        $this->createFlatTables($websiteId, $productId);
        $action = "a'||'b";
        $subAction = "c\\'||'d";
        $rule = $this->createRule(
            null,
            null,
            ['simple_action' => $action, 'sub_is_enable' => 1, 'sub_simple_action' => $subAction],
            [$action => 'Extension action', $subAction => 'Extension subproduct action'],
        );

        $this->createFlatSubject()->insertRuleData($rule, [$websiteId], [$productId => [$websiteId => true]]);

        self::assertSame([[$action, $subAction]], $this->getActions((int) $rule->getId()));
    }

    /**
     * A rule stored with a price action that is not a known code is not indexed, with or without the flat catalog
     */
    #[Group('Model')]
    public function testInsertRuleDataSkipsARuleWithAnUnknownPriceAction(): void
    {
        $websiteId = (int) Mage::app()->getDefaultStoreView()->getWebsiteId();
        $productId = $this->createProduct();
        $this->createFlatTables($websiteId, $productId);
        $rule = $this->createRule(null, null, ['simple_action' => "a'||'b"]);

        $this->subject->insertRuleData($rule, [$websiteId], [$productId => [$websiteId => true]]);
        $this->createFlatSubject()->insertRuleData($rule, [$websiteId], [$productId => [$websiteId => true]]);

        self::assertSame([], $this->getActions((int) $rule->getId()));
    }

    #[DataProvider('provideRuleDates')]
    #[Group('Model')]
    public function testInsertRuleDataIndexesTheRuleWindow(null|int|string $fromDays, null|int|string $toDays): void
    {
        $websiteId = (int) Mage::app()->getDefaultStoreView()->getWebsiteId();
        $productId = $this->createProduct();
        $fromDate = $this->getDate($fromDays);
        $toDate = $this->getDate($toDays);
        $rule = $this->createRule($fromDate, $toDate);

        $this->subject->insertRuleData($rule, [$websiteId], [$productId => [$websiteId => true]]);

        $toTime = $this->getTimestamp($toDate);
        self::assertSame(
            [[$this->getTimestamp($fromDate), $toTime === 0 ? 0 : $toTime + Subject::SECONDS_IN_DAY - 1]],
            $this->getWindows((int) $rule->getId()),
        );
    }

    private function getDate(null|int|string $days): ?string
    {
        return is_int($days) ? Carbon::now()->addDays($days)->format('Y-m-d') : $days;
    }

    /**
     * What the rule index stores for a date: 0 without one
     */
    private function getTimestamp(?string $date): int
    {
        if ($date === null || $date === '') {
            return 0;
        }

        return (int) Mage::getModel('core/date')->gmtTimestamp(Carbon::parse($date)->getTimestamp());
    }

    private function createProduct(): int
    {
        $resource = Mage::getResourceSingleton('catalog/product');
        $table = $this->subject->getTable('catalog/product');
        self::$adapter->insert($table, [
            'entity_type_id'   => (int) $resource->getTypeId(),
            'attribute_set_id' => (int) $resource->getEntityType()->getDefaultAttributeSetId(),
            'type_id'          => 'simple',
            'sku'              => uniqid('catalogrule-test-'),
        ]);

        return (int) self::$adapter->lastInsertId($table);
    }

    /**
     * @param array<string, mixed>  $actions        price action fields that replace the default by_percent action
     * @param array<string, string> $extraOperators price action codes the rule accepts besides the core ones
     */
    private function createRule(
        ?string $fromDate,
        ?string $toDate,
        array $actions = [],
        array $extraOperators = [],
    ): Mage_CatalogRule_Model_Rule {
        $actions += ['simple_action' => 'by_percent'];
        $table = $this->subject->getMainTable();
        self::$adapter->insert($table, [
            'name'                  => 'catalogrule test',
            'is_active'             => 1,
            'conditions_serialized' => '',
            'actions_serialized'    => '',
            'discount_amount'       => 10,
        ] + $actions);

        if ($extraOperators === []) {
            $rule = Mage::getModel('catalogrule/rule');
        } else {
            $rule = $this->getMockBuilder(Mage_CatalogRule_Model_Rule::class)
                ->onlyMethods(['getActionOperators'])
                ->getMock();
            $rule->method('getActionOperators')
                ->willReturn((new Mage_CatalogRule_Model_Rule())->getActionOperators() + $extraOperators);
        }

        return $rule->setData([
            'rule_id'               => (int) self::$adapter->lastInsertId($table),
            'from_date'             => $fromDate,
            'to_date'               => $toDate,
            'customer_group_ids'    => [0],
            'sort_order'            => 0,
            'discount_amount'       => 10,
            'stop_rules_processing' => 0,
        ] + $actions);
    }

    /**
     * The resource model with the flat product catalog enabled and built
     */
    private function createFlatSubject(): Subject
    {
        $flat = $this->createMock(Mage_Catalog_Helper_Product_Flat::class);
        $flat->method('isEnabled')->willReturn(true);
        $flat->method('isBuiltAllStores')->willReturn(true);

        $factory = $this->createMock(Mage_Core_Model_Factory::class);
        $factory->method('getHelper')->willReturn($flat);

        $subject = Mage::getResourceModel('catalogrule/rule', ['factory' => $factory]);
        self::assertInstanceOf(Subject::class, $subject);

        return $subject;
    }

    /**
     * Temporary flat product tables, holding the product, for the store views of the website
     *
     * A temporary table needs no commit, so the transaction of the test stays intact. It hides a real flat table of
     * the same name from this connection only.
     */
    private function createFlatTables(int $websiteId, int $productId): void
    {
        foreach (Mage::app()->getStores(false) as $store) {
            if ((int) $store->getWebsiteId() !== $websiteId) {
                continue;
            }

            $table = $this->subject->getTable('catalog/product_flat') . '_' . (int) $store->getId();
            self::$adapter->query(
                'CREATE TEMPORARY TABLE ' . self::$adapter->quoteIdentifier($table)
                . ' (entity_id INT UNSIGNED NOT NULL PRIMARY KEY)',
            );
            $this->flatTables[] = $table;
            self::$adapter->insert($table, ['entity_id' => $productId]);
        }
    }

    /**
     * @return array<int, array{0: null|string, 1: null|string}>
     */
    private function getActions(int $ruleId): array
    {
        $select = self::$adapter->select()
            ->from($this->subject->getTable('catalogrule/rule_product'), ['action_operator', 'sub_simple_action'])
            ->where('rule_id = ?', $ruleId);

        return array_map(
            static fn(array $row): array => [$row['action_operator'], $row['sub_simple_action']],
            self::$adapter->fetchAll($select),
        );
    }

    /**
     * @return array<int, array{0: int, 1: int}>
     */
    private function getWindows(int $ruleId): array
    {
        $select = self::$adapter->select()
            ->from($this->subject->getTable('catalogrule/rule_product'), ['from_time', 'to_time'])
            ->where('rule_id = ?', $ruleId);

        return array_map(
            static fn(array $row): array => [(int) $row['from_time'], (int) $row['to_time']],
            self::$adapter->fetchAll($select),
        );
    }
}
