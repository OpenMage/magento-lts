<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Resource\Product\Flat;

use Mage;
use Mage_Catalog_Model_Resource_Attribute;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use Mage_Catalog_Model_Resource_Product_Flat_Indexer as Subject;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Resource\Product\Flat\IndexerTrait;
use Varien_Db_Adapter_Pdo_Mysql;

final class IndexerTest extends OpenMageTest
{
    use IndexerTrait;

    public function testGroupedUpdatesRetainDefaultValuesAndExplicitNulls(): void
    {
        $subject = Mage::getResourceModel('catalog/product_flat_indexer');
        self::assertInstanceOf(Subject::class, $subject);
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        self::assertInstanceOf(Varien_Db_Adapter_Pdo_Mysql::class, $adapter);
        $store = Mage::app()->getDefaultStoreView();
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $storeId = (int) $store->getId();
        $resource = Mage::getResourceSingleton('catalog/product');
        $entityType = (int) $resource->getTypeId();
        $attributes = [];
        foreach (['name', 'short_description', 'weight'] as $code) {
            $attribute = $resource->getAttribute($code);
            self::assertInstanceOf(Mage_Catalog_Model_Resource_Eav_Attribute::class, $attribute);
            $attributes[] = (clone $attribute)->setFlatAddChildData(false);
        }

        $builder = $attributes[0]->getResource();
        self::assertInstanceOf(Mage_Catalog_Model_Resource_Attribute::class, $builder);
        $table = uniqid('flat_test_');
        $adapter->query('CREATE TEMPORARY TABLE ' . $adapter->quoteIdentifier($table)
            . ' (entity_id INT PRIMARY KEY, name VARCHAR(255), short_description TEXT, weight DECIMAL(12,4))');

        $adapter->beginTransaction();
        try {
            $product = $subject->getTable('catalog/product');
            $adapter->insert($product, [
                'entity_type_id'   => $entityType,
                'attribute_set_id' => (int) $resource->getEntityType()->getDefaultAttributeSetId(),
                'sku'              => uniqid('flat-product-'),
                'type_id'          => 'simple',
            ]);
            $id = (int) $adapter->lastInsertId($product);
            $adapter->insert($table, ['entity_id' => $id]);
            foreach (['default', 'fallback', '12.5'] as $index => $value) {
                $attribute = $attributes[$index];
                $data = ['entity_type_id' => $entityType, 'entity_id' => $id, 'attribute_id' => $attribute->getId()];
                $valueTable = $attribute->getBackend()->getTable();
                $adapter->insert($valueTable, $data + ['store_id' => 0, 'value' => $value]);
                if ($index !== 1) {
                    $adapter->insert($valueTable, $data + ['store_id' => $storeId, 'value' => $index === 0 ? 'local' : null]);
                }
            }

            $select = $builder->getFlatUpdateSelectForAttributes($attributes, $storeId);
            $adapter->query($select->crossUpdateFromSelect(['e' => $table]));
            $read = $adapter->select()->from($table, ['name', 'short_description', 'weight']);
            $grouped = $adapter->fetchRow($read);
            self::assertSame(['name' => 'local', 'short_description' => 'fallback', 'weight' => null], $grouped);

            $adapter->update($table, ['name' => null, 'short_description' => null, 'weight' => 1]);
            foreach ($attributes as $attribute) {
                $single = $builder->getFlatUpdateSelect($attribute, $storeId);
                $adapter->query($single->crossUpdateFromSelect(['e' => $table]));
            }
            self::assertSame($grouped, $adapter->fetchRow($read));
        } finally {
            $adapter->rollBack();
            $adapter->query('DROP TEMPORARY TABLE ' . $adapter->quoteIdentifier($table));
        }
    }

    public function testGroupedOptionLabelsFollowLocalValuesAndExplicitNulls(): void
    {
        $subject = Mage::getResourceModel('catalog/product_flat_indexer');
        self::assertInstanceOf(Subject::class, $subject);
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        self::assertInstanceOf(Varien_Db_Adapter_Pdo_Mysql::class, $adapter);
        $store = Mage::app()->getDefaultStoreView();
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $storeId = (int) $store->getId();
        $resource = Mage::getResourceSingleton('catalog/product');
        $attribute = $resource->getAttribute('color');
        self::assertInstanceOf(Mage_Catalog_Model_Resource_Eav_Attribute::class, $attribute);
        $attribute = (clone $attribute)->setFlatAddChildData(false);
        $builder = $attribute->getResource();
        self::assertInstanceOf(Mage_Catalog_Model_Resource_Attribute::class, $builder);
        $table = uniqid('option_test_');
        $adapter->query('CREATE TEMPORARY TABLE ' . $adapter->quoteIdentifier($table)
            . ' (entity_id INT PRIMARY KEY, color INT, color_value VARCHAR(255))');

        $adapter->beginTransaction();
        try {
            $product = $subject->getTable('catalog/product');
            $adapter->insert($product, [
                'entity_type_id'   => (int) $resource->getTypeId(),
                'attribute_set_id' => (int) $resource->getEntityType()->getDefaultAttributeSetId(),
                'sku'              => uniqid('option-product-'),
                'type_id'          => 'simple',
            ]);
            $id = (int) $adapter->lastInsertId($product);
            $adapter->insert($table, ['entity_id' => $id]);
            $options = $subject->getTable('eav/attribute_option');
            $labels = $subject->getTable('eav/attribute_option_value');
            $adapter->insert($options, ['attribute_id' => $attribute->getId()]);
            $optionId = (int) $adapter->lastInsertId($options);
            $data = ['entity_type_id' => $resource->getTypeId(), 'entity_id' => $id, 'attribute_id' => $attribute->getId()];
            $values = $attribute->getBackend()->getTable();
            $adapter->insert($values, $data + ['store_id' => 0, 'value' => $optionId]);
            $adapter->insert($labels, ['store_id' => 0, 'option_id' => $optionId, 'value' => 'Blue']);
            $select = $builder->getFlatUpdateSelectForAttributes([$attribute], $storeId, ['color' => true]);
            $update = $select->crossUpdateFromSelect(['e' => $table]);
            $read = $adapter->select()->from($table, ['color', 'color_value']);
            $adapter->query($update);
            self::assertSame('Blue', $adapter->fetchRow($read)['color_value']);
            $adapter->insert($labels, ['store_id' => $storeId, 'option_id' => $optionId, 'value' => 'Azzurro']);
            $adapter->query($update);
            self::assertSame('Azzurro', $adapter->fetchRow($read)['color_value']);
            $adapter->insert($values, $data + ['store_id' => $storeId, 'value' => null]);
            $adapter->query($update);
            self::assertSame(['color' => null, 'color_value' => null], $adapter->fetchRow($read));
        } finally {
            $adapter->rollBack();
            $adapter->query('DROP TEMPORARY TABLE ' . $adapter->quoteIdentifier($table));
        }
    }
}
