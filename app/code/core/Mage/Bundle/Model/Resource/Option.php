<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Bundle
 */

/**
 * Bundle Option Resource Model
 *
 * @package    Mage_Bundle
 */
class Mage_Bundle_Model_Resource_Option extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('bundle/option', 'option_id');
    }

    /**
     * Refuse to save an existing bundle option under another product
     *
     * Saving a option model that has an id updates that option, so a parent_id other than the option's own
     * would move another product's option.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object)
    {
        if ($object->getId() !== null && $object->hasData('parent_id')) {
            $parentIds = $this->getParentIdsByOptionIds([$object->getId()]);
            $parentId = reset($parentIds);
            if ($parentId !== false && $parentId !== (int) $object->getDataByKey('parent_id')) {
                Mage::throwException(
                    Mage::helper('bundle')->__('The bundle option with ID "%s" belongs to another product.', $object->getId()),
                );
            }
        }

        parent::_beforeSave($object);
        return $this;
    }

    /**
     * Get the bundle product of each existing option
     *
     * Ids are compared as integers, as MySQL compares a string with the integer id column. Reads from the
     * write connection, so the result is that of the current transaction.
     *
     * @param  array<mixed>    $optionIds values that are not scalar are skipped
     * @return array<int, int> bundle product id by option id, for the options that exist
     */
    public function getParentIdsByOptionIds(array $optionIds)
    {
        $optionIds = array_values(array_unique(array_map(intval(...), array_filter($optionIds, is_scalar(...)))));
        if ($optionIds === []) {
            return [];
        }

        $adapter = $this->_getWriteAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable(), ['option_id', 'parent_id'])
            ->where('option_id IN (?)', $optionIds);

        return array_map(intval(...), $adapter->fetchPairs($select));
    }

    /**
     * @return $this
     */
    #[Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object)
    {
        parent::_afterSave($object);

        $condition = [
            'option_id = ?' => $object->getId(),
            'store_id = ? OR store_id = 0' => $object->getStoreId(),
        ];

        $write = $this->_getWriteAdapter();
        $write->delete($this->getTable('bundle/option_value'), $condition);

        $data = new Varien_Object();
        $data->setOptionId($object->getId())
            ->setStoreId($object->getStoreId())
            ->setTitle($object->getTitle());

        $write->insert($this->getTable('bundle/option_value'), $data->getData());

        /**
         * also saving default value if this store view scope
         */

        if ($object->getStoreId()) {
            $data->setStoreId(0);
            $data->setTitle($object->getDefaultTitle());
            $write->insert($this->getTable('bundle/option_value'), $data->getData());
        }

        return $this;
    }

    /**
     * After delete process
     *
     * @return $this
     */
    #[Override]
    protected function _afterDelete(Mage_Core_Model_Abstract $object)
    {
        parent::_afterDelete($object);

        $this->_getWriteAdapter()->delete(
            $this->getTable('bundle/option_value'),
            ['option_id = ?' => $object->getId()],
        );

        return $this;
    }

    /**
     * Retrieve options searchable data
     *
     * @param  int   $productId
     * @param  int   $storeId
     * @return array
     */
    public function getSearchableData($productId, $storeId)
    {
        $adapter = $this->_getReadAdapter();

        $title = $adapter->getCheckSql(
            'option_title_store.title IS NOT NULL',
            'option_title_store.title',
            'option_title_default.title',
        );
        $bind = [
            'store_id'   => $storeId,
            'product_id' => $productId,
        ];
        $select = $adapter->select()
            ->from(['opt' => $this->getMainTable()], [])
            ->join(
                ['option_title_default' => $this->getTable('bundle/option_value')],
                'option_title_default.option_id = opt.option_id AND option_title_default.store_id = 0',
                [],
            )
            ->joinLeft(
                ['option_title_store' => $this->getTable('bundle/option_value')],
                'option_title_store.option_id = opt.option_id AND option_title_store.store_id = :store_id',
                ['title' => $title],
            )
            ->where('opt.parent_id=:product_id');
        if (!$searchData = $adapter->fetchCol($select, $bind)) {
            return [];
        }

        return $searchData;
    }
}
