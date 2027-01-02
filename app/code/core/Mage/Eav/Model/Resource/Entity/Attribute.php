<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Eav
 */

/**
 * EAV attribute resource model
 *
 * @package    Mage_Eav
 */
class Mage_Eav_Model_Resource_Entity_Attribute extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Eav Entity attributes cache
     *
     * @var array
     */
    protected static $_entityAttributes     = [];

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('eav/attribute', 'attribute_id');
    }

    /**
     * @return $this
     */
    #[Override]
    protected function _initUniqueFields()
    {
        $this->_uniqueFields = [[
            'field' => ['attribute_code', 'entity_type_id'],
            'title' => Mage::helper('eav')->__('Attribute with the same code'),
        ]];
        return $this;
    }

    /**
     * Load all entity type attributes
     *
     * @param  int   $entityTypeId
     * @return $this
     */
    protected function _loadTypeAttributes($entityTypeId)
    {
        if (!isset(self::$_entityAttributes[$entityTypeId])) {
            $adapter = $this->_getReadAdapter();
            $bind    = [':entity_type_id' => $entityTypeId];
            $select  = $adapter->select()
                ->from($this->getMainTable())
                ->where('entity_type_id = :entity_type_id');

            $data    = $adapter->fetchAll($select, $bind);
            foreach ($data as $row) {
                self::$_entityAttributes[$entityTypeId][$row['attribute_code']] = $row;
            }
        }

        return $this;
    }

    /**
     * Load attribute data by attribute code
     *
     * @param  int    $entityTypeId
     * @param  string $code
     * @return bool
     */
    public function loadByCode(Mage_Core_Model_Abstract $object, $entityTypeId, $code)
    {
        $bind   = [':entity_type_id' => $entityTypeId];
        $select = $this->_getLoadSelect('attribute_code', $code, $object)
            ->where('entity_type_id = :entity_type_id');
        $data = $this->_getReadAdapter()->fetchRow($select, $bind);

        if ($data) {
            $object->setData($data);
            $this->_afterLoad($object);
            return true;
        }

        return false;
    }

    /**
     * Retrieve Max Sort order for attribute in group
     *
     * @return int
     */
    private function _getMaxSortOrder(Mage_Core_Model_Abstract $object)
    {
        if ((int) $object->getAttributeGroupId() > 0) {
            $adapter = $this->_getReadAdapter();
            $bind = [
                ':attribute_set_id'   => $object->getAttributeSetId(),
                ':attribute_group_id' => $object->getAttributeGroupId(),
            ];
            $select = $adapter->select()
                ->from($this->getTable('eav/entity_attribute'), new Zend_Db_Expr('MAX(sort_order)'))
                ->where('attribute_set_id = :attribute_set_id')
                ->where('attribute_group_id = :attribute_group_id');

            return (int) $adapter->fetchOne($select, $bind);
        }

        return 0;
    }

    /**
     * Delete entity
     *
     * @return $this
     */
    public function deleteEntity(Mage_Core_Model_Abstract $object)
    {
        if (!$object->getEntityAttributeId()) {
            return $this;
        }

        $this->_getWriteAdapter()->delete($this->getTable('eav/entity_attribute'), [
            'entity_attribute_id = ?' => $object->getEntityAttributeId(),
        ]);

        return $this;
    }

    /**
     * Validate attribute data before save
     *
     * @param Mage_Catalog_Model_Resource_Eav_Attribute $object
     * @inheritDoc
     */
    #[Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object)
    {
        $this->_validateStoredAttribute($object)
            ->_validateOptionIds($object)
            ->validateOptionSwatches($object);

        $frontendLabel = $object->getFrontendLabel();
        if (is_array($frontendLabel)) {
            if (!isset($frontendLabel[0]) || is_null($frontendLabel[0]) || $frontendLabel[0] == '') {
                Mage::throwException(Mage::helper('eav')->__('Frontend label is not defined'));
            }

            $object->setFrontendLabel($frontendLabel[0])
                   ->setStoreLabels($frontendLabel);
        }

        /**
         * Set default source model.
         */
        if ($object->usesSource() && !$object->getDataByKey('source_model')) {
            $object->setSourceModel($object->getDefaultSourceModel());
        }

        return parent::_beforeSave($object);
    }

    /**
     * Refuse to save an attribute id that does not exist, or to change the entity type or user-defined flag of an
     * existing attribute
     *
     * An attribute belongs to one entity type for its whole life, and its values are stored for that type. Whether
     * it is user-defined decides whether the admin can delete it, so it changes only through setup scripts. The
     * stored row is read here because a model saved by id is not always loaded first, so its original data cannot
     * be trusted for these checks; for the same reason a code that differs from the stored one must be an
     * identifier, as the model requires of a renamed code.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _validateStoredAttribute(Mage_Core_Model_Abstract $object)
    {
        if ($object->getId() === null) {
            return $this;
        }

        $stored = $this->_getStoredAttributeData($object->getId());
        if ($stored === null) {
            Mage::throwException(Mage::helper('eav')->__('This attribute no longer exists.'));
        }

        $entityTypeId = $object->getDataByKey('entity_type_id');
        if ($entityTypeId !== null && (int) $entityTypeId !== (int) $stored['entity_type_id']) {
            Mage::throwException(Mage::helper('eav')->__('The entity type of an existing attribute cannot be changed.'));
        }

        $isUserDefined = $object->getDataByKey('is_user_defined');
        if ($isUserDefined !== null && (int) $isUserDefined !== (int) $stored['is_user_defined']) {
            Mage::throwException(Mage::helper('eav')->__('Whether an existing attribute is user-defined cannot be changed.'));
        }

        $code = $object->getDataByKey('attribute_code');
        if ($code !== null && $code !== $stored['attribute_code']
            && (!is_string($code) || preg_match(Mage_Eav_Model_Entity_Attribute::ATTRIBUTE_CODE_PATTERN, $code) !== 1)
        ) {
            Mage::throwException(Mage::helper('core')->__('Please use only letters (a-z or A-Z), numbers (0-9) or underscore(_) in this field, first character should be a letter.'));
        }

        return $this;
    }

    /**
     * Retrieve the stored entity type, code and user-defined flag of an attribute
     *
     * @param  int|string                $attributeId
     * @return null|array<string, mixed> entity_type_id, attribute_code and is_user_defined, or null if missing
     */
    protected function _getStoredAttributeData($attributeId)
    {
        $adapter = $this->_getWriteAdapter();
        $select  = $adapter->select()
            ->from($this->getMainTable(), ['entity_type_id', 'attribute_code', 'is_user_defined'])
            ->where('attribute_id = ?', $attributeId);
        $row = $adapter->fetchRow($select);

        return is_array($row) ? $row : null;
    }

    /**
     * Refuse options posted for update or delete that belong to another attribute
     *
     * Option ids are the keys of option[value], option[order], option[delete] and option[swatch], read the way
     * _saveOption() reads them: a key that is not a number names a new option.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _validateOptionIds(Mage_Core_Model_Abstract $object)
    {
        $option = $object->getOption();
        if (!is_array($option)) {
            return $this;
        }

        $optionIds = [];
        foreach (['value', 'order', 'delete', 'swatch'] as $key) {
            if (isset($option[$key]) && is_array($option[$key])) {
                foreach (array_keys($option[$key]) as $optionId) {
                    if ((int) $optionId !== 0) {
                        $optionIds[] = (int) $optionId;
                    }
                }
            }
        }

        if ($optionIds === []) {
            return $this;
        }

        $ownOptionIds = $object->getId() === null ? [] : $this->_getAttributeOptionIds($object->getId());
        if (array_diff($optionIds, $ownOptionIds) !== []) {
            Mage::throwException(Mage::helper('eav')->__('The attribute option does not belong to this attribute.'));
        }

        return $this;
    }

    /**
     * Refuse swatch colors that are not hexadecimal colors and store the valid ones as #rrggbb
     *
     * A swatch is the color that configurable swatches paints into the fallback swatch image, the only place it is
     * read as a color, and the attribute editor writes it back into a form field. An empty value removes the swatch.
     *
     * @throws Mage_Core_Exception
     */
    protected function validateOptionSwatches(Mage_Core_Model_Abstract $object): static
    {
        $option = $object->getOption();
        if (!is_array($option) || !isset($option['swatch'])) {
            return $this;
        }

        if (!is_array($option['swatch'])) {
            Mage::throwException(Mage::helper('eav')->__('The swatch color must be a hexadecimal color such as #ff0000.'));
        }

        foreach ($option['swatch'] as $optionId => $swatch) {
            // The values _saveOption() reads as "no swatch"
            if (in_array($swatch, [null, false, '', '0', 0], true)) {
                continue;
            }

            $color = is_string($swatch) ? $this->normalizeSwatchColor($swatch) : null;
            if ($color === null) {
                Mage::throwException(Mage::helper('eav')->__('The swatch color must be a hexadecimal color such as #ff0000.'));
            }

            $option['swatch'][$optionId] = $color;
        }

        $object->setOption($option);

        return $this;
    }

    /**
     * Return a hexadecimal color (#rgb or #rrggbb, any case) as lower-case #rrggbb, or null for anything else
     */
    protected function normalizeSwatchColor(string $color): ?string
    {
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/iD', $color, $matches) !== 1) {
            return null;
        }

        $hex = strtolower($matches[1]);
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return '#' . $hex;
    }

    /**
     * Retrieve the ids of an attribute's options
     *
     * @param  int|string $attributeId
     * @return int[]
     */
    protected function _getAttributeOptionIds($attributeId)
    {
        $adapter = $this->_getWriteAdapter();
        $select  = $adapter->select()
            ->from($this->getTable('eav/attribute_option'), ['option_id'])
            ->where('attribute_id = ?', $attributeId);

        return array_map(intval(...), $adapter->fetchCol($select));
    }

    /**
     * Save additional attribute data after save attribute
     *
     * @param Mage_Eav_Model_Entity_Attribute $object
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object)
    {
        $this->_saveStoreLabels($object)
             ->_saveAdditionalAttributeData($object)
             ->saveInSetIncluding($object)
             ->_saveOption($object);

        return parent::_afterSave($object);
    }

    /**
     * Save store labels
     *
     * @return $this
     */
    protected function _saveStoreLabels(Mage_Core_Model_Abstract $object)
    {
        $storeLabels = $object->getStoreLabels();
        if (is_array($storeLabels)) {
            $adapter = $this->_getWriteAdapter();
            if ($object->getId()) {
                $condition = ['attribute_id =?' => $object->getId()];
                $adapter->delete($this->getTable('eav/attribute_label'), $condition);
            }

            foreach ($storeLabels as $storeId => $label) {
                if ($storeId == 0) {
                    continue;
                }

                if (!strlen($label)) {
                    continue;
                }

                $bind = [
                    'attribute_id' => $object->getId(),
                    'store_id'     => $storeId,
                    'value'        => $label,
                ];
                $adapter->insert($this->getTable('eav/attribute_label'), $bind);
            }
        }

        return $this;
    }

    /**
     * Save additional data of attribute
     *
     * @return $this
     */
    protected function _saveAdditionalAttributeData(Mage_Core_Model_Abstract $object)
    {
        $additionalTable = $this->getAdditionalAttributeTable($object->getEntityTypeId());
        if ($additionalTable) {
            $adapter    = $this->_getWriteAdapter();
            $data       = $this->_prepareDataForTable($object, $this->getTable($additionalTable));
            $bind       = [':attribute_id' => $object->getId()];
            $select     = $adapter->select()
                ->from($this->getTable($additionalTable), ['attribute_id'])
                ->where('attribute_id = :attribute_id');
            $result     = $adapter->fetchOne($select, $bind);
            if ($result) {
                $where  = ['attribute_id = ?' => $object->getId()];
                $adapter->update($this->getTable($additionalTable), $data, $where);
            } else {
                $adapter->insert($this->getTable($additionalTable), $data);
            }
        }

        return $this;
    }

    /**
     * Save in set including
     *
     * @return $this
     */
    public function saveInSetIncluding(Mage_Core_Model_Abstract $object)
    {
        $attributeId = (int) $object->getId();
        $setId       = (int) $object->getAttributeSetId();
        $groupId     = (int) $object->getAttributeGroupId();

        if ($setId && $groupId && $object->getEntityTypeId()) {
            $adapter = $this->_getWriteAdapter();
            $table   = $this->getTable('eav/entity_attribute');

            $sortOrder = (($object->getSortOrder()) ? $object->getSortOrder() : $this->_getMaxSortOrder($object) + 1);
            $data = [
                'entity_type_id'     => $object->getEntityTypeId(),
                'attribute_set_id'   => $setId,
                'attribute_group_id' => $groupId,
                'attribute_id'       => $attributeId,
                'sort_order'         => $sortOrder,
            ];

            $where = [
                'attribute_id =?'     => $attributeId,
                'attribute_set_id =?' => $setId,
            ];

            $adapter->delete($table, $where);
            $adapter->insert($table, $data);
        }

        return $this;
    }

    /**
     *  Save attribute options
     *
     * @return $this
     */
    protected function _saveOption(Mage_Core_Model_Abstract $object)
    {
        $option = $object->getOption();
        if (is_array($option)) {
            $adapter            = $this->_getWriteAdapter();
            $optionTable        = $this->getTable('eav/attribute_option');
            $optionValueTable   = $this->getTable('eav/attribute_option_value');
            $optionSwatchTable  = $this->getTable('eav/attribute_option_swatch');

            $stores = Mage::app()->getStores(true);
            if (isset($option['value'])) {
                $attributeDefaultValue = [];
                if (!is_array($object->getDefault())) {
                    $object->setDefault([]);
                }

                foreach ($option['value'] as $optionId => $values) {
                    $intOptionId = (int) $optionId;
                    if (!empty($option['delete'][$optionId])) {
                        if ($intOptionId) {
                            $adapter->delete($optionTable, [
                                'option_id = ?'    => $intOptionId,
                                'attribute_id = ?' => $object->getId(),
                            ]);
                            $adapter->delete($optionSwatchTable, ['option_id = ?' => $intOptionId]);
                        }

                        continue;
                    }

                    $sortOrder = empty($option['order'][$optionId]) ? 0 : $option['order'][$optionId];
                    if (!$intOptionId) {
                        $data = [
                            'attribute_id'  => $object->getId(),
                            'sort_order'    => $sortOrder,
                        ];
                        $adapter->insert($optionTable, $data);
                        $intOptionId = $adapter->lastInsertId($optionTable);
                    } else {
                        $data  = ['sort_order'    => $sortOrder];
                        $where = [
                            'option_id =?'    => $intOptionId,
                            'attribute_id =?' => $object->getId(),
                        ];
                        $adapter->update($optionTable, $data, $where);
                    }

                    if (in_array($optionId, $object->getDefault())) {
                        if ($object->getFrontendInput() == 'multiselect') {
                            $attributeDefaultValue[] = $intOptionId;
                        } elseif ($object->getFrontendInput() == 'select') {
                            $attributeDefaultValue = [$intOptionId];
                        }
                    }

                    // Default value
                    if (!isset($values[0])) {
                        Mage::throwException(Mage::helper('eav')->__('Default option value is not defined'));
                    }

                    $adapter->delete($optionValueTable, ['option_id =?' => $intOptionId]);
                    foreach ($stores as $store) {
                        if (isset($values[$store->getId()])
                            && (!empty($values[$store->getId()])
                            || $values[$store->getId()] == '0')
                        ) {
                            $data = [
                                'option_id' => $intOptionId,
                                'store_id'  => $store->getId(),
                                'value'     => $values[$store->getId()],
                            ];
                            $adapter->insert($optionValueTable, $data);
                        }
                    }

                    // Swatch Value
                    if (isset($option['swatch'][$optionId])) {
                        if ($option['swatch'][$optionId]) {
                            $data = [
                                'option_id' => $intOptionId,
                                'value'     => $option['swatch'][$optionId],
                                'filename'  => Mage::helper('configurableswatches')->getHyphenatedString($values[0]) . Mage_ConfigurableSwatches_Helper_Productimg::SWATCH_FILE_EXT,
                            ];
                            $adapter->insertOnDuplicate($optionSwatchTable, $data);
                        } else {
                            $adapter->delete($optionSwatchTable, ['option_id = ?' => $intOptionId]);
                        }
                    }
                }

                $bind  = ['default_value' => implode(',', $attributeDefaultValue)];
                $where = ['attribute_id =?' => $object->getId()];
                $adapter->update($this->getMainTable(), $bind, $where);
            }

            if (isset($option['swatch'])) {
                Mage::helper('configurableswatches/productimg')->clearSwatchesCache();
            }
        }

        return $this;
    }

    /**
     * Retrieve attribute id by entity type code and attribute code
     *
     * @param  string $entityType
     * @param  string $code
     * @return string
     */
    public function getIdByCode($entityType, $code)
    {
        $adapter = $this->_getReadAdapter();
        $bind    = [
            ':entity_type_code' => $entityType,
            ':attribute_code'   => $code,
        ];
        $select = $adapter->select()
            ->from(['a' => $this->getTable('eav/attribute')], ['a.attribute_id'])
            ->join(
                ['t' => $this->getTable('eav/entity_type')],
                'a.entity_type_id = t.entity_type_id',
                [],
            )
            ->where('t.entity_type_code = :entity_type_code')
            ->where('a.attribute_code = :attribute_code');

        return $adapter->fetchOne($select, $bind);
    }

    /**
     * Retrieve attribute codes by front-end type
     *
     * @param  string $frontendType
     * @return array
     */
    public function getAttributeCodesByFrontendType($frontendType)
    {
        $adapter = $this->_getReadAdapter();
        $bind    = [':frontend_input' => $frontendType];
        $select  = $adapter->select()
            ->from($this->getTable('eav/attribute'), 'attribute_code')
            ->where('frontend_input = :frontend_input');

        return $adapter->fetchCol($select, $bind);
    }

    /**
     * Retrieve Select For Flat Attribute update
     *
     * @param  int              $storeId
     * @return Varien_Db_Select
     */
    public function getFlatUpdateSelect(Mage_Eav_Model_Entity_Attribute_Abstract $attribute, $storeId)
    {
        return $this->getFlatUpdateSelectForAttributes([$attribute], (int) $storeId);
    }

    /**
     * Use distinct aliases for each pair of default and store values. For a single
     * attribute keep the original t1 and t2 aliases for callers extending the select.
     *
     * @param non-empty-list<Mage_Eav_Model_Entity_Attribute_Abstract> $attributes
     * @param array<string, true>                                      $labels     Codes that also need the store-specific option label
     */
    public function getFlatUpdateSelectForAttributes(
        array $attributes,
        int $storeId,
        array $labels = [],
    ): Varien_Db_Select {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select();
        $alias = 0;
        foreach ($attributes as $attribute) {
            $default = 't' . ++$alias;
            $store = 't' . ++$alias;
            $table = $attribute->getBackend()->getTable();
            $condition = 'e.entity_id = %1$s.entity_id'
                . ' AND %1$s.entity_type_id = ' . $attribute->getEntityTypeId()
                . ' AND %1$s.attribute_id = ' . $attribute->getId()
                . ' AND %1$s.store_id = %2$d';
            $defaultCondition = sprintf($condition, $default, Mage_Core_Model_App::ADMIN_STORE_ID);
            if ($attribute->getFlatAddChildData()) {
                $defaultCondition .= " AND e.child_id = {$default}.entity_id";
                $select->where('e.is_child = ?', 0);
            }

            $value = $adapter->getCheckSql("{$store}.value_id > 0", "{$store}.value", "{$default}.value");
            $select->joinLeft([$default => $table], $defaultCondition, [])
                ->joinLeft(
                    [$store => $table],
                    sprintf($condition, $store, $storeId),
                    [$attribute->getAttributeCode() => $value],
                );

            $code = $attribute->getAttributeCode();
            if (isset($labels[$code])) {
                $options = $this->getTable('eav/attribute_option_value');
                $base = 'opt' . ++$alias;
                $local = 'opt' . ++$alias;
                $label = $adapter->getCheckSql("{$local}.value_id > 0", "{$local}.value", "{$base}.value");
                $select->joinLeft([$base => $options], "{$base}.option_id = {$value} AND {$base}.store_id = 0", [])
                    ->joinLeft(
                        [$local => $options],
                        "{$local}.option_id = {$value} AND {$local}.store_id = {$storeId}",
                        [$code . '_value' => $label],
                    );
            }
        }

        return $select;
    }

    /**
     * Returns the column descriptions for a table
     *
     * @param  string $table
     * @return array
     */
    public function describeTable($table)
    {
        return $this->_getReadAdapter()->describeTable($table);
    }

    /**
     * Retrieve additional attribute table name for specified entity type
     *
     * @param  int    $entityTypeId
     * @return string
     */
    public function getAdditionalAttributeTable($entityTypeId)
    {
        return Mage::getResourceSingleton('eav/entity_type')->getAdditionalAttributeTable($entityTypeId);
    }

    /**
     * Load additional attribute data.
     * Load label of current active store
     *
     * @return $this
     */
    #[Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object)
    {
        /** @var Mage_Eav_Model_Entity_Type $entityType */
        $entityType = $object->getDataByKey('entity_type');
        if ($entityType) {
            $additionalTable = $entityType->getAdditionalAttributeTable();
        } else {
            $additionalTable = $this->getAdditionalAttributeTable($object->getEntityTypeId());
        }

        if ($additionalTable) {
            $adapter = $this->_getReadAdapter();
            $bind    = [':attribute_id' => $object->getId()];
            $select  = $adapter->select()
                ->from($this->getTable($additionalTable))
                ->where('attribute_id = :attribute_id');

            $result = $adapter->fetchRow($select, $bind);
            if ($result) {
                $object->addData($result);
            }
        }

        return $this;
    }

    /**
     * Retrieve store labels by given attribute id
     *
     * @param  int   $attributeId
     * @return array
     */
    public function getStoreLabelsByAttributeId($attributeId)
    {
        $adapter   = $this->_getReadAdapter();
        $bind      = [':attribute_id' => $attributeId];
        $select    = $adapter->select()
            ->from($this->getTable('eav/attribute_label'), ['store_id', 'value'])
            ->where('attribute_id = :attribute_id');

        return $adapter->fetchPairs($select, $bind);
    }

    /**
     * Load by given attributes ids and return only exist attribute ids
     *
     * @param  array $attributeIds
     * @return array
     */
    public function getValidAttributeIds($attributeIds)
    {
        $adapter   = $this->_getReadAdapter();
        $select    = $adapter->select()
            ->from($this->getMainTable(), ['attribute_id'])
            ->where('attribute_id IN (?)', $attributeIds);

        return $adapter->fetchCol($select);
    }
}
