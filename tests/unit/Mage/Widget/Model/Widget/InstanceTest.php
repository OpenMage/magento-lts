<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Widget\Model\Widget;

use ArrayObject;
use Generator;
use Mage;
use Mage_Core_Exception;
use Mage_Core_Model_Config;
use Mage_Core_Model_Logger;
use Mage_Widget_Model_Widget_Instance as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Widget\Model\Widget\InstanceTrait;
use ReflectionMethod;

final class InstanceTest extends OpenMageTest
{
    use InstanceTrait;

    private const DECLARED_TYPE = 'cms/widget_page_link';

    private const LOGGER_KEY = '_singleton/core/logger';

    private const VIEWED_TYPE = 'reports/product_widget_viewed';

    /**
     * The design directory to restore, when a test reads themes from the fixtures
     */
    private ?string $designDir = null;

    protected function tearDown(): void
    {
        Mage::unregister(self::LOGGER_KEY);
        if ($this->designDir !== null) {
            Mage::getConfig()?->getOptions()->setData('design_dir', $this->designDir);
            $this->designDir = null;
        }

        parent::tearDown();
    }

    /**
     * @dataProvider provideUndeclaredTypeData
     * @group Model
     */
    public function testUndeclaredTypeIsRejected(string $type): void
    {
        $subject = $this->createSubject($type);

        self::assertFalse($subject->isTypeDeclared());
        self::assertSame('Wrong widget type specified.', $subject->validate());
        self::assertSame('', $subject->generateLayoutUpdateXml('content'));

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Wrong widget type specified.');
        $this->beforeSave($subject);
    }

    /**
     * An instance stored with an undeclared type can be loaded, but not saved again.
     *
     * @group Model
     */
    public function testStoredInstanceWithUndeclaredTypeCannotBeSaved(): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('widget/widget_instance');
        $subject->setData(['instance_id' => 12, 'type' => 'core/text_list', 'package_theme' => 'base/default']);

        self::assertFalse($subject->isTypeDeclared());

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Wrong widget type specified.');
        $this->beforeSave($subject);
    }

    /**
     * @group Model
     */
    public function testDeclaredTypeIsAccepted(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);

        self::assertTrue($subject->isTypeDeclared());
        self::assertTrue($subject->validate());
    }

    /**
     * The type as sent by the Settings tab ("-" instead of "/") still resolves.
     *
     * @group Model
     */
    public function testRequestTypeFormatIsAccepted(): void
    {
        self::assertTrue($this->createSubject('cms-widget_page_link')->isTypeDeclared());
    }

    /**
     * @dataProvider provideInvalidPageGroupData
     * @group Model
     */
    public function testInvalidPageGroupIsRejected(string $pageGroup, mixed $pageGroupData, string $message): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $subject->setPageGroups([['page_group' => $pageGroup, $pageGroup => $pageGroupData]]);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage($message);
        $this->beforeSave($subject);
    }

    /**
     * Generated XML for a declared type keeps its shape, and every interpolated value is escaped.
     *
     * @group Model
     */
    public function testGenerateLayoutUpdateXmlEscapesValues(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $subject->setWidgetParameters([
            'anchor_text' => 'Say "hi" & <b>bye</b>',
            'title'       => 'value',
            'template'    => 'ignored.phtml',
        ]);

        $xml = $subject->generateLayoutUpdateXml('content');
        $element = simplexml_load_string('<root>' . $xml . '</root>');

        self::assertNotFalse($element);
        self::assertCount(1, $element->xpath('/root/reference') ?? []);
        self::assertSame('content', (string) $element->reference['name']);
        self::assertCount(1, $element->xpath('//block') ?? []);
        self::assertSame(self::DECLARED_TYPE, (string) $element->reference->block['type']);
        self::assertNull($element->reference->block['template']);

        $actions = [];
        foreach ($element->reference->block->action as $action) {
            self::assertSame('setData', (string) $action['method']);
            $actions[(string) $action->name] = (string) $action->value;
        }

        self::assertSame(['anchor_text' => 'Say "hi" & <b>bye</b>', 'title' => 'value'], $actions);
    }

    /**
     * @group Model
     */
    public function testGenerateLayoutUpdateXmlRejectsSpecialCharacters(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);

        $this->expectException(Mage_Core_Exception::class);
        $subject->generateLayoutUpdateXml('content"');
    }

    /**
     * @dataProvider provideStoredLayoutUpdateXmlData
     * @group Model
     */
    public function testIsGeneratedLayoutUpdateXml(string $type, string $xml, bool $expected): void
    {
        self::assertSame($expected, $this->createSubject($type)->isGeneratedLayoutUpdateXml($xml));
    }

    /**
     * What generateLayoutUpdateXml() produces is always recognised, so the upgrade cleanup keeps it.
     *
     * @group Model
     */
    public function testGeneratedLayoutUpdateXmlIsRecognised(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $subject->setWidgetParameters(['anchor_text' => 'Say "hi" & <b>bye</b>', 'title' => 'value', 'page_id' => ['1', '2']]);

        self::assertTrue($subject->isGeneratedLayoutUpdateXml($subject->generateLayoutUpdateXml('content')));
    }

    /**
     * Parameter values are escaped as XML, so what the generator writes is well-formed, recognised, and gives the block the value back.
     *
     * @dataProvider provideWidgetParameterValueData
     * @group Model
     */
    public function testGeneratedLayoutUpdateXmlRoundTrips(string $value, string $expected): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $subject->setWidgetParameters(['anchor_text' => $value]);

        $xml = $subject->generateLayoutUpdateXml('content');
        $element = simplexml_load_string('<root>' . $xml . '</root>');

        self::assertNotFalse($element, $xml);
        self::assertSame($expected, (string) $element->reference->block->action->value);
        self::assertTrue($subject->isGeneratedLayoutUpdateXml($xml));
        self::assertSame(self::DECLARED_TYPE, $subject->getGeneratedLayoutUpdateBlockType($xml));
    }

    /**
     * @dataProvider provideLayoutUpdateRemovalReasonData
     * @group Model
     */
    public function testGetLayoutUpdateRemovalReason(string $type, string $xml, ?string $expected): void
    {
        self::assertSame($expected, $this->createSubject($type)->getLayoutUpdateRemovalReason($xml));
    }

    /**
     * The block type is read from the XML, whatever the instance's own type is.
     *
     * @group Model
     */
    public function testGetGeneratedLayoutUpdateBlockType(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);

        self::assertSame('core/text_list', $subject->getGeneratedLayoutUpdateBlockType('<reference name="content"><block type="core/text_list" name="abc"/></reference>'));
        self::assertNull($subject->getGeneratedLayoutUpdateBlockType(''));
        self::assertNull($subject->getGeneratedLayoutUpdateBlockType('<remove name="content"/>'));
    }

    /**
     * Generating nothing for an incomplete or undeclared instance is not logged; only the refused save is, once.
     *
     * @group Model
     */
    public function testGenerateLayoutUpdateXmlDoesNotLog(): void
    {
        $logger = $this->createMock(Mage_Core_Model_Logger::class);
        $logger->expects(self::never())->method('log');
        Mage::unregister(self::LOGGER_KEY);
        Mage::register(self::LOGGER_KEY, $logger);

        /** @var Subject $incomplete */
        $incomplete = Mage::getModel('widget/widget_instance');
        self::assertSame('', $incomplete->generateLayoutUpdateXml('content'));

        $undeclared = $this->createSubject('core/text_list');
        $undeclared->setId(12);
        self::assertSame('', $undeclared->generateLayoutUpdateXml('content'));
    }

    /**
     * @group Model
     */
    public function testRefusedSaveIsLoggedOnce(): void
    {
        $logger = $this->createMock(Mage_Core_Model_Logger::class);
        $logger->expects(self::once())->method('log');
        Mage::unregister(self::LOGGER_KEY);
        Mage::register(self::LOGGER_KEY, $logger);

        $subject = $this->createSubject('core/text_list');
        $subject->setPageGroups([['page_group' => 'all_pages', 'all_pages' => ['page_id' => 0, 'for' => 'all', 'block' => 'content', 'template' => '']]]);

        $this->expectException(Mage_Core_Exception::class);
        $this->beforeSave($subject);
    }

    /**
     * A page group code that is not a string is rejected, not used as an array offset.
     *
     * @group Model
     */
    public function testPageGroupCodeMustBeAString(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $subject->setPageGroups([['page_group' => ['all_pages']]]);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Wrong widget display option specified.');
        $this->beforeSave($subject);
    }

    /**
     * @group Model
     */
    public function testValidatePageGroupSkipsEntriesWithoutData(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $data = ['page_id' => 0, 'for' => 'all', 'block' => 'content', 'template' => ''];

        self::assertNull($subject->validatePageGroup('all_pages'));
        self::assertNull($subject->validatePageGroup(['all_pages' => $data]));
        self::assertNull($subject->validatePageGroup(['page_group' => 'all_pages']));
        self::assertSame($data, $subject->validatePageGroup(['page_group' => 'all_pages', 'all_pages' => $data]));
    }

    /**
     * @dataProvider provideEntityIdsData
     * @group Model
     */
    public function testNormalizeEntityIds(mixed $entities, ?string $expected): void
    {
        self::assertSame($expected, $this->createSubject(self::DECLARED_TYPE)->normalizeEntityIds($entities));
    }

    /**
     * @return Generator<string, array{mixed, null|string}>
     */
    public static function provideEntityIdsData(): Generator
    {
        yield 'single id' => ['12', '12'];
        yield 'list posted by the chooser' => ['12,7,1033', '12,7,1033'];
        yield 'whitespace around ids' => [' 12 , 7 ,1033 ', '12,7,1033'];
        yield 'integer' => [12, '12'];
        yield 'empty string' => ['', ''];
        yield 'whitespace only' => ['  ', ''];
        yield 'markup' => ['1"><img src=x onerror=alert(1)>', null];
        yield 'quote after id' => ['1"', null];
        yield 'trailing comma' => ['1,2,', null];
        yield 'empty item' => ['1,,2', null];
        yield 'negative id' => ['-1', null];
        yield 'decimal id' => ['1.5', null];
        yield 'trailing newline only after an id' => ["1\nx", null];
        yield 'negative integer' => [-1, null];
        yield 'array' => [['1'], null];
        yield 'null' => [null, null];
    }

    /**
     * @dataProvider provideInvalidEntitiesData
     * @group Model
     */
    public function testSpecificPageGroupWithInvalidEntitiesIsRejected(mixed $entities): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $subject->setPageGroups([$this->createSpecificProductsPageGroup($entities)]);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Wrong widget display option specified.');
        $this->beforeSave($subject);
    }

    /**
     * @return Generator<string, array{mixed}>
     */
    public static function provideInvalidEntitiesData(): Generator
    {
        yield 'markup' => ['1"><img src=x onerror=alert(1)>'];
        yield 'quote' => ['1"'];
        yield 'array' => [['1']];
    }

    /**
     * The controller pre-check and _beforeSave() share validatePageGroup(), which returns the normalised ids.
     *
     * @group Model
     */
    public function testValidatePageGroupNormalizesEntities(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $pageGroup = $this->createSpecificProductsPageGroup(' 5, 6 ');

        self::assertSame('5,6', $subject->validatePageGroup($pageGroup)['entities'] ?? null);
    }

    /**
     * @group Model
     */
    public function testSpecificPageGroupStoresNormalizedEntities(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $subject->setPageGroups([$this->createSpecificProductsPageGroup(' 5, 6 ')]);

        $this->beforeSave($subject);

        $pageGroups = $subject->getDataByKey('page_groups');
        self::assertSame('5,6', $pageGroups[0]['entities']);
        self::assertSame(['PRODUCT_5', 'PRODUCT_6'], $pageGroups[0]['layout_handle_updates']);
    }

    /**
     * The declared parameters are the children of the type's <parameters> in widget.xml.
     *
     * @group Model
     */
    public function testGetDeclaredParameterNames(): void
    {
        self::assertSame(['page_id', 'anchor_text', 'title', 'template'], $this->createSubject(self::DECLARED_TYPE)->getDeclaredParameterNames());
        self::assertSame(['page_size', 'template'], $this->createSubject('reports/product_widget_viewed')->getDeclaredParameterNames());
        self::assertSame([], $this->createSubject('core/text_list')->getDeclaredParameterNames());
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $expected
     * @dataProvider provideUndeclaredParameterData
     * @group Model
     */
    public function testFilterWidgetParameters(string $type, array $parameters, array $expected): void
    {
        self::assertSame($expected, $this->createSubject($type)->filterWidgetParameters($parameters));
    }

    /**
     * Only declared parameters reach the block through setData(), whatever the instance holds.
     *
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $expected
     * @dataProvider provideUndeclaredParameterData
     * @group Model
     */
    public function testGenerateLayoutUpdateXmlSetsOnlyDeclaredParameters(string $type, array $parameters, array $expected): void
    {
        $subject = $this->createSubject($type);
        $subject->setWidgetParameters($parameters);

        $xml = $subject->generateLayoutUpdateXml('content');
        if (!$subject->isTypeDeclared()) {
            self::assertSame('', $xml);
            return;
        }

        unset($expected['template']);
        $expected = array_map(static fn($value) => is_array($value) ? implode(',', $value) : $value, $expected);
        self::assertSame($expected, $this->getSetDataActions($xml));
    }

    /**
     * Saving drops undeclared parameters, whether they were just posted or stored by an older release, and logs their names once,
     * even when logging is off (as it is by default).
     *
     * @dataProvider provideStoredParametersData
     * @group Model
     */
    public function testBeforeSaveDropsUndeclaredParameters(bool $serialized): void
    {
        $messages = $this->collectLogMessages();

        $parameters = ['page_size' => '5', 'customer_id' => '42', 'template' => 'reports/widget/viewed/content/viewed_list.phtml'];
        $subject = $this->createSubject(self::VIEWED_TYPE);
        $subject->setId(7);
        $subject->setData('widget_parameters', $serialized ? serialize($parameters) : $parameters);
        $this->beforeSave($subject);

        self::assertSame(
            serialize(['page_size' => '5', 'template' => 'reports/widget/viewed/content/viewed_list.phtml']),
            $subject->getDataByKey('widget_parameters'),
        );
        self::assertSame(
            [['Dropped parameters ["customer_id"] of widget instance #7: its type "reports/product_widget_viewed" does not declare them in widget.xml.', true]],
            $messages->getArrayCopy(),
        );
    }

    /**
     * Stored parameters that are not a serialized array give the widget no parameters, and saving the instance writes them
     * back as they are, for review, instead of replacing them or failing; that is logged even when logging is off.
     *
     * @dataProvider provideUnreadableWidgetParametersData
     * @group Model
     */
    public function testUnreadableStoredParametersAreKept(string $stored): void
    {
        $messages = $this->collectLogMessages();

        $subject = $this->createSubject(self::VIEWED_TYPE);
        $subject->setId(7);
        $subject->setData('widget_parameters', $stored);

        self::assertNull($subject->unserializeWidgetParameters($stored));
        self::assertSame([], $subject->getWidgetParameters());
        self::assertSame([], $this->getSetDataActions($subject->generateLayoutUpdateXml('content')));

        $messages->exchangeArray([]);
        $this->beforeSave($subject);

        self::assertSame($stored, $subject->getDataByKey('widget_parameters'));
        self::assertSame(
            $stored === ''
                ? []
                : [['Saved the parameters of widget instance #7 unchanged: they are not a serialized array, so the widget uses none of them.', true]],
            $messages->getArrayCopy(),
        );
    }

    /**
     * @group Model
     */
    public function testUnserializeWidgetParameters(): void
    {
        $subject = $this->createSubject(self::VIEWED_TYPE);

        self::assertSame(['page_size' => '5'], $subject->unserializeWidgetParameters(serialize(['page_size' => '5'])));
        self::assertSame([], $subject->unserializeWidgetParameters(serialize([])));
    }

    /**
     * A parameter that only the instance's theme declares, in its etc/widget.xml, is kept on save and passed to the block;
     * an instance of the same type in another theme drops it.
     *
     * @group Model
     */
    public function testThemeDeclaresMoreParameters(): void
    {
        $this->useFixtureDesign();
        $this->collectLogMessages();
        $parameters = ['page_size' => '5', 'show_title' => '1', 'customer_id' => '42'];

        $extended = $this->createSubject(self::VIEWED_TYPE, 'acme/extended');
        $plain = $this->createSubject(self::VIEWED_TYPE, 'acme/plain');
        self::assertSame(['page_size', 'template', 'show_title'], $extended->getDeclaredParameterNames());
        self::assertSame(['page_size', 'template'], $plain->getDeclaredParameterNames());

        $extended->setWidgetParameters($parameters);
        $plain->setWidgetParameters($parameters);
        self::assertSame(['page_size' => '5', 'show_title' => '1'], $this->getSetDataActions($extended->generateLayoutUpdateXml('content')));
        self::assertSame(['page_size' => '5'], $this->getSetDataActions($plain->generateLayoutUpdateXml('content')));

        $this->beforeSave($extended);
        $this->beforeSave($plain);
        self::assertSame(serialize(['page_size' => '5', 'show_title' => '1']), $extended->getDataByKey('widget_parameters'));
        self::assertSame(serialize(['page_size' => '5']), $plain->getDataByKey('widget_parameters'));
    }

    /**
     * @return Generator<string, array{bool}>
     */
    public static function provideStoredParametersData(): Generator
    {
        yield 'posted as an array' => [false];
        yield 'stored serialized' => [true];
    }

    /**
     * Saving an instance with only declared parameters logs nothing and keeps them all.
     *
     * @group Model
     */
    public function testBeforeSaveKeepsDeclaredParameters(): void
    {
        $logger = $this->createMock(Mage_Core_Model_Logger::class);
        $logger->expects(self::never())->method('log');
        Mage::unregister(self::LOGGER_KEY);
        Mage::register(self::LOGGER_KEY, $logger);

        $parameters = ['page_id' => '2', 'anchor_text' => 'About', 'title' => 'About us', 'template' => 'cms/widget/link/link_block.phtml'];
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $subject->setWidgetParameters($parameters);
        $this->beforeSave($subject);

        self::assertSame(serialize($parameters), $subject->getDataByKey('widget_parameters'));
    }

    /**
     * A stored layout update is rebuilt without undeclared parameters; everything else in it is kept.
     *
     * @group Model
     */
    public function testRemoveUndeclaredParametersFromLayoutUpdateXml(): void
    {
        $type = 'reports/product_widget_viewed';
        $subject = $this->createSubject($type);
        $stored = '<reference name="right"><block type="' . $type . '" name="0123456789abcdef" template="reports/widget/viewed/column/viewed_default_list.phtml">'
            . '<action method="setData"><name>customer_id</name><value>42</value></action>'
            . '<action method="setData"><name>page_size</name><value>5 &amp; more</value></action>'
            . '<action method="setData"><name>cache_key</name><value>x</value></action>'
            . '</block></reference>';

        $result = $subject->removeUndeclaredParametersFromLayoutUpdateXml($stored);

        self::assertNotNull($result);
        self::assertSame(['customer_id', 'cache_key'], $result['removed']);
        self::assertSame(
            '<reference name="right"><block type="' . $type . '" name="0123456789abcdef" template="reports/widget/viewed/column/viewed_default_list.phtml">'
            . '<action method="setData"><name>page_size</name><value>5 &amp; more</value></action>'
            . '</block></reference>',
            $result['xml'],
        );
        self::assertTrue($subject->isGeneratedLayoutUpdateXml($result['xml']));
        self::assertNull($subject->removeUndeclaredParametersFromLayoutUpdateXml($result['xml']), 'A rebuilt layout update needs no further change');
    }

    /**
     * Layout updates that hold no undeclared parameter, or that are not the generated shape for the instance's type, are left alone.
     *
     * @group Model
     */
    public function testRemoveUndeclaredParametersFromLayoutUpdateXmlLeavesOtherXml(): void
    {
        $subject = $this->createSubject(self::DECLARED_TYPE);
        $clean = '<reference name="content"><block type="' . self::DECLARED_TYPE . '" name="abc">'
            . '<action method="setData"><name>page_id</name><value>2</value></action></block></reference>';
        $otherType = '<reference name="content"><block type="cms/widget_block" name="abc">'
            . '<action method="setData"><name>text</name><value>x</value></action></block></reference>';

        self::assertNull($subject->removeUndeclaredParametersFromLayoutUpdateXml($clean));
        self::assertNull($subject->removeUndeclaredParametersFromLayoutUpdateXml($otherType));
        self::assertNull($subject->removeUndeclaredParametersFromLayoutUpdateXml(''));
        self::assertNull($subject->removeUndeclaredParametersFromLayoutUpdateXml('<remove name="content"/>'));
        self::assertNull($this->createSubject('core/text_list')->removeUndeclaredParametersFromLayoutUpdateXml(
            '<reference name="content"><block type="core/text_list" name="abc"><action method="setData"><name>x</name><value>y</value></action></block></reference>',
        ));
    }

    /**
     * @return array<string, string>
     */
    private function getSetDataActions(string $xml): array
    {
        $element = simplexml_load_string('<root>' . $xml . '</root>');
        self::assertNotFalse($element, $xml);

        $actions = [];
        foreach ($element->xpath('//action') ?? [] as $action) {
            self::assertSame('setData', (string) $action['method']);
            $actions[(string) $action->name] = (string) $action->value;
        }

        return $actions;
    }

    /**
     * @return array<string, array<string, mixed>|string>
     */
    private function createSpecificProductsPageGroup(mixed $entities): array
    {
        return [
            'page_group'   => 'all_products',
            'all_products' => [
                'page_id'  => 0,
                'for'      => 'specific',
                'entities' => $entities,
                'block'    => 'content',
                'template' => '',
            ],
        ];
    }

    private function createSubject(string $type, string $packageTheme = 'base/default'): Subject
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('widget/widget_instance');
        $subject->setType($type)->setPackageTheme($packageTheme);

        return $subject;
    }

    /**
     * Collect what is logged, with whether it is written even when logging is off, instead of writing it
     *
     * @return ArrayObject<int, array{string, bool}>
     */
    private function collectLogMessages(): ArrayObject
    {
        /** @var ArrayObject<int, array{string, bool}> $messages */
        $messages = new ArrayObject();
        $logger = $this->createMock(Mage_Core_Model_Logger::class);
        $logger->method('log')->willReturnCallback(static function (string $message, mixed $level = null, mixed $file = '', mixed $forceLog = false) use ($messages): void {
            $messages[] = [$message, (bool) $forceLog];
        });
        Mage::unregister(self::LOGGER_KEY);
        Mage::register(self::LOGGER_KEY, $logger);

        return $messages;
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
        $options->setData('design_dir', dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'fixtures' . DIRECTORY_SEPARATOR . 'design');
    }

    private function beforeSave(Subject $subject): void
    {
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
    }
}
