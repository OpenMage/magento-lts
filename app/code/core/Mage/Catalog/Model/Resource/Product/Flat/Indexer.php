<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Catalog Product Flat Indexer Resource Model
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Resource_Product_Flat_Indexer extends Mage_Index_Model_Resource_Abstract
{
    public const XML_NODE_MAX_INDEX_COUNT  = 'global/catalog/product/flat/max_index_count';

    public const XML_NODE_ATTRIBUTE_NODES  = 'global/catalog/product/flat/attribute_nodes';

    // Each output column requires two joins. Leave room for the target table.
    private const MAX_BATCH_COLUMNS = 26;

    /**
     * Attribute codes for flat
     *
     * @var array
     */
    protected $_attributeCodes;

    /**
     * Attribute objects for flat cache
     *
     * @var array
     */
    protected $_attributes;

    /**
     * Required system attributes for preload
     *
     * @var array
     */
    protected $_systemAttributes     = ['status', 'required_options', 'tax_class_id', 'weight'];

    /**
     * Eav Catalog_Product Entity Type Id
     *
     * @var int
     */
    protected $_entityTypeId;

    /**
     * Flat table columns cache
     *
     * @var array
     */
    protected $_columns;

    /**
     * Flat table indexes cache
     *
     * @var array
     */
    protected $_indexes;

    /**
     * Product Type Instances cache
     *
     * @var array
     */
    protected $_productTypes;

    /**
     * Exists flat tables cache
     *
     * @var array
     */
    protected $_existsFlatTables     = [];

    /**
     * Flat tables which were prepared
     *
     * @var array
     */
    protected $_preparedFlatTables   = [];

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('catalog/product', 'entity_id');
    }

    /**
     * Rebuild Catalog Product Flat Data
     *
     * @param  int|Mage_Core_Model_Store $store
     * @return $this
     */
    public function rebuild($store = null)
    {
        if ($store === null) {
            foreach (Mage::app()->getStores() as $store) {
                $this->rebuild($store->getId());
            }

            return $this;
        }

        $storeId = (int) Mage::app()->getStore($store)->getId();

        $this->prepareFlatTable($storeId);
        $batches = $this->getRebuildBatches($storeId);
        if ($batches === []) {
            $this->cleanNonWebsiteProducts($storeId);
            $this->updateStaticAttributes($storeId);
            $this->updateEavAttributes($storeId);
        } else {
            $this->writeStaticAttributes($storeId, null, true);
            foreach ($batches as [$attributes, $labels]) {
                $this->updateAttributeBatch($attributes, $storeId, $labels);
            }
        }

        $this->updateEventAttributes($storeId);
        $this->updateRelationProducts($storeId);
        $this->cleanRelationProducts($storeId);

        $flag = $this->getFlatHelper()->getFlag();
        $flag->setIsBuilt(true)->setStoreBuilt($storeId, true)->save();
        return $this;
    }

    /**
     * Retrieve Catalog Product Flat helper
     *
     * @return Mage_Catalog_Helper_Product_Flat
     */
    public function getFlatHelper()
    {
        return Mage::helper('catalog/product_flat');
    }

    /**
     * Retrieve attribute codes using for flat
     *
     * @return array
     */
    public function getAttributeCodes()
    {
        if ($this->_attributeCodes === null) {
            $adapter               = $this->_getReadAdapter();
            $this->_attributeCodes = [];

            $attributeNodes = Mage::getConfig()
                ->getNode(self::XML_NODE_ATTRIBUTE_NODES)
                ->children();
            foreach ($attributeNodes as $node) {
                $attributes = Mage::getConfig()->getNode((string) $node)->asArray();
                $attributes = array_keys($attributes);
                $this->_systemAttributes = array_unique(array_merge($attributes, $this->_systemAttributes));
            }

            $bind = [
                'backend_type'      => Mage_Eav_Model_Entity_Attribute_Abstract::TYPE_STATIC,
                'entity_type_id'    => $this->getEntityTypeId(),
            ];

            $select = $adapter->select()
                ->from(['main_table' => $this->getTable('eav/attribute')])
                ->join(
                    ['additional_table' => $this->getTable('catalog/eav_attribute')],
                    'additional_table.attribute_id = main_table.attribute_id',
                )
                ->where('main_table.entity_type_id = :entity_type_id');
            $whereCondition = [
                'main_table.backend_type = :backend_type',
                $adapter->quoteInto('additional_table.is_used_for_promo_rules = ?', 1),
                $adapter->quoteInto('additional_table.used_in_product_listing = ?', 1),
                $adapter->quoteInto('additional_table.used_for_sort_by = ?', 1),
                $adapter->quoteInto('main_table.attribute_code IN(?)', $this->_systemAttributes),
            ];
            if ($this->getFlatHelper()->isAddFilterableAttributes()) {
                $whereCondition[] = $adapter->quoteInto('additional_table.is_filterable > ?', 0);
            }

            $select->where(implode(' OR ', $whereCondition));
            $attributesData = $adapter->fetchAll($select, $bind);

            foreach ($attributesData as $data) {
                $this->_attributeCodes[$data['attribute_id']] = $data['attribute_code'];
            }

            unset($attributesData);
        }

        return $this->_attributeCodes;
    }

    /**
     * Retrieve entity type
     *
     * @return string
     */
    public function getEntityType()
    {
        return Mage_Catalog_Model_Product::ENTITY;
    }

    /**
     * Retrieve Catalog Entity Type Id
     *
     * @return int
     */
    public function getEntityTypeId()
    {
        if ($this->_entityTypeId === null) {
            $this->_entityTypeId = Mage::getResourceModel('catalog/config')
                ->getEntityTypeId();
        }

        return $this->_entityTypeId;
    }

    /**
     * Retrieve attribute objects for flat
     *
     * @return array
     */
    public function getAttributes()
    {
        if ($this->_attributes === null) {
            $this->_attributes = [];
            $attributeCodes    = $this->getAttributeCodes();
            $entity = Mage::getSingleton('eav/config')
                ->getEntityType($this->getEntityType())
                ->getEntity();

            foreach ($attributeCodes as $attributeCode) {
                $attribute = Mage::getSingleton('eav/config')
                    ->getAttribute($this->getEntityType(), $attributeCode)
                    ->setEntity($entity);
                try {
                    // check if exists source and backend model.
                    // To prevent exception when some module was disabled
                    $attribute->usesSource() && $attribute->getSource();
                    $attribute->getBackend();
                    $this->_attributes[$attributeCode] = $attribute;
                } catch (Exception $exception) {
                    Mage::logException($exception);
                }
            }
        }

        return $this->_attributes;
    }

    /**
     * Retrieve loaded attribute by code
     *
     * @param  string                          $attributeCode
     * @return Mage_Eav_Model_Entity_Attribute
     * @throws Mage_Core_Exception
     */
    public function getAttribute($attributeCode)
    {
        $attributes = $this->getAttributes();
        if (!isset($attributes[$attributeCode])) {
            $attribute = Mage::getSingleton('eav/config')
                ->getAttribute($this->getEntityTypeId(), $attributeCode);
            if (!$attribute->getId()) {
                Mage::throwException(Mage::helper('catalog')->__('Invalid attribute %s', $attributeCode));
            }

            $entity = Mage::getSingleton('eav/config')
                ->getEntityType($this->getEntityType())
                ->getEntity();
            $attribute->setEntity($entity);

            if (!($attribute instanceof Mage_Eav_Model_Entity_Attribute)) {
                throw new Exception('Product attribute(code=' . $attributeCode . ') is expected to be of type Mage_Eav_Model_Entity_Attribute');
            }

            return $attribute;
        }

        return $attributes[$attributeCode];
    }

    /**
     * Retrieve Catalog Product Flat Table name
     *
     * @param  int    $storeId
     * @return string
     */
    public function getFlatTableName($storeId)
    {
        return sprintf('%s_%s', $this->getTable('catalog/product_flat'), $storeId);
    }

    /**
     * Retrieve catalog product flat columns array in old format (used before MMDB support)
     *
     * @return array<string, array<string, null|bool|int|string>|array<string, null|bool|string>>
     */
    protected function _getFlatColumnsOldDefinition()
    {
        $columns = [];
        $columns['entity_id'] = [
            'type'      => 'int(10)',
            'unsigned'  => true,
            'is_null'   => false,
            'default'   => null,
            'extra'     => null,
        ];
        if ($this->getFlatHelper()->isAddChildData()) {
            $columns['child_id'] = [
                'type'      => 'int(10)',
                'unsigned'  => true,
                'is_null'   => true,
                'default'   => null,
                'extra'     => null,
            ];
            $columns['is_child'] = [
                'type'      => 'tinyint(1)',
                'unsigned'  => true,
                'is_null'   => false,
                'default'   => 0,
                'extra'     => null,
            ];
        }

        $columns['attribute_set_id'] = [
            'type'      => 'smallint(5)',
            'unsigned'  => true,
            'is_null'   => false,
            'default'   => 0,
            'extra'     => null,
        ];
        $columns['type_id'] = [
            'type'      => 'varchar(32)',
            'unsigned'  => false,
            'is_null'   => false,
            'default'   => Mage_Catalog_Model_Product_Type::TYPE_SIMPLE,
            'extra'     => null,
        ];

        return $columns;
    }

    /**
     * Retrieve catalog product flat columns array in DDL format
     *
     * @return array<string, array<string, bool|int|string>|array<string, null|bool|string>>
     */
    protected function _getFlatColumnsDdlDefinition()
    {
        $columns = [];
        $columns['entity_id'] = [
            'type'      => Varien_Db_Ddl_Table::TYPE_INTEGER,
            'length'    => null,
            'unsigned'  => true,
            'nullable'  => false,
            'default'   => false,
            'primary'   => true,
            'comment'   => 'Entity Id',
        ];
        if ($this->getFlatHelper()->isAddChildData()) {
            $columns['child_id'] = [
                'type'      => Varien_Db_Ddl_Table::TYPE_INTEGER,
                'length'    => null,
                'unsigned'  => true,
                'nullable'  => true,
                'default'   => null,
                'primary'   => true,
                'comment'   => 'Child Id',
            ];
            $columns['is_child'] = [
                'type'      => Varien_Db_Ddl_Table::TYPE_SMALLINT,
                'length'    => 1,
                'unsigned'  => true,
                'nullable'  => false,
                'default'   => '0',
                'comment'   => 'Checks If Entity Is Child',
            ];
        }

        $columns['attribute_set_id'] = [
            'type'      => Varien_Db_Ddl_Table::TYPE_SMALLINT,
            'length'    => 5,
            'unsigned'  => true,
            'nullable'  => false,
            'default'   => '0',
            'comment'   => 'Attribute Set Id',
        ];
        $columns['type_id'] = [
            'type'      => Varien_Db_Ddl_Table::TYPE_TEXT,
            'length'    => 32,
            'unsigned'  => false,
            'nullable'  => false,
            'default'   => Mage_Catalog_Model_Product_Type::TYPE_SIMPLE,
            'comment'   => 'Type Id',
        ];

        return $columns;
    }

    /**
     * Retrieve catalog product flat table columns array
     *
     * @return array
     */
    public function getFlatColumns()
    {
        if ($this->_columns === null) {
            if (Mage::helper('core')->useDbCompatibleMode()) {
                $this->_columns = $this->_getFlatColumnsOldDefinition();
            } else {
                $this->_columns = $this->_getFlatColumnsDdlDefinition();
            }

            foreach ($this->getAttributes() as $attribute) {
                /** @var Mage_Eav_Model_Entity_Attribute_Abstract $attribute */
                $columns = $attribute
                    ->setFlatAddFilterableAttributes($this->getFlatHelper()->isAddFilterableAttributes())
                    ->setFlatAddChildData($this->getFlatHelper()->isAddChildData())
                    ->getFlatColumns();
                if ($columns !== null) {
                    $this->_columns = array_merge($this->_columns, $columns);
                }
            }

            $columnsObject = new Varien_Object();
            $columnsObject->setColumns($this->_columns);
            Mage::dispatchEvent(
                'catalog_product_flat_prepare_columns',
                ['columns' => $columnsObject],
            );
            $this->_columns = $columnsObject->getColumns();
        }

        return $this->_columns;
    }

    /**
     * Retrieve catalog product flat table indexes array
     *
     * @return array
     */
    public function getFlatIndexes()
    {
        if ($this->_indexes === null) {
            $this->_indexes = [];

            if ($this->getFlatHelper()->isAddChildData()) {
                $this->_indexes['PRIMARY'] = [
                    'type'   => Varien_Db_Adapter_Interface::INDEX_TYPE_PRIMARY,
                    'fields' => ['entity_id', 'child_id'],
                ];
                $this->_indexes['IDX_CHILD'] = [
                    'type'   => Varien_Db_Adapter_Interface::INDEX_TYPE_INDEX,
                    'fields' => ['child_id'],
                ];
                $this->_indexes['IDX_IS_CHILD'] = [
                    'type'   => Varien_Db_Adapter_Interface::INDEX_TYPE_INDEX,
                    'fields' => ['entity_id', 'is_child'],
                ];
            } else {
                $this->_indexes['PRIMARY'] = [
                    'type'   => Varien_Db_Adapter_Interface::INDEX_TYPE_PRIMARY,
                    'fields' => ['entity_id'],
                ];
            }

            $this->_indexes['IDX_TYPE_ID'] = [
                'type'   => Varien_Db_Adapter_Interface::INDEX_TYPE_INDEX,
                'fields' => ['type_id'],
            ];
            $this->_indexes['IDX_ATTRIBUTE_SET'] = [
                'type'   => Varien_Db_Adapter_Interface::INDEX_TYPE_INDEX,
                'fields' => ['attribute_set_id'],
            ];

            foreach ($this->getAttributes() as $attribute) {
                /** @var Mage_Eav_Model_Entity_Attribute $attribute */
                $indexes = $attribute
                    ->setFlatAddFilterableAttributes($this->getFlatHelper()->isAddFilterableAttributes())
                    ->setFlatAddChildData($this->getFlatHelper()->isAddChildData())
                    ->getFlatIndexes();
                if ($indexes !== null) {
                    $this->_indexes = array_merge($this->_indexes, $indexes);
                }
            }

            $indexesObject = new Varien_Object();
            $indexesObject->setIndexes($this->_indexes);
            Mage::dispatchEvent('catalog_product_flat_prepare_indexes', [
                'indexes'   => $indexesObject,
            ]);
            $this->_indexes = $indexesObject->getIndexes();
        }

        return $this->_indexes;
    }

    /**
     * Compare Flat style with Describe style columns
     * If column a different - return false
     *
     * @param  array $column
     * @param  array $describe
     * @return bool
     */
    protected function _compareColumnProperties($column, $describe)
    {
        /** @var Mage_Catalog_Model_Resource_Helper_Mysql4 $helper */
        $helper = Mage::getResourceHelper('catalog');
        return $helper->compareIndexColumnProperties($column, $describe);
    }

    /**
     * Retrieve column definition fragment
     *
     * Example: `field_name` smallint(5) unsigned NOT NULL default '0'
     *
     * @param  string $fieldName
     * @param  array  $fieldProp
     * @return string
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_5_0_0)]
    protected function _sqlColunmDefinition($fieldName, $fieldProp)
    {
        $fieldNameQuote = $this->_getWriteAdapter()->quoteIdentifier($fieldName);

        /**
         * Process the case when 'is_null' prohibits null value, and 'default' proposed to be null
         * It just means that default value not specified
         */
        if ($fieldProp['is_null'] === false && $fieldProp['default'] === null) {
            $defaultValue = '';
        } else {
            $defaultValue = $fieldProp['default'] === null ? ' DEFAULT NULL' : $this->_getReadAdapter()
                ->quoteInto(' DEFAULT ?', $fieldProp['default']);
        }

        return "{$fieldNameQuote} {$fieldProp['type']}"
            . ($fieldProp['unsigned'] ? ' UNSIGNED' : '')
            . ($fieldProp['extra'] ? ' ' . $fieldProp['extra'] : '')
            . ($fieldProp['is_null'] === false ? ' NOT NULL' : '')
            . $defaultValue;
    }

    /**
     * Retrieve index definition fragment
     *
     * Example: INDEX `IDX_NAME` (`field_id`)
     *
     * @param  string $indexName
     * @param  array  $indexProp
     * @return string
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_5_0_0)]
    protected function _sqlIndexDefinition($indexName, $indexProp)
    {
        $fields = $indexProp['fields'];
        if (is_array($fields)) {
            $fieldSql = [];
            foreach ($fields as $field) {
                $fieldSql[] = $this->_getReadAdapter()->quoteIdentifier($field);
            }

            $fieldSql = implode(',', $fieldSql);
        } else {
            $fieldSql = $this->_getReadAdapter()->quoteIdentifier($fields);
        }

        $indexNameQuote = $this->_getReadAdapter()->quoteIdentifier($indexName);
        $condition = match (strtolower($indexProp['type'])) {
            'primary' => 'PRIMARY KEY',
            'unique' => 'UNIQUE ' . $indexNameQuote,
            'fulltext' => 'FULLTEXT ' . $indexNameQuote,
            default => 'INDEX ' . $indexNameQuote,
        };

        return sprintf('%s (%s)', $condition, $fieldSql);
    }

    /**
     * Retrieve UNIQUE HASH for a Table foreign key
     *
     * @param  string $priTableName  the target table name
     * @param  string $priColumnName the target table column name
     * @param  string $refTableName  the reference table name
     * @param  string $refColumnName the reference table column name
     * @return string
     */
    public function getFkName($priTableName, $priColumnName, $refTableName, $refColumnName)
    {
        return Mage::getSingleton('core/resource')
            ->getFkName($priTableName, $priColumnName, $refTableName, $refColumnName);
    }

    /**
     * Prepare flat table for store
     *
     * @param  int                 $storeId
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function prepareFlatTable($storeId)
    {
        if (isset($this->_preparedFlatTables[$storeId])) {
            return $this;
        }

        $adapter   = $this->_getWriteAdapter();
        $tableName = $this->getFlatTableName($storeId);

        // Extract columns we need to have in flat table
        $columns = $this->getFlatColumns();
        if (Mage::helper('core')->useDbCompatibleMode()) {
            /** @var Mage_Core_Model_Resource_Helper_Mysql4 $helper */
            $helper = Mage::getResourceHelper('core');
            /* Convert old format of flat columns to new MMDB format that uses DDL types and definitions */
            foreach ($columns as $key => $column) {
                $columns[$key] = $helper->convertOldColumnDefinition($column);
            }
        }

        // Extract indexes we need to have in flat table
        $indexesNeed  = $this->getFlatIndexes();

        $maxIndex = Mage::getConfig()->getNode(self::XML_NODE_MAX_INDEX_COUNT);
        if (count($indexesNeed) > $maxIndex) {
            Mage::throwException(Mage::helper('catalog')->__('The Flat Catalog module has a limit of %2$d filterable and/or sortable attributes. Currently there are %1$d of them. Please reduce the number of filterable/sortable attributes in order to use this module', count($indexesNeed), $maxIndex));
        }

        // Process indexes to create names for them in MMDB-style and reformat to common index definition
        $indexKeys = [];
        $indexProps = array_values($indexesNeed);
        $upperPrimaryKey = strtoupper(Varien_Db_Adapter_Interface::INDEX_TYPE_PRIMARY);
        foreach ($indexProps as $i => $indexProp) {
            $indexName = $adapter->getIndexName($tableName, $indexProp['fields'], $indexProp['type']);
            $indexProp['type'] = strtoupper($indexProp['type']);
            $indexKey = $indexProp['type'] == $upperPrimaryKey ? $upperPrimaryKey : $indexName;

            $indexProps[$i] = [
                'KEY_NAME' => $indexName,
                'COLUMNS_LIST' => $indexProp['fields'],
                'INDEX_TYPE' => strtolower($indexProp['type']),
            ];
            $indexKeys[$i] = $indexKey;
        }

        $indexesNeed = array_combine($indexKeys, $indexProps); // Array with index names as keys, except for primary

        // Foreign keys
        $foreignEntityKey = $this->getFkName($tableName, 'entity_id', 'catalog/product', 'entity_id');
        $foreignChildKey  = $this->getFkName($tableName, 'child_id', 'catalog/product', 'entity_id');

        // Create table or modify existing one
        if (!$this->_isFlatTableExists($storeId)) {
            $table = $adapter->newTable($tableName);
            foreach ($columns as $fieldName => $fieldProp) {
                $table->addColumn(
                    $fieldName,
                    $fieldProp['type'],
                    $fieldProp['length'] ?? null,
                    [
                        'nullable' => isset($fieldProp['nullable']) && (bool) $fieldProp['nullable'],
                        'unsigned' => isset($fieldProp['unsigned']) && (bool) $fieldProp['unsigned'],
                        'default'  => $fieldProp['default'] ?? false,
                        'primary'  => false,
                    ],
                    $fieldProp['comment'] ?? $fieldName,
                );
            }

            foreach ($indexesNeed as $indexProp) {
                $table->addIndex(
                    $indexProp['KEY_NAME'],
                    $indexProp['COLUMNS_LIST'],
                    ['type' => $indexProp['INDEX_TYPE']],
                );
            }

            $table->addForeignKey(
                $foreignEntityKey,
                'entity_id',
                $this->getTable('catalog/product'),
                'entity_id',
                Varien_Db_Ddl_Table::ACTION_CASCADE,
                Varien_Db_Ddl_Table::ACTION_CASCADE,
            );

            if ($this->getFlatHelper()->isAddChildData()) {
                $table->addForeignKey(
                    $foreignChildKey,
                    'child_id',
                    $this->getTable('catalog/product'),
                    'entity_id',
                    Varien_Db_Ddl_Table::ACTION_CASCADE,
                    Varien_Db_Ddl_Table::ACTION_CASCADE,
                );
            }

            $table->setComment("Catalog Product Flat (Store {$storeId})");

            $adapter->createTable($table);

            $this->_existsFlatTables[$storeId] = true;
        } else {
            $adapter->resetDdlCache($tableName);

            // Sort columns into added/altered/dropped lists
            $describe   = $adapter->describeTable($tableName);
            $addColumns     = array_diff_key($columns, $describe);
            $dropColumns    = array_diff_key($describe, $columns);
            $modifyColumns  = [];
            // describeTable omits column comments and ON UPDATE expressions.
            $metadata = $adapter->fetchAssoc('SHOW FULL COLUMNS FROM ' . $adapter->quoteIdentifier($tableName));
            foreach ($columns as $field => $fieldProp) {
                $comment = $fieldProp['comment'] ?? ucwords(str_replace('_', ' ', $field));
                if (isset($describe[$field]) && (!$this->_compareColumnProperties($fieldProp, $describe[$field])
                    || ($metadata[$field]['Comment'] ?? null) !== $comment
                    || ($metadata[$field]['Extra'] ?? '') !== '')
                ) {
                    $modifyColumns[$field] = $fieldProp;
                }
            }

            // Sort indexes into added/dropped lists. Altered indexes are put into both lists.
            $addIndexes = [];
            $dropIndexes = [];
            $indexesNow  = $adapter->getIndexList($tableName); // Note: primary is always stored under 'PRIMARY' key
            $newIndexes = $indexesNeed;
            foreach ($indexesNow as $key => $indexNow) {
                if (isset($indexesNeed[$key])) {
                    $indexNeed = $indexesNeed[$key];
                    if (($indexNeed['INDEX_TYPE'] != $indexNow['INDEX_TYPE'])
                        || ($indexNeed['COLUMNS_LIST'] != $indexNow['COLUMNS_LIST'])
                    ) {
                        $dropIndexes[$key] = $indexNow;
                        $addIndexes[$key] = $indexNeed;
                    }

                    unset($newIndexes[$key]);
                } else {
                    $dropIndexes[$key] = $indexNow;
                }
            }

            $addIndexes += $newIndexes;

            // Compose contstraints
            $addConstraints = [];
            $addConstraints[$foreignEntityKey] = [
                'table_index'   => 'entity_id',
                'ref_table'     => $this->getTable('catalog/product'),
                'ref_index'     => 'entity_id',
                'on_update'     => Varien_Db_Ddl_Table::ACTION_CASCADE,
                'on_delete'     => Varien_Db_Ddl_Table::ACTION_CASCADE,
            ];

            // Additional data from children
            $isAddChildData = $this->getFlatHelper()->isAddChildData();
            if (!$isAddChildData && isset($describe['is_child'])) {
                $adapter->delete($tableName, ['is_child = ?' => 1]);
                $adapter->dropForeignKey($tableName, $foreignChildKey);
            }

            if ($isAddChildData && !isset($describe['is_child'])) {
                $adapter->delete($tableName);
                $dropIndexes['PRIMARY'] = $indexesNow['PRIMARY'];
                $addIndexes['PRIMARY']  = $indexesNeed['PRIMARY'];

                $addConstraints[$foreignChildKey] = [
                    'table_index'   => 'child_id',
                    'ref_table'     => $this->getTable('catalog/product'),
                    'ref_index'     => 'entity_id',
                    'on_update'     => Varien_Db_Ddl_Table::ACTION_CASCADE,
                    'on_delete'     => Varien_Db_Ddl_Table::ACTION_CASCADE,
                ];
            }

            // Do not rebuild an unchanged foreign key on every full reindex.
            $constraints = $adapter->getForeignKeys($tableName);
            $entityKey = $constraints[strtoupper($foreignEntityKey)] ?? null;
            if ((int) $isAddChildData === 0 && $addColumns === [] && $dropColumns === [] && $modifyColumns === []
                && $addIndexes === [] && $dropIndexes === []
                && count($constraints) === 1 && $entityKey !== null
                && $entityKey['FK_NAME'] === $foreignEntityKey
                && $entityKey['COLUMN_NAME'] === 'entity_id'
                && $entityKey['REF_TABLE_NAME'] === $this->getTable('catalog/product')
                && $entityKey['REF_COLUMN_NAME'] === 'entity_id'
                && $entityKey['ON_DELETE'] === Varien_Db_Ddl_Table::ACTION_CASCADE
                && $entityKey['ON_UPDATE'] === Varien_Db_Ddl_Table::ACTION_CASCADE
            ) {
                $this->_preparedFlatTables[$storeId] = true;
                return $this;
            }

            // Drop constraints
            foreach (array_keys($constraints) as $constraintName) {
                $adapter->dropForeignKey($tableName, $constraintName);
            }

            // Drop indexes
            foreach ($dropIndexes as $indexProp) {
                $adapter->dropIndex($tableName, $indexProp['KEY_NAME']);
            }

            // Drop columns
            foreach (array_keys($dropColumns) as $columnName) {
                $adapter->dropColumn($tableName, $columnName);
            }

            // Modify columns
            foreach ($modifyColumns as $columnName => $columnProp) {
                $columnProp = array_change_key_case($columnProp, CASE_UPPER);
                $columnProp['COMMENT'] ??= ucwords(str_replace('_', ' ', $columnName));

                $adapter->changeColumn($tableName, $columnName, $columnName, $columnProp);
            }

            // Add columns
            foreach ($addColumns as $columnName => $columnProp) {
                $columnProp = array_change_key_case($columnProp, CASE_UPPER);
                $columnProp['COMMENT'] ??= ucwords(str_replace('_', ' ', $columnName));

                $adapter->addColumn($tableName, $columnName, $columnProp);
            }

            // Add indexes
            foreach ($addIndexes as $indexProp) {
                $adapter->addIndex(
                    $tableName,
                    $indexProp['KEY_NAME'],
                    $indexProp['COLUMNS_LIST'],
                    $indexProp['INDEX_TYPE'],
                );
            }

            // Add constraints
            foreach ($addConstraints as $constraintName => $constraintProp) {
                $adapter->addForeignKey(
                    $constraintName,
                    $tableName,
                    $constraintProp['table_index'],
                    $constraintProp['ref_table'],
                    $constraintProp['ref_index'],
                    $constraintProp['on_delete'],
                    $constraintProp['on_update'],
                );
            }
        }

        $this->_preparedFlatTables[$storeId] = true;

        return $this;
    }

    /**
     * Add or Update static attributes
     *
     * @param  int       $storeId
     * @param  array|int $productIds update only product(s)
     * @return $this
     */
    public function updateStaticAttributes($storeId, $productIds = null)
    {
        return $this->writeStaticAttributes((int) $storeId, $productIds, false);
    }

    /**
     * @return $this
     */
    private function writeStaticAttributes(int $storeId, mixed $productIds, bool $prune): self
    {
        if (!$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        $adapter   = $this->_getWriteAdapter();
        $websiteId = (int) Mage::app()->getStore($storeId)->getWebsite()->getId();
        $status    = $this->getAttribute('status');

        $fieldList  = ['entity_id', 'type_id', 'attribute_set_id'];
        $colsList   = ['entity_id', 'type_id', 'attribute_set_id'];
        if ($this->getFlatHelper()->isAddChildData()) {
            $fieldList = array_merge($fieldList, ['child_id', 'is_child']);
            $isChild   = new Zend_Db_Expr('0');
            $colsList  = array_merge($colsList, ['entity_id', $isChild]);
        }

        $columns    = $this->getFlatColumns();
        $bind       = [
            'website_id'     => $websiteId,
            'store_id'       => $storeId,
            'entity_type_id' => (int) $status->getEntityTypeId(),
            'attribute_id'   => (int) $status->getId(),
        ];

        $fieldExpr = $adapter->getCheckSql('t2.value_id > 0', 't2.value', 't1.value');
        $select     = $this->_getWriteAdapter()->select()
            ->from(['e' => $this->getTable('catalog/product')], $colsList)
            ->join(
                ['wp' => $this->getTable('catalog/product_website')],
                'e.entity_id = wp.product_id AND wp.website_id = :website_id',
                [],
            )
            ->joinLeft(
                ['t1' => $status->getBackend()->getTable()],
                'e.entity_id = t1.entity_id',
                [],
            )
            ->joinLeft(
                ['t2' => $status->getBackend()->getTable()],
                't2.entity_id = t1.entity_id'
                    . ' AND t1.entity_type_id = t2.entity_type_id'
                    . ' AND t1.attribute_id = t2.attribute_id'
                    . ' AND t2.store_id = :store_id',
                [],
            )
            ->where('t1.entity_type_id = :entity_type_id')
            ->where('t1.attribute_id = :attribute_id')
            ->where('t1.store_id = ?', Mage_Core_Model_App::ADMIN_STORE_ID)
            ->where("{$fieldExpr} = ?", Mage_Catalog_Model_Product_Status::STATUS_ENABLED);
        foreach ($this->getAttributes() as $attributeCode => $attribute) {
            /** @var Mage_Eav_Model_Entity_Attribute $attribute */
            if ($attribute->getBackend()->getType() === 'static') {
                if (!isset($columns[$attributeCode])) {
                    continue;
                }

                $fieldList[] = $attributeCode;
                $select->columns($attributeCode, 'e');
            }
        }

        if ($productIds !== null) {
            $select->where('e.entity_id IN(?)', $productIds);
        }

        if ($prune) {
            // Derive the deletion predicate from the very same website and status
            // rules. Keep eligible rows so unchanged indexed values need no rewrite.
            $eligible = clone $select;
            $eligible->reset(Zend_Db_Select::COLUMNS)->columns('e.entity_id');
            $stale = $adapter->select()
                ->from(['f' => $this->getFlatTableName($storeId)], [])
                ->joinLeft(['active' => $eligible], 'active.entity_id = f.entity_id', [])
                ->where('active.entity_id IS NULL');
            $adapter->query($stale->deleteFromSelect('f'), $bind);
        }

        $sql = $select->insertFromSelect($this->getFlatTableName($storeId), $fieldList);
        $adapter->query($sql, $bind);

        return $this;
    }

    /**
     * Remove non website products
     *
     * @param  int       $storeId
     * @param  array|int $productIds
     * @return $this
     */
    public function cleanNonWebsiteProducts($storeId, $productIds = null)
    {
        if (!$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        $websiteId = (int) Mage::app()->getStore($storeId)->getWebsite()->getId();
        $adapter   = $this->_getWriteAdapter();

        $joinCondition = [
            'e.entity_id = wp.product_id',
            'wp.website_id = :website_id',
        ];
        if ($this->getFlatHelper()->isAddChildData()) {
            $joinCondition[] = 'e.child_id = wp.product_id';
        }

        $bind   = ['website_id'    => $websiteId];
        $select = $adapter->select()
            ->from(['e' => $this->getFlatTableName($storeId)], null)
            ->joinLeft(
                ['wp' => $this->getTable('catalog/product_website')],
                implode(' AND ', $joinCondition),
                [],
            );
        if ($productIds !== null) {
            $condition = [
                $adapter->quoteInto('e.entity_id IN(?)', $productIds),
            ];
            if ($this->getFlatHelper()->isAddChildData()) {
                $condition[] = $adapter->quoteInto('e.child_id IN(?)', $productIds);
            }

            $select->where(implode(' OR ', $condition));
        }

        $sql = $select->deleteFromSelect('e');
        $adapter->query($sql, $bind);

        return $this;
    }

    /**
     * Update attribute flat data
     *
     * @param  Mage_Eav_Model_Entity_Attribute $attribute
     * @param  int                             $storeId
     * @param  array|int                       $productIds update only product(s)
     * @return $this
     */
    public function updateAttribute($attribute, $storeId, $productIds = null)
    {
        if (!$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        $adapter       = $this->_getWriteAdapter();
        $flatTableName = $this->getFlatTableName($storeId);
        $describe      = $adapter->describeTable($flatTableName);

        if ($attribute->getBackend()->getType() === 'static') {
            if (!isset($describe[$attribute->getAttributeCode()])) {
                return $this;
            }

            $select = $adapter->select()
                ->join(
                    ['main_table' => $this->getTable('catalog/product')],
                    'main_table.entity_id = e.entity_id',
                    [$attribute->getAttributeCode() => 'main_table.' . $attribute->getAttributeCode()],
                );
            if ($this->getFlatHelper()->isAddChildData()) {
                $select->where('e.is_child = ?', 0);
            }

            if ($productIds !== null) {
                $select->where('main_table.entity_id IN(?)', $productIds);
            }

            $sql = $select->crossUpdateFromSelect(['e' => $flatTableName]);
            $adapter->query($sql);
        } else {
            $columns = $attribute->getFlatColumns();
            if (!$columns) {
                return $this;
            }

            foreach (array_keys($columns) as $columnName) {
                if (!isset($describe[$columnName])) {
                    return $this;
                }
            }

            $select = $attribute->getFlatUpdateSelect($storeId);
            if ($select instanceof Varien_Db_Select) {
                if ($productIds !== null) {
                    $select->where('e.entity_id IN(?)', $productIds);
                }

                $sql = $select->crossUpdateFromSelect(['e' => $flatTableName]);
                $adapter->query($sql);
            }
        }

        return $this;
    }

    /**
     * Update non static EAV attributes flat data
     *
     * @param  int       $storeId
     * @param  array|int $productIds update only product(s)
     * @return $this
     */
    public function updateEavAttributes($storeId, $productIds = null)
    {
        if (!$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        foreach ($this->getAttributes() as $attribute) {
            /** @var Mage_Eav_Model_Entity_Attribute $attribute */
            if ($attribute->getBackend()->getType() != 'static') {
                $this->updateAttribute($attribute, $storeId, $productIds);
            }
        }

        return $this;
    }

    /**
     * Reuse existing rows only if all columns are overwritten by the built-in
     * static, scalar or option projections. A missing value must write NULL.
     * Custom sources and observer-owned columns retain the original clean rebuild.
     *
     * @return list<array{non-empty-list<Mage_Eav_Model_Entity_Attribute>, array<string, true>}>
     */
    private function getRebuildBatches(int $storeId): array
    {
        $adapter = $this->_getWriteAdapter();
        if (static::class !== self::class || $adapter->getTransactionLevel() === 0
            || (int) $this->getFlatHelper()->isAddChildData() !== 0
            || Mage::getResourceModel('eav/entity_attribute')::class !== Mage_Eav_Model_Resource_Entity_Attribute::class
            || Mage::getResourceModel('eav/entity_attribute_option')::class !== Mage_Eav_Model_Resource_Entity_Attribute_Option::class
        ) {
            return [];
        }

        $table = $this->getFlatTableName($storeId);
        $indexes = $adapter->getIndexList($table);
        if (($indexes['PRIMARY']['COLUMNS_LIST'] ?? []) !== ['entity_id']
            || in_array(Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE, array_column($indexes, 'INDEX_TYPE'), true)
        ) {
            return [];
        }

        $remaining = $adapter->describeTable($table);
        unset($remaining['entity_id'], $remaining['type_id'], $remaining['attribute_set_id']);
        $batches = [];
        $batch = [];
        $labels = [];
        foreach ($this->getAttributes() as $code => $attribute) {
            if ($attribute->getBackend()->getType() === 'static') {
                unset($remaining[$code]);
                continue;
            }

            if ($attribute::class !== Mage_Catalog_Model_Resource_Eav_Attribute::class
                || !$this->hasStandardStorage($attribute) || !isset($remaining[$code])
            ) {
                return [];
            }

            $source = $attribute->usesSource() ? $attribute->getSource()::class : null;
            $hasLabel = $source === Mage_Eav_Model_Entity_Attribute_Source_Table::class
                && $attribute->getFrontend()->getInputType() !== 'multiselect';
            if (!in_array($source, [
                null,
                Mage_Eav_Model_Entity_Attribute_Source_Table::class,
                Mage_Eav_Model_Entity_Attribute_Source_Boolean::class,
                Mage_Catalog_Model_Product_Status::class,
                Mage_Catalog_Model_Product_Visibility::class,
                Mage_Catalog_Model_Product_Attribute_Source_Msrp_Type_Enabled::class,
                Mage_Catalog_Model_Product_Attribute_Source_Msrp_Type_Price::class,
                Mage_Tax_Model_Class_Source_Product::class,
                Mage_Bundle_Model_Product_Attribute_Source_Price_View::class,
            ], true)) {
                return [];
            }

            $fields = $hasLabel ? [$code, $code . '_value'] : [$code];
            if (array_keys($attribute->getFlatColumns()) !== $fields || ($hasLabel && !isset($remaining[$code . '_value']))) {
                return [];
            }

            if ($batch !== [] && count($batch) + count($labels) + count($fields) > self::MAX_BATCH_COLUMNS) {
                $batches[] = [$batch, $labels];
                $batch = [];
                $labels = [];
            }

            $batch[] = $attribute;
            unset($remaining[$code]);
            if ($hasLabel) {
                $labels[$code] = true;
                unset($remaining[$code . '_value']);
            }
        }

        if ($batch !== []) {
            $batches[] = [$batch, $labels];
        }

        if ($remaining !== []) {
            return [];
        }

        // Older schemas allow duplicate labels. Avoid a Cartesian product of
        // ambiguous option values and preserve the original per-attribute query.
        foreach ($batches as [, $labelColumns]) {
            if ($labelColumns === []) {
                continue;
            }

            $duplicates = $adapter->select()
                ->from($this->getTable('eav/attribute_option_value'), ['option_id'])
                ->where('store_id IN (?)', [Mage_Core_Model_App::ADMIN_STORE_ID, $storeId])
                ->group(['option_id', 'store_id'])
                ->having('COUNT(*) > 1')
                ->limit(1);
            if ($adapter->fetchOne($duplicates) !== false) {
                return [];
            }
            break;
        }

        return $batches;
    }

    private function hasStandardStorage(Mage_Eav_Model_Entity_Attribute $attribute): bool
    {
        return $attribute->getResource()::class === Mage_Catalog_Model_Resource_Attribute::class
            && !$attribute->getFlatAddChildData()
            && in_array($attribute->getBackend()->getType(), ['int', 'varchar', 'decimal', 'datetime', 'text'], true)
            && $attribute->getBackend()->getTable() === $this->getTable(['catalog/product', $attribute->getBackend()->getType()]);
    }

    /**
     * @param non-empty-list<Mage_Eav_Model_Entity_Attribute> $batch
     * @param array<string, true>                             $labels
     */
    private function updateAttributeBatch(array $batch, int $storeId, array $labels): void
    {
        /** @var Mage_Catalog_Model_Resource_Attribute $resource */
        $resource = $batch[0]->getResource();
        $select = $resource->getFlatUpdateSelectForAttributes($batch, $storeId, $labels);
        $this->_getWriteAdapter()->query($select->crossUpdateFromSelect(['e' => $this->getFlatTableName($storeId)]));
    }

    /**
     * Update events observer attributes
     *
     * @param int $storeId
     */
    public function updateEventAttributes($storeId = null)
    {
        Mage::dispatchEvent('catalog_product_flat_rebuild', [
            'store_id' => $storeId,
            'table'    => $this->getFlatTableName($storeId),
        ]);
    }

    /**
     * Retrieve Product Type Instances
     * as key - type code, value - instance model
     *
     * @return array
     */
    public function getProductTypeInstances()
    {
        if ($this->_productTypes === null) {
            $this->_productTypes = [];
            $productEmulator     = new Varien_Object();

            foreach (array_keys(Mage_Catalog_Model_Product_Type::getTypes()) as $typeId) {
                $productEmulator->setTypeId($typeId);
                $this->_productTypes[$typeId] = Mage::getSingleton('catalog/product_type')::factory($productEmulator);
            }
        }

        return $this->_productTypes;
    }

    /**
     * Update relation products
     *
     * @param  int       $storeId
     * @param  array|int $productIds Update child product(s) only
     * @return $this
     */
    public function updateRelationProducts($storeId, $productIds = null)
    {
        if (!$this->getFlatHelper()->isAddChildData() || !$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        $adapter = $this->_getWriteAdapter();

        foreach ($this->getProductTypeInstances() as $typeInstance) {
            if (!$typeInstance->isComposite()) {
                continue;
            }

            $relation = $typeInstance->getRelationInfo();
            if ($relation
                && $relation->getTable()
                && $relation->getParentFieldName()
                && $relation->getChildFieldName()
            ) {
                $columns    = $this->getFlatColumns();
                $fieldList  = array_keys($columns);
                unset($columns['entity_id']);
                unset($columns['child_id']);
                unset($columns['is_child']);

                $select = $adapter->select()
                    ->from(
                        ['t' => $this->getTable($relation->getTable())],
                        [$relation->getParentFieldName(), $relation->getChildFieldName(), new Zend_Db_Expr('1')],
                    )
                    ->join(
                        ['e' => $this->getFlatTableName($storeId)],
                        "e.entity_id = t.{$relation->getChildFieldName()}",
                        array_keys($columns),
                    );
                if ($relation->getWhere() !== null) {
                    $select->where($relation->getWhere());
                }

                if ($productIds !== null) {
                    $cond = [
                        $adapter->quoteInto("{$relation->getChildFieldName()} IN(?)", $productIds),
                        $adapter->quoteInto("{$relation->getParentFieldName()} IN(?)", $productIds),
                    ];

                    $select->where(implode(' OR ', $cond));
                }

                $sql = $select->insertFromSelect($this->getFlatTableName($storeId), $fieldList);
                $adapter->query($sql);
            }
        }

        return $this;
    }

    /**
     * Update children data from parent
     *
     * @param  int       $storeId
     * @param  array|int $productIds
     * @return $this
     */
    public function updateChildrenDataFromParent($storeId, $productIds = null)
    {
        if (!$this->getFlatHelper()->isAddChildData() || !$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        $adapter = $this->_getWriteAdapter();

        $select = $adapter->select();
        foreach (array_keys($this->getFlatColumns()) as $columnName) {
            if (in_array($columnName, ['entity_id', 'child_id', 'is_child'], true)) {
                continue;
            }

            $select->columns([$columnName => new Zend_Db_Expr('t1.' . $columnName)]);
        }

        $select
            ->joinLeft(
                ['t1' => $this->getFlatTableName($storeId)],
                $adapter->quoteInto('t2.child_id = t1.entity_id AND t1.is_child = ?', 0),
                [],
            )
            ->where('t2.is_child = ?', 1);

        if ($productIds !== null) {
            $select->where('t2.child_id IN(?)', $productIds);
        }

        $sql = $select->crossUpdateFromSelect(['t2' => $this->getFlatTableName($storeId)]);
        $adapter->query($sql);

        return $this;
    }

    /**
     * Clean unused relation products
     *
     * @param  int   $storeId
     * @return $this
     */
    public function cleanRelationProducts($storeId)
    {
        if (!$this->getFlatHelper()->isAddChildData()) {
            return $this;
        }

        foreach ($this->getProductTypeInstances() as $typeInstance) {
            if (!$typeInstance->isComposite()) {
                continue;
            }

            $adapter  = $this->_getWriteAdapter();
            $relation = $typeInstance->getRelationInfo();
            if ($relation
                && $relation->getTable()
                && $relation->getParentFieldName()
                && $relation->getChildFieldName()
            ) {
                $select = $this->_getWriteAdapter()->select()
                    ->distinct(true)
                    ->from(
                        $this->getTable($relation->getTable()),
                        "{$relation->getParentFieldName()}",
                    );
                $joinLeftCond = [
                    "e.entity_id = t.{$relation->getParentFieldName()}",
                    "e.child_id = t.{$relation->getChildFieldName()}",
                ];
                if ($relation->getWhere() !== null) {
                    $select->where($relation->getWhere());
                    $joinLeftCond[] = $relation->getWhere();
                }

                $entitySelect = new Zend_Db_Expr($select->__toString());

                $select = $adapter->select()
                    ->from(['e' => $this->getFlatTableName($storeId)], null)
                    ->joinLeft(
                        ['t' => $this->getTable($relation->getTable())],
                        implode(' AND ', $joinLeftCond),
                        [],
                    )
                    ->where('e.is_child = ?', 1)
                    ->where('e.entity_id IN(?)', $entitySelect)
                    ->where("t.{$relation->getChildFieldName()} IS NULL");

                $sql = $select->deleteFromSelect('e');
                $adapter->query($sql);
            }
        }

        return $this;
    }

    /**
     * Remove product data from flat
     *
     * @param  array|int $productIds
     * @param  int       $storeId
     * @return $this
     */
    public function removeProduct($productIds, $storeId)
    {
        if (!$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        $adapter = $this->_getWriteAdapter();
        $cond = [
            $adapter->quoteInto('entity_id IN(?)', $productIds),
        ];
        if ($this->getFlatHelper()->isAddChildData()) {
            $cond[] = $adapter->quoteInto('child_id IN(?)', $productIds);
        }

        $cond = implode(' OR ', $cond);
        $adapter->delete($this->getFlatTableName($storeId), $cond);

        return $this;
    }

    /**
     * Remove children from parent product
     *
     * @param  array|int $productIds
     * @param  int       $storeId
     * @return $this
     */
    public function removeProductChildren($productIds, $storeId)
    {
        if (!$this->getFlatHelper()->isAddChildData()) {
            return $this;
        }

        $whereExpr = [
            'entity_id IN(?)' => $productIds,
            'is_child = ?'    => 1,
        ];
        $this->_getWriteAdapter()->delete($this->getFlatTableName($storeId), $whereExpr);

        return $this;
    }

    /**
     * Update flat data for product
     *
     * @param  array|int $productIds
     * @param  int       $storeId
     * @return $this
     */
    public function updateProduct($productIds, $storeId)
    {
        if (!$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        $this->saveProduct($productIds, $storeId);

        Mage::dispatchEvent('catalog_product_flat_update_product', [
            'store_id'      => $storeId,
            'table'         => $this->getFlatTableName($storeId),
            'product_ids'   => $productIds,
        ]);

        return $this;
    }

    /**
     * Save product(s) data for store
     *
     * @param  array|int $productIds
     * @param  int       $storeId
     * @return $this
     */
    public function saveProduct($productIds, $storeId)
    {
        if (!$this->_isFlatTableExists($storeId)) {
            return $this;
        }

        $this->updateStaticAttributes($storeId, $productIds);
        $this->updateEavAttributes($storeId, $productIds);

        return $this;
    }

    /**
     * Delete flat table process
     *
     * @param  int   $storeId
     * @return $this
     */
    public function deleteFlatTable($storeId)
    {
        if ($this->_isFlatTableExists($storeId)) {
            $this->_getWriteAdapter()->dropTable($this->getFlatTableName($storeId));
        }

        return $this;
    }

    /**
     * Check is flat table for store exists
     *
     * @param  int  $storeId
     * @return bool
     */
    protected function _isFlatTableExists($storeId)
    {
        if (!isset($this->_existsFlatTables[$storeId])) {
            $tableName     = $this->getFlatTableName($storeId);
            $isTableExists = $this->_getWriteAdapter()->isTableExists($tableName);

            $this->_existsFlatTables[$storeId] = $isTableExists;
        }

        return $this->_existsFlatTables[$storeId];
    }

    /**
     * Retrieve previous key from array by key
     *
     * @param  mixed $key
     * @return mixed
     */
    protected function _arrayPrevKey(array $array, $key)
    {
        $prev = false;
        foreach (array_keys($array) as $k) {
            if ($k == $key) {
                return $prev;
            }

            $prev = $k;
        }

        return false;
    }

    /**
     * Retrieve next key from array by key
     *
     * @param  mixed $key
     * @return mixed
     */
    protected function _arrayNextKey(array $array, $key)
    {
        $next = false;
        foreach (array_keys($array) as $k) {
            if ($next) {
                return $k;
            }

            if ($k == $key) {
                $next = true;
            }
        }

        return false;
    }

    /**
     * Transactional rebuild Catalog Product Flat Data
     *
     * @return $this
     */
    #[Override]
    public function reindexAll()
    {
        foreach (Mage::app()->getStores() as $storeId => $store) {
            if (!$store->getIsActive()) {
                continue;
            }

            $this->prepareFlatTable($storeId);
            $this->beginTransaction();
            try {
                $this->rebuild($store);
                $this->commit();
            } catch (Exception $exception) {
                $this->rollBack();
                throw $exception;
            }
        }

        return $this;
    }
}
