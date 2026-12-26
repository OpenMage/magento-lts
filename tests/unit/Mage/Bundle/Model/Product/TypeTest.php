<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Bundle_Model_Option;
use Mage_Bundle_Model_Product_Type as Subject;
use Mage_Bundle_Model_Resource_Option_Collection;
use Mage_Bundle_Model_Resource_Selection_Collection;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Type_Abstract;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Bundle\Model\Product\TypeTrait;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;
use Varien_Object;

final class TypeTest extends OpenMageTest
{
    use TypeTrait;

    /**
     * Selections are loaded by id without a product filter, so the buy request can name a selection
     * of another bundle. It must be refused instead of being added to this bundle.
     */
    #[Group('Model')]
    public function testPrepareForCartRefusesSelectionOfAnotherBundle(): void
    {
        $option = new Mage_Bundle_Model_Option();
        $option->setIdFieldName('option_id')->setId(1)->setRequired(0);

        $options = $this->createMock(Mage_Bundle_Model_Resource_Option_Collection::class);
        $options->method('getItems')->willReturn([1 => $option]);
        $options->method('getItemById')->willReturnCallback(fn(mixed $id) => (int) $id === 1 ? $option : null);
        $options->method('appendSelections')->willReturn([1 => $option]);

        // Selection 50 belongs to option 99 of another bundle
        $foreignSelection = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(20)->setSelectionId(50)->setOptionId(99)->setIsSalable(true);
        $selections = $this->createMock(Mage_Bundle_Model_Resource_Selection_Collection::class);
        $selections->method('getItems')->willReturn([$foreignSelection]);

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['getOptionsCollection', 'getSelectionsByIds'])
            ->getMock();
        $subject->method('getOptionsCollection')->willReturn($options);
        $subject->method('getSelectionsByIds')->willReturn($selections);

        $product = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(10)->setTypeId('bundle')->setStoreId(1);
        $product->setTypeInstance($subject, true);

        $result = $subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'bundle_option' => [1 => '50']]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame('Please specify product option(s).', $result);
    }

    /**
     * A selection posted under another option of the same bundle would satisfy that option's required check
     * without buying anything from it.
     */
    #[Group('Model')]
    public function testPrepareForCartRefusesSelectionPostedUnderAnotherOption(): void
    {
        $requiredOption = new Mage_Bundle_Model_Option();
        $requiredOption->setIdFieldName('option_id')->setId(1)->setRequired(1);
        $otherOption = new Mage_Bundle_Model_Option();
        $otherOption->setIdFieldName('option_id')->setId(2)->setRequired(0);
        $bundleOptions = [1 => $requiredOption, 2 => $otherOption];

        $options = $this->createMock(Mage_Bundle_Model_Resource_Option_Collection::class);
        $options->method('getItems')->willReturn($bundleOptions);
        $options->method('getItemById')->willReturnCallback(fn(mixed $id) => $bundleOptions[(int) $id] ?? null);
        $options->method('appendSelections')->willReturn($bundleOptions);

        // Selection 50 belongs to option 2, but is posted for the required option 1
        $selection = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(20)->setSelectionId(50)->setOptionId(2)->setIsSalable(true);
        $selections = $this->createMock(Mage_Bundle_Model_Resource_Selection_Collection::class);
        $selections->method('getItems')->willReturn([$selection]);

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['getOptionsCollection', 'getSelectionsByIds'])
            ->getMock();
        $subject->method('getOptionsCollection')->willReturn($options);
        $subject->method('getSelectionsByIds')->willReturn($selections);

        $product = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(10)->setTypeId('bundle')->setStoreId(1);
        $product->setTypeInstance($subject, true);

        $result = $subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'bundle_option' => [1 => '50']]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame('Please specify product option(s).', $result);
    }

    /**
     * A posted id that loads no selection must not count as a selection of its option: under a required
     * option it would let the bundle be added without anything from that option.
     */
    #[Group('Model')]
    public function testPrepareForCartRefusesUnknownSelectionUnderRequiredOption(): void
    {
        [$subject, $product] = $this->createBundle();

        $result = $subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'bundle_option' => [1 => '99999999', 2 => ['20']]]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame('Please specify product option(s).', $result);
    }

    /**
     * @param array<int, string|string[]> $bundleOption
     */
    #[Group('Model')]
    #[DataProvider('provideSeveralSelectionsForSingleChoiceOption')]
    public function testPrepareForCartRefusesSeveralSelectionsForSingleChoiceOption(array $bundleOption): void
    {
        [$subject, $product] = $this->createBundle();

        $result = $subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'bundle_option' => $bundleOption]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame('Please specify product option(s).', $result);
    }

    public static function provideSeveralSelectionsForSingleChoiceOption(): iterable
    {
        yield 'radio' => [[1 => ['10', '11']]];
        yield 'drop-down' => [[1 => '10', 3 => ['30', '31']]];
    }

    /**
     * @param array<mixed>               $bundleOption
     * @param null|array<int, list<int>> $expected
     */
    #[Group('Model')]
    #[DataProvider('provideBundleOptions')]
    public function testNormalizeBundleOptions(array $bundleOption, string $processMode, ?array $expected): void
    {
        [$subject, $product] = $this->createBundle();

        $result = (new ReflectionMethod($subject, '_normalizeBundleOptions'))->invoke(
            $subject,
            $bundleOption,
            $subject->getOptionsCollection($product),
            $processMode === Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame($expected, $result);
    }

    public static function provideBundleOptions(): iterable
    {
        $full = Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL;
        $lite = Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_LITE;

        yield 'radio id' => [[1 => '10'], $full, [1 => [10]]];
        yield 'radio id as integer' => [[1 => 10], $full, [1 => [10]]];
        yield 'radio one-element array' => [[1 => ['10']], $full, [1 => [10]]];
        yield 'checkbox and multiple select ids' => [[1 => '10', 2 => ['20', '21'], 4 => ['', '40']], $full, [1 => [10], 2 => [20, 21], 4 => [40]]];
        yield 'empty values are not selections' => [[1 => '', 2 => [], 3 => '0', 99 => ''], $full, []];
        yield 'radio with two ids' => [[1 => ['10', '11']], $full, null];
        yield 'drop-down with two ids' => [[3 => ['30', '31']], $full, null];
        yield 'repeated id' => [[2 => ['20', '20']], $full, null];
        yield 'trailing characters' => [[1 => '10x'], $full, null];
        yield 'negative id' => [[1 => '-10'], $full, null];
        yield 'nested array' => [[2 => [['20']]], $full, null];
        yield 'key that is not an option of the bundle' => [[1 => '10', 99 => '20'], $full, null];
        yield 'lite: invalid options are not selected' => [[1 => ['10', '11'], 2 => ['20'], 3 => '30x', 99 => '20'], $lite, [2 => [20]]];
    }

    /**
     * Items added to the cart before the buy request was validated must not be orderable.
     *
     * @param list<int> $selectionIds
     */
    #[Group('Model')]
    #[DataProvider('provideStoredSelections')]
    public function testCheckProductBuyState(array $selectionIds, ?string $expectedError): void
    {
        [$subject, $product] = $this->createBundle();
        $product->addCustomOption('bundle_selection_ids', serialize($selectionIds));
        $product->addCustomOption('info_buyRequest', serialize(['qty' => 1, 'bundle_option' => [1 => '99999999']]));

        if ($expectedError !== null) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage($expectedError);
        }

        self::assertSame($subject, $subject->checkProductBuyState($product));
    }

    public static function provideStoredSelections(): iterable
    {
        yield 'one selection per single-choice option' => [[10, 20, 21, 30], null];
        yield 'required option without selection' => [[20], 'Required options are not selected.'];
        yield 'two selections of a radio option' => [[10, 11], 'Please specify product option(s).'];
        yield 'two selections of a drop-down option' => [[10, 30, 31], 'Please specify product option(s).'];
    }

    /**
     * Bundle with a required radio option 1 (selections 10, 11), an optional checkbox option 2 (20, 21),
     * an optional drop-down option 3 (30, 31) and an optional multiple select option 4 (40)
     *
     * @return array{0: MockObject&Subject, 1: Mage_Catalog_Model_Product}
     */
    private function createBundle(): array
    {
        $bundleOptions = [];
        foreach ([1 => ['radio', 1], 2 => ['checkbox', 0], 3 => ['select', 0], 4 => ['multi', 0]] as $id => [$type, $required]) {
            $option = new Mage_Bundle_Model_Option();
            $option->setIdFieldName('option_id')->setId($id)->setType($type)->setRequired($required);
            $bundleOptions[$id] = $option;
        }

        $options = $this->createMock(Mage_Bundle_Model_Resource_Option_Collection::class);
        $options->method('getItems')->willReturn($bundleOptions);
        $options->method('getItemById')->willReturnCallback(fn(mixed $id) => $bundleOptions[(int) $id] ?? null);
        $options->method('appendSelections')->willReturn($bundleOptions);

        $selections = [];
        foreach ([10 => 1, 11 => 1, 20 => 2, 21 => 2, 30 => 3, 31 => 3, 40 => 4] as $selectionId => $optionId) {
            $selection = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['isSalable']);
            $selection->method('isSalable')->willReturn(true);
            $selection->setIdFieldName('entity_id')->setId($selectionId + 100)
                ->setSelectionId($selectionId)->setOptionId($optionId);
            $selections[$selectionId] = $selection;
        }

        $collectionOf = function (array $items): Mage_Bundle_Model_Resource_Selection_Collection {
            $collection = $this->createMock(Mage_Bundle_Model_Resource_Selection_Collection::class);
            $collection->method('getItems')->willReturn($items);
            $collection->method('getItemById')->willReturnCallback(fn(mixed $id) => $items[(int) $id] ?? null);
            return $collection;
        };

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['getOptionsCollection', 'getOptionsIds', 'getSelectionsByIds', 'getSelectionsCollection'])
            ->getMock();
        $subject->method('getOptionsCollection')->willReturn($options);
        $subject->method('getOptionsIds')->willReturn(array_keys($bundleOptions));
        $subject->method('getSelectionsCollection')->willReturn($collectionOf($selections));
        $subject->method('getSelectionsByIds')->willReturnCallback(
            fn(array $ids) => $collectionOf(array_intersect_key($selections, array_flip(array_map(intval(...), $ids)))),
        );

        $product = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(10)->setTypeId('bundle')->setStoreId(1);
        $product->setTypeInstance($subject, true);

        return [$subject, $product];
    }
}
