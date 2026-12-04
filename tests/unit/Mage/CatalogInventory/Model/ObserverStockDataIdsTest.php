<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\CatalogInventory\Model;

use Generator;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_CatalogInventory_Model_Observer as Subject;
use Mage_CatalogInventory_Model_Stock_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Varien_Event;
use Varien_Event_Observer;
use Varien_Object;

/**
 * A product save copies the product's stock_data onto its stock item (catalog_product.create and update,
 * REST and the admin all end there). An item_id in stock_data made a new product's item update another
 * product's stock row and move it to the new product. product_id and stock_id must not point the row
 * elsewhere either, also when an extension's item reads its stock id from its data.
 */
final class ObserverStockDataIdsTest extends OpenMageTest
{
    private const ID_KEYS = ['item_id', 'product_id', 'stock_id'];

    private const NEW_PRODUCT_ID = 14;

    private const VICTIM_ITEM_ID = 12;

    private const VICTIM_PRODUCT_ID = 13;

    /**
     * @param array<string, mixed> $stockData
     */
    #[DataProvider('provideStockDataWithIds')]
    public function testNewProductGetsANewItem(array $stockData): void
    {
        $item = $this->createItemSpy($calls);
        $this->saveInventoryData($this->createProduct($stockData, $item));

        self::assertSame(1, $calls['saved']);
        self::assertSame([], $this->findIdKeys($calls['added']));
        self::assertNull($item->getId());
        self::assertSame(self::NEW_PRODUCT_ID, $item->getProductId());
        self::assertSame(1, $item->getStockId());
        self::assertSame(0, $item->getDataByKey('qty'));
        self::assertSame(0, $item->getDataByKey('is_in_stock'));
    }

    /**
     * @param array<string, mixed> $stockData
     */
    #[DataProvider('provideStockDataWithIds')]
    public function testExistingProductKeepsItsOwnItem(array $stockData): void
    {
        $item = $this->createItemSpy($calls);
        $item->setData(['item_id' => 5, 'product_id' => self::NEW_PRODUCT_ID, 'stock_id' => 1, 'qty' => 50]);
        $this->saveInventoryData($this->createProduct($stockData, $item));

        self::assertSame(1, $calls['saved']);
        self::assertSame([], $this->findIdKeys($calls['added']));
        self::assertSame(5, $item->getId());
        self::assertSame(self::NEW_PRODUCT_ID, $item->getProductId());
        self::assertSame(1, $item->getStockId());
        self::assertSame(0, $item->getDataByKey('qty'));
    }

    public static function provideStockDataWithIds(): Generator
    {
        $settings = ['qty' => 0, 'is_in_stock' => 0, 'manage_stock' => 1, 'use_config_manage_stock' => 0];

        yield 'item_id of another product' => [['item_id' => self::VICTIM_ITEM_ID] + $settings];
        yield 'product_id of another product' => [['product_id' => self::VICTIM_PRODUCT_ID] + $settings];
        yield 'stock_id of another stock' => [['stock_id' => 2] + $settings];
        yield 'all three' => [[
            'item_id' => self::VICTIM_ITEM_ID,
            'product_id' => self::VICTIM_PRODUCT_ID,
            'stock_id' => 2,
        ] + $settings];
        yield 'string ids' => [['item_id' => (string) self::VICTIM_ITEM_ID, 'stock_id' => '2'] + $settings];
    }

    /**
     * stock_data that is not an array (an API caller's scalar, or a Varien_Object set by code) still saves
     * the product's own item instead of failing in addData().
     */
    #[DataProvider('provideNonArrayStockData')]
    public function testNonArrayStockDataSavesTheProductsOwnItem(mixed $stockData, ?int $expectedQty): void
    {
        $item = $this->createItemSpy($calls);
        $this->saveInventoryData($this->createProduct($stockData, $item));

        self::assertSame(1, $calls['saved']);
        self::assertNull($item->getId());
        self::assertSame(self::NEW_PRODUCT_ID, $item->getProductId());
        self::assertSame($expectedQty, $item->getDataByKey('qty'));
    }

    public static function provideNonArrayStockData(): Generator
    {
        yield 'string' => ['1', null];
        yield 'Varien_Object with an item_id' => [new Varien_Object(['item_id' => self::VICTIM_ITEM_ID, 'qty' => 3]), 3];
    }

    private function saveInventoryData(Mage_Catalog_Model_Product $product): void
    {
        $observer = new Varien_Event_Observer();
        $observer->setEvent(new Varien_Event(['product' => $product]));

        /** @var Subject $subject */
        $subject = Mage::getModel('cataloginventory/observer');
        $subject->saveInventoryData($observer);
    }

    private function createProduct(mixed $stockData, Mage_CatalogInventory_Model_Stock_Item $item): Mage_Catalog_Model_Product
    {
        $product = new Mage_Catalog_Model_Product();
        $product->setIdFieldName('entity_id');
        $product->setData([
            'entity_id' => self::NEW_PRODUCT_ID,
            'store_id' => 0,
            'type_id' => 'simple',
            'stock_data' => $stockData,
        ]);
        $product->setStockItem($item);

        return $product;
    }

    /**
     * A stock item that records what is added to it in $calls, does not write to the database and, like a
     * multi-stock extension, takes its stock id from its data.
     *
     * @param null|array{added: array<int, array<int|string, mixed>>, saved: int} $calls
     * @param-out array{added: array<int, array<int|string, mixed>>, saved: int}      $calls
     */
    private function createItemSpy(?array &$calls): Mage_CatalogInventory_Model_Stock_Item
    {
        $calls = ['added' => [], 'saved' => 0];
        $item = new class extends Mage_CatalogInventory_Model_Stock_Item {
            /** @var array{added: array<int, array<int|string, mixed>>, saved: int} */
            private array $calls;

            /**
             * @param array{added: array<int, array<int|string, mixed>>, saved: int} $calls
             */
            public function recordInto(array &$calls): self
            {
                $this->calls = &$calls;
                return $this;
            }

            /**
             * @param array<int|string, mixed> $arr
             */
            #[Override]
            public function addData(array $arr)
            {
                $this->calls['added'][] = $arr;
                return parent::addData($arr);
            }

            #[Override]
            public function save()
            {
                ++$this->calls['saved'];
                return $this;
            }

            #[Override]
            public function getStockId()
            {
                return (int) ($this->_getData('stock_id') ?? 1);
            }
        };

        return $item->recordInto($calls);
    }

    /**
     * @param  array<int, array<int|string, mixed>> $added
     * @return string[]                             id keys passed to addData()
     */
    private function findIdKeys(array $added): array
    {
        $found = [];
        foreach ($added as $data) {
            foreach (self::ID_KEYS as $key) {
                if (array_key_exists($key, $data)) {
                    $found[] = $key;
                }
            }
        }

        return $found;
    }
}
