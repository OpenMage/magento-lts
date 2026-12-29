<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use Generator;
use Mage;
use Mage_Bundle_Model_Product_Type as Subject;
use Mage_Catalog_Model_Product;
use Mage_Core_Exception;
use Mage_Core_Model_Config;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

/**
 * Mage_Bundle_Model_Product_Type::save() updated or deleted the option or selection a posted option_id or
 * selection_id named, and moved it to the bundle being saved, whichever product it belonged to. Ids of
 * another product's options and selections are now refused before anything is saved.
 */
final class TypeSaveOwnershipTest extends OpenMageTest
{
    private const PRODUCT_ID = 5;

    private const OTHER_PRODUCT_ID = 6;

    private const OWN_OPTION_ID = 11;

    private const FOREIGN_OPTION_ID = 21;

    private const OWN_SELECTION_ID = 31;

    private const FOREIGN_SELECTION_ID = 41;

    private const SINGLETONS = [
        '_resource_singleton/bundle/option',
        '_resource_singleton/bundle/selection',
    ];

    /** @var array<mixed> */
    private array $classNameCache;

    protected function setUp(): void
    {
        parent::setUp();
        $property = $this->getClassNameCacheProperty();
        $this->classNameCache = $property->getValue(Mage::getConfig());
        $cache = $this->classNameCache;
        $cache['global/models']['bundle']['option'] = TypeSaveOptionStub::class;
        $cache['global/models']['bundle']['selection'] = TypeSaveSelectionStub::class;
        $cache['global/models']['bundle_resource']['option'] = TypeSaveOptionResourceStub::class;
        $cache['global/models']['bundle_resource']['selection'] = TypeSaveSelectionResourceStub::class;
        $cache['global/models']['bundle_resource']['bundle'] = TypeSaveBundleResourceStub::class;
        $property->setValue(Mage::getConfig(), $cache);
        $this->reset();
    }

    protected function tearDown(): void
    {
        $this->getClassNameCacheProperty()->setValue(Mage::getConfig(), $this->classNameCache);
        $this->reset();
        parent::tearDown();
    }

    /**
     * @param list<array<string, mixed>>       $options
     * @param list<list<array<string, mixed>>> $selections
     */
    #[DataProvider('provideForeignRows')]
    public function testForeignIdIsRefusedBeforeAnythingIsSaved(array $options, array $selections, string $message): void
    {
        try {
            $this->save($options, $selections);
            self::fail('The id of another product was accepted.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame($message, $mageCoreException->getMessage());
        }

        self::assertSame([], TypeSaveStubs::$options);
        self::assertSame([], TypeSaveStubs::$selections);
    }

    public static function provideForeignRows(): Generator
    {
        $newOption = ['option_id' => '', 'title' => 'New', 'type' => 'select', 'required' => '1', 'position' => '0', 'delete' => ''];
        $ownOption = ['option_id' => (string) self::OWN_OPTION_ID] + $newOption;
        $selection = ['selection_id' => '', 'product_id' => '7', 'delete' => ''];
        $optionMessage = sprintf('The bundle option with ID "%d" belongs to another product.', self::FOREIGN_OPTION_ID);
        $selectionMessage = sprintf('The bundle selection with ID "%d" belongs to another product.', self::FOREIGN_SELECTION_ID);

        yield 'update of an option' => [
            [$newOption, ['option_id' => (string) self::FOREIGN_OPTION_ID] + $newOption],
            [],
            $optionMessage,
        ];
        yield 'deletion of an option' => [
            [$newOption, ['option_id' => (string) self::FOREIGN_OPTION_ID, 'delete' => '1'] + $newOption],
            [],
            $optionMessage,
        ];
        yield 'option id with trailing text, as MySQL reads it' => [
            [['option_id' => self::FOREIGN_OPTION_ID . 'x'] + $newOption],
            [],
            $optionMessage,
        ];
        yield 'update of a selection' => [
            [$ownOption],
            [[$selection, ['selection_id' => (string) self::FOREIGN_SELECTION_ID] + $selection]],
            $selectionMessage,
        ];
        yield 'deletion of a selection' => [
            [$ownOption],
            [[['selection_id' => (string) self::FOREIGN_SELECTION_ID, 'delete' => '1'] + $selection]],
            $selectionMessage,
        ];
    }

    public function testNonScalarIdIsRefused(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Invalid bundle option or selection ID.');

        $this->save([['option_id' => [self::OWN_OPTION_ID], 'title' => 'Own', 'delete' => '']], []);
    }

    public function testOwnAndNewRowsAreSaved(): void
    {
        $this->save(
            [
                ['option_id' => (string) self::OWN_OPTION_ID, 'title' => 'Own', 'delete' => ''],
                ['option_id' => '', 'title' => 'New', 'delete' => ''],
            ],
            [
                [['selection_id' => (string) self::OWN_SELECTION_ID, 'product_id' => '7', 'delete' => '']],
                [['selection_id' => '', 'product_id' => '8', 'delete' => '']],
            ],
        );

        self::assertCount(2, TypeSaveStubs::$options);
        self::assertSame(self::OWN_OPTION_ID, TypeSaveStubs::$options[0]['data']['option_id']);
        self::assertSame(self::PRODUCT_ID, TypeSaveStubs::$options[0]['data']['parent_id']);
        self::assertArrayNotHasKey('option_id', TypeSaveStubs::$options[1]['data']);

        self::assertCount(2, TypeSaveStubs::$selections);
        self::assertSame(self::OWN_SELECTION_ID, TypeSaveStubs::$selections[0]['data']['selection_id']);
        self::assertSame(self::OWN_OPTION_ID, TypeSaveStubs::$selections[0]['data']['option_id']);
        self::assertSame(self::PRODUCT_ID, TypeSaveStubs::$selections[0]['data']['parent_product_id']);
        self::assertSame(1002, TypeSaveStubs::$selections[1]['data']['option_id']);
    }

    /**
     * @param list<array<string, mixed>>       $options
     * @param list<list<array<string, mixed>>> $selections
     */
    private function save(array $options, array $selections): void
    {
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId']);
        $product->method('getId')->willReturn(self::PRODUCT_ID);
        $product->setData([
            'store_id' => 0,
            'bundle_options_data' => $options,
            'bundle_selections_data' => $selections,
        ]);

        (new Subject())->save($product);
    }

    private function reset(): void
    {
        foreach (self::SINGLETONS as $key) {
            Mage::unregister($key);
        }

        TypeSaveStubs::reset();
        TypeSaveStubs::$optionOwners = [
            self::OWN_OPTION_ID => self::PRODUCT_ID,
            self::FOREIGN_OPTION_ID => self::OTHER_PRODUCT_ID,
        ];
        TypeSaveStubs::$selectionOwners = [
            self::OWN_SELECTION_ID => self::PRODUCT_ID,
            self::FOREIGN_SELECTION_ID => self::OTHER_PRODUCT_ID,
        ];
    }

    private function getClassNameCacheProperty(): ReflectionProperty
    {
        return new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
    }
}
