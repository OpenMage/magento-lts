<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Resource\Category\Indexer;

use Mage;
use Mage_Catalog_Model_Resource_Category_Indexer_Product as Subject;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Resource\Category\Indexer\ProductTrait;
use Varien_Db_Adapter_Pdo_Mysql;

final class ProductTest extends OpenMageTest
{
    use ProductTrait;

    public function testFullRebuildRepairsMissingAndChangedRowsAndRemovesDisabledProducts(): void
    {
        $index = Mage::getResourceModel('catalog/category_indexer_product');
        self::assertInstanceOf(Subject::class, $index);
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        self::assertInstanceOf(Varien_Db_Adapter_Pdo_Mysql::class, $adapter);
        $store = Mage::app()->getDefaultStoreView();
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $resource = Mage::getResourceSingleton('catalog/product');
        $typeId = (int) $resource->getTypeId();
        $productTable = $index->getTable('catalog/product');
        $adapter->beginTransaction();
        try {
            $adapter->insert($productTable, [
                'entity_type_id'   => $typeId,
                'attribute_set_id' => (int) $resource->getEntityType()->getDefaultAttributeSetId(),
                'type_id'          => 'simple',
                'sku'              => uniqid('category-index-'),
            ]);
            $productId = (int) $adapter->lastInsertId($productTable);
            $adapter->insert($index->getTable('catalog/product_website'), [
                'product_id' => $productId, 'website_id' => $store->getWebsiteId(),
            ]);
            foreach (['status' => 1, 'visibility' => 4] as $code => $value) {
                $attribute = $resource->getAttribute($code);
                self::assertInstanceOf(Mage_Catalog_Model_Resource_Eav_Attribute::class, $attribute);
                $adapter->insert($attribute->getBackend()->getTable(), [
                    'entity_type_id' => $typeId,
                    'attribute_id'   => $attribute->getId(),
                    'entity_id'      => $productId,
                    'store_id'       => 0,
                    'value'          => $value,
                ]);
            }

            $stores = $index->getTable('core/store');
            $adapter->insert($stores, [
                'website_id' => $store->getWebsiteId(),
                'group_id'   => $store->getGroupId(),
                'code'       => uniqid('idx_'),
                'name'       => 'Category index test',
                'is_active'  => 1,
            ]);
            $otherId = (int) $adapter->lastInsertId($stores);
            $visibility = $resource->getAttribute('visibility');
            self::assertInstanceOf(Mage_Catalog_Model_Resource_Eav_Attribute::class, $visibility);
            $adapter->insert($visibility->getBackend()->getTable(), [
                'entity_type_id' => $typeId,
                'attribute_id'   => $visibility->getId(),
                'entity_id'      => $productId,
                'store_id'       => $otherId,
                'value'          => 1,
            ]);

            $table = $index->getMainTable();
            $read = $adapter->select()->from($table, ['position', 'is_parent', 'visibility'])
                ->where('product_id = ?', $productId)
                ->where('category_id = ?', $store->getRootCategoryId());
            $other = (clone $read)->where('store_id = ?', $otherId);
            $read->where('store_id = ?', $store->getId());
            $index->reindexAll();
            $fresh = $adapter->fetchRow($read);
            self::assertIsArray($fresh);
            self::assertSame([0, 1, 4], array_map(intval(...), array_values($fresh)));
            $local = $adapter->fetchRow($other);
            self::assertIsArray($local);
            self::assertSame([0, 1, 1], array_map(intval(...), array_values($local)));
            $adapter->update($table, ['position' => null], ['product_id = ?' => $productId]);
            $index->reindexAll();
            self::assertSame($fresh, $adapter->fetchRow($read));
            $status = $resource->getAttribute('status');
            self::assertInstanceOf(Mage_Catalog_Model_Resource_Eav_Attribute::class, $status);
            $adapter->update($status->getBackend()->getTable(), ['value' => 2], [
                'entity_id = ?' => $productId, 'attribute_id = ?' => $status->getId(),
            ]);
            $adapter->insert($status->getBackend()->getTable(), [
                'entity_type_id' => $typeId,
                'attribute_id'   => $status->getId(),
                'entity_id'      => $productId,
                'store_id'       => $otherId,
                'value'          => 1,
            ]);
            $index->reindexAll();
            self::assertFalse($adapter->fetchRow($read));
            self::assertSame($local, $adapter->fetchRow($other));
        } finally {
            $adapter->rollBack();
        }
    }
}
