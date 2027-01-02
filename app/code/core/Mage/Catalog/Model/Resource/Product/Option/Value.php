<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Catalog product custom option resource model
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Resource_Product_Option_Value extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('catalog/product_option_type_value', 'option_type_id');
    }

    /**
     * Refuse to save an existing option value under another option
     *
     * Saving a value model that has an id updates that value, so an option_id other than the value's own would
     * move another option's value, possibly another product's.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object)
    {
        if ($object->getId() !== null && $object->hasData('option_id')) {
            $optionIds = $this->getOptionIdsByValueIds([$object->getId()]);
            $optionId = reset($optionIds);
            if ($optionId !== false && $optionId !== (int) $object->getDataByKey('option_id')) {
                Mage::throwException(
                    Mage::helper('catalog')->__('The custom option value with ID "%s" belongs to another option.', $object->getId()),
                );
            }
        }

        parent::_beforeSave($object);
        return $this;
    }

    /**
     * Get the option of each existing option value
     *
     * Ids are compared as integers, as MySQL compares a string with the integer id column. Reads from the
     * write connection, so the result is that of the current transaction.
     *
     * @param  array<mixed>    $valueIds values that are not scalar are skipped
     * @return array<int, int> option id by option value (option_type_id), for the values that exist
     */
    public function getOptionIdsByValueIds(array $valueIds)
    {
        $valueIds = array_values(array_unique(array_map(intval(...), array_filter($valueIds, is_scalar(...)))));
        if ($valueIds === []) {
            return [];
        }

        $adapter = $this->_getWriteAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable(), ['option_type_id', 'option_id'])
            ->where('option_type_id IN (?)', $valueIds);

        return array_map(intval(...), $adapter->fetchPairs($select));
    }

    /**
     * Proceed operations after object is saved
     * Save options store data
     *
     * @return Mage_Core_Model_Resource_Db_Abstract
     */
    #[Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object)
    {
        $this->_saveValuePrices($object);
        $this->_saveValueTitles($object);

        return parent::_afterSave($object);
    }

    /**
     * Save option value price data
     */
    protected function _saveValuePrices(Mage_Core_Model_Abstract $object)
    {
        $priceTable = $this->getTable('catalog/product_option_type_price');

        $price      = (float) sprintf('%F', $object->getPrice());
        $priceType  = $object->getPriceType();

        if (!$object->getData('scope', 'price')) {
            //save for store_id = 0
            $select = $this->_getReadAdapter()->select()
                ->from($priceTable, 'option_type_id')
                ->where('option_type_id = ?', (int) $object->getId())
                ->where('store_id = ?', Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID);
            $optionTypeId = $this->_getReadAdapter()->fetchOne($select);

            if ($optionTypeId) {
                if ($object->getStoreId() == '0') {
                    $bind  = [
                        'price'         => $price,
                        'price_type'    => $priceType,
                    ];
                    $where = [
                        'option_type_id = ?'    => $optionTypeId,
                        'store_id = ?'          => Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID,
                    ];

                    $this->_getWriteAdapter()->update($priceTable, $bind, $where);
                }
            } else {
                $bind  = [
                    'option_type_id'    => (int) $object->getId(),
                    'store_id'          => Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID,
                    'price'             => $price,
                    'price_type'        => $priceType,
                ];
                $this->_getWriteAdapter()->insert($priceTable, $bind);
            }
        }

        $scope = (int) Mage::app()->getStore()->getConfig(Mage_Core_Model_Store::XML_PATH_PRICE_SCOPE);

        if ($object->getStoreId() != '0' && $scope === Mage_Core_Model_Store::PRICE_SCOPE_WEBSITE
            && !$object->getData('scope', 'price')
        ) {
            $baseCurrency = Mage::app()->getBaseCurrencyCode();

            $storeIds = Mage::app()->getStore($object->getStoreId())
                ->getWebsite()
                ->getStoreIds();
            if (is_array($storeIds)) {
                foreach ($storeIds as $storeId) {
                    if ($priceType == 'fixed') {
                        $storeCurrency = Mage::app()->getStore($storeId)->getBaseCurrencyCode();
                        $rate = Mage::getModel('directory/currency')->load($baseCurrency)->getRate($storeCurrency);
                        if (!$rate) {
                            $rate = 1;
                        }

                        $newPrice = $price * $rate;
                    } else {
                        $newPrice = $price;
                    }

                    $select = $this->_getReadAdapter()->select()
                        ->from($priceTable, 'option_type_id')
                        ->where('option_type_id = ?', (int) $object->getId())
                        ->where('store_id = ?', (int) $storeId);
                    $optionTypeId = $this->_getReadAdapter()->fetchOne($select);

                    if ($optionTypeId) {
                        $bind  = [
                            'price'         => $newPrice,
                            'price_type'    => $priceType,
                        ];
                        $where = [
                            'option_type_id = ?'    => (int) $optionTypeId,
                            'store_id = ?'          => (int) $storeId,
                        ];

                        $this->_getWriteAdapter()->update($priceTable, $bind, $where);
                    } else {
                        $bind  = [
                            'option_type_id'    => (int) $object->getId(),
                            'store_id'          => (int) $storeId,
                            'price'             => $newPrice,
                            'price_type'        => $priceType,
                        ];

                        $this->_getWriteAdapter()->insert($priceTable, $bind);
                    }
                }// end of foreach()
            }
        } elseif ($scope === Mage_Core_Model_Store::PRICE_SCOPE_WEBSITE && $object->getData('scope', 'price')) {
            $where = [
                'option_type_id = ?'    => (int) $object->getId(),
                'store_id = ?'          => (int) $object->getStoreId(),
            ];
            $this->_getWriteAdapter()->delete($priceTable, $where);
        }
    }

    /**
     * Save option value title data
     */
    protected function _saveValueTitles(Mage_Core_Model_Abstract $object)
    {
        $titleTable = $this->getTable('catalog/product_option_type_title');

        if (!$object->getData('scope', 'title')) {
            $select = $this->_getReadAdapter()->select()
                ->from($titleTable, ['option_type_id'])
                ->where('option_type_id = ?', (int) $object->getId())
                ->where('store_id = ?', 0);
            $optionTypeId = $this->_getReadAdapter()->fetchOne($select);

            if ($optionTypeId) {
                if ($object->getStoreId() == '0') {
                    $where = [
                        'option_type_id = ?'    => (int) $optionTypeId,
                        'store_id = ?'          => Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID,
                    ];
                    $bind  = [
                        'title' => $object->getTitle(),
                    ];
                    $this->_getWriteAdapter()->update($titleTable, $bind, $where);
                }
            } else {
                $bind  = [
                    'option_type_id'    => (int) $object->getId(),
                    'store_id'          => Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID,
                    'title'             => $object->getTitle(),
                ];
                $this->_getWriteAdapter()->insert($titleTable, $bind);
            }
        }

        if ($object->getStoreId() != '0' && !$object->getData('scope', 'title')) {
            $select = $this->_getReadAdapter()->select()
                ->from($titleTable, ['option_type_id'])
                ->where('option_type_id = ?', (int) $object->getId())
                ->where('store_id = ?', (int) $object->getStoreId());
            $optionTypeId = $this->_getReadAdapter()->fetchOne($select);

            if ($optionTypeId) {
                $bind  = [
                    'title' => $object->getTitle(),
                ];
                $where = [
                    'option_type_id = ?'    => (int) $optionTypeId,
                    'store_id = ?'          => (int) $object->getStoreId(),
                ];
                $this->_getWriteAdapter()->update($titleTable, $bind, $where);
            } else {
                $bind  = [
                    'option_type_id'    => (int) $object->getId(),
                    'store_id'          => (int) $object->getStoreId(),
                    'title'             => $object->getTitle(),
                ];
                $this->_getWriteAdapter()->insert($titleTable, $bind);
            }
        } elseif ($object->getData('scope', 'title')) {
            $where = [
                'option_type_id = ?'    => (int) $object->getId(),
                'store_id = ?'          => (int) $object->getStoreId(),
            ];
            $this->_getWriteAdapter()->delete($titleTable, $where);
        }
    }

    /**
     * Delete values by option id
     *
     * @param  int|string $optionId
     * @return $this
     */
    public function deleteValue($optionId)
    {
        $statement = $this->_getReadAdapter()->select()
            ->from($this->getTable('catalog/product_option_type_value'))
            ->where('option_id = ?', $optionId);

        $rowSet = $this->_getReadAdapter()->fetchAll($statement);

        foreach ($rowSet as $optionType) {
            $this->deleteValues($optionType['option_type_id']);
        }

        $this->_getWriteAdapter()->delete(
            $this->getMainTable(),
            [
                'option_id = ?' => $optionId,
            ],
        );

        return $this;
    }

    /**
     * Delete values by option type
     *
     * @param int $optionTypeId
     */
    public function deleteValues($optionTypeId)
    {
        $condition = [
            'option_type_id = ?' => $optionTypeId,
        ];

        $this->_getWriteAdapter()->delete(
            $this->getTable('catalog/product_option_type_price'),
            $condition,
        );

        $this->_getWriteAdapter()->delete(
            $this->getTable('catalog/product_option_type_title'),
            $condition,
        );
    }

    /**
     * Duplicate product options value
     *
     * @param  int                                     $oldOptionId
     * @param  int                                     $newOptionId
     * @return Mage_Catalog_Model_Product_Option_Value
     */
    public function duplicate(Mage_Catalog_Model_Product_Option_Value $object, $oldOptionId, $newOptionId)
    {
        $writeAdapter = $this->_getWriteAdapter();
        $readAdapter  = $this->_getReadAdapter();
        $select       = $readAdapter->select()
            ->from($this->getMainTable())
            ->where('option_id = ?', $oldOptionId);
        $valueData = $readAdapter->fetchAll($select);

        $valueCond = [];

        foreach ($valueData as $data) {
            $optionTypeId = $data[$this->getIdFieldName()];
            unset($data[$this->getIdFieldName()]);
            $data['option_id'] = $newOptionId;

            $writeAdapter->insert($this->getMainTable(), $data);
            $valueCond[$optionTypeId] = $writeAdapter->lastInsertId($this->getMainTable());
        }

        unset($valueData);

        foreach ($valueCond as $oldTypeId => $newTypeId) {
            // price
            $priceTable = $this->getTable('catalog/product_option_type_price');
            $columns = [
                new Zend_Db_Expr($newTypeId),
                'store_id', 'price', 'price_type',
            ];

            $select = $readAdapter->select()
                ->from($priceTable, [])
                ->where('option_type_id = ?', $oldTypeId)
                ->columns($columns);
            $insertSelect = $writeAdapter->insertFromSelect(
                $select,
                $priceTable,
                ['option_type_id', 'store_id', 'price', 'price_type'],
            );
            $writeAdapter->query($insertSelect);

            // title
            $titleTable = $this->getTable('catalog/product_option_type_title');
            $columns = [
                new Zend_Db_Expr($newTypeId),
                'store_id', 'title',
            ];

            $select = $this->_getReadAdapter()->select()
                ->from($titleTable, [])
                ->where('option_type_id = ?', $oldTypeId)
                ->columns($columns);
            $insertSelect = $writeAdapter->insertFromSelect(
                $select,
                $titleTable,
                ['option_type_id', 'store_id', 'title'],
            );
            $writeAdapter->query($insertSelect);
        }

        return $object;
    }
}
