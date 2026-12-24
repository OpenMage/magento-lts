<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Resource\Product\Indexer\Eav;

use Mage;
use Mage_Catalog_Model_Product_Status;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use Mage_Catalog_Model_Resource_Product_Indexer_Eav_Source as Subject;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Resource\Product\Indexer\Eav\SourceTrait;
use Varien_Db_Adapter_Pdo_Mysql;

final class SourceTest extends OpenMageTest
{
    use SourceTrait;

    public function testFullAndPartialSelectIndexKeepStoreOverridesOfNullDefaults(): void
    {
        $subject = Mage::getResourceModel('catalog/product_indexer_eav_source');
        self::assertInstanceOf(Subject::class, $subject);
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        self::assertInstanceOf(Varien_Db_Adapter_Pdo_Mysql::class, $adapter);
        $store = Mage::app()->getDefaultStoreView();
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $storeId = (int) $store->getId();
        $resource = Mage::getResourceSingleton('catalog/product');
        $entityType = (int) $resource->getTypeId();
        $color = $resource->getAttribute('color');
        $statusAttribute = $resource->getAttribute('status');
        self::assertInstanceOf(Mage_Catalog_Model_Resource_Eav_Attribute::class, $color);
        self::assertInstanceOf(Mage_Catalog_Model_Resource_Eav_Attribute::class, $statusAttribute);
        $attributeId = (int) $color->getId();
        $statusId = (int) $statusAttribute->getId();
        $productTable = $subject->getTable('catalog/product');
        $adapter->beginTransaction();
        try {
            $adapter->update($subject->getTable('catalog/eav_attribute'), ['is_filterable' => 1], ['attribute_id = ?' => $attributeId]);
            $ids = [];
            $expected = [];
            foreach ([[null, 8, 8], [null, null, null], [7, null, 7], [7, 0, 0], [7, 8, 8]] as [$default, $override, $value]) {
                $adapter->insert($productTable, [
                    'entity_type_id'   => $entityType,
                    'attribute_set_id' => (int) $resource->getEntityType()->getDefaultAttributeSetId(),
                    'sku'              => uniqid('eav-test-'),
                    'type_id'          => 'simple',
                ]);
                $id = (int) $adapter->lastInsertId($productTable);
                $ids[] = $id;
                if ($value !== null) {
                    $expected[$id] = $value;
                }

                $adapter->insert($subject->getTable('cataloginventory/stock_status'), [
                    'product_id'   => $id,
                    'website_id'   => $store->getWebsiteId(),
                    'stock_id'     => 1,
                    'stock_status' => 1,
                ]);
                $data = ['entity_type_id' => $entityType, 'entity_id' => $id];
                $adapter->insertMultiple($subject->getTable(['catalog/product', 'int']), [
                    $data + ['attribute_id' => $statusId, 'store_id' => 0, 'value' => Mage_Catalog_Model_Product_Status::STATUS_ENABLED],
                    $data + ['attribute_id' => $attributeId, 'store_id' => 0, 'value' => $default],
                    $data + ['attribute_id' => $attributeId, 'store_id' => $storeId, 'value' => $override],
                ]);
            }

            $select = $adapter->select()
                ->from($subject->getMainTable(), ['entity_id', 'value'])
                ->where('entity_id IN (?)', $ids)
                ->where('attribute_id = ?', $attributeId)
                ->where('store_id = ?', $storeId)
                ->order('entity_id');

            $subject->reindexAll();
            self::assertSame($expected, array_map(intval(...), $adapter->fetchPairs($select)));
            $subject->reindexEntities($ids);
            self::assertSame($expected, array_map(intval(...), $adapter->fetchPairs($select)));
        } finally {
            $adapter->rollBack();
        }
    }
}
