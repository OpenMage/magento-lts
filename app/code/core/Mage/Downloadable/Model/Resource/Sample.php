<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Downloadable
 */

/**
 * Downloadable Product  Samples resource model
 *
 * @package    Mage_Downloadable
 */
class Mage_Downloadable_Model_Resource_Sample extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('downloadable/sample', 'sample_id');
    }

    /**
     * Refuse to save an existing sample under another product
     *
     * Saving a sample model that has an id updates that sample, so a product_id other than the sample's own
     * would move another product's sample.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object)
    {
        if ($object->getId() !== null && $object->hasData('product_id')) {
            $productIds = $this->getProductIdsBySampleIds([$object->getId()]);
            $productId = reset($productIds);
            if ($productId !== false && $productId !== (int) $object->getData('product_id')) {
                Mage::throwException(
                    Mage::helper('downloadable')->__('The downloadable sample with ID "%s" belongs to another product.', $object->getId()),
                );
            }
        }

        parent::_beforeSave($object);
        return $this;
    }

    /**
     * Get the product of each existing sample
     *
     * Ids are compared as integers, as MySQL compares a string with the integer id column. Reads from the
     * write connection, so the result is that of the current transaction.
     *
     * @param  array<mixed>    $sampleIds values that are not scalar are skipped
     * @return array<int, int> product id by sample id, for the samples that exist
     */
    public function getProductIdsBySampleIds(array $sampleIds)
    {
        $sampleIds = array_values(array_unique(array_map(intval(...), array_filter($sampleIds, is_scalar(...)))));
        if ($sampleIds === []) {
            return [];
        }

        $adapter = $this->_getWriteAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable(), ['sample_id', 'product_id'])
            ->where('sample_id IN (?)', $sampleIds);

        return array_map(intval(...), $adapter->fetchPairs($select));
    }

    /**
     * Save title of sample item in store scope
     *
     * @param  Mage_Downloadable_Model_Sample $sampleObject
     * @return $this
     */
    public function saveItemTitle($sampleObject)
    {
        $writeAdapter   = $this->_getWriteAdapter();
        $sampleTitleTable = $this->getTable('downloadable/sample_title');
        $bind = [
            ':sample_id' => $sampleObject->getId(),
            ':store_id'  => (int) $sampleObject->getStoreId(),
        ];
        $select = $writeAdapter->select()
            ->from($sampleTitleTable)
            ->where('sample_id=:sample_id AND store_id=:store_id');
        if ($writeAdapter->fetchOne($select, $bind)) {
            $where = [
                'sample_id = ?' => $sampleObject->getId(),
                'store_id = ?'  => (int) $sampleObject->getStoreId(),
            ];
            if ($sampleObject->getUseDefaultTitle()) {
                $writeAdapter->delete(
                    $sampleTitleTable,
                    $where,
                );
            } else {
                $writeAdapter->update(
                    $sampleTitleTable,
                    ['title' => $sampleObject->getTitle()],
                    $where,
                );
            }
        } elseif (!$sampleObject->getUseDefaultTitle()) {
            $writeAdapter->insert(
                $sampleTitleTable,
                [
                    'sample_id' => $sampleObject->getId(),
                    'store_id'  => (int) $sampleObject->getStoreId(),
                    'title'     => $sampleObject->getTitle(),
                ],
            );
        }

        return $this;
    }

    /**
     * Delete data by item(s)
     *
     * @param  array|int|Mage_Downloadable_Model_Sample $items
     * @return $this
     */
    public function deleteItems($items)
    {
        $writeAdapter = $this->_getWriteAdapter();
        $where = '';
        if ($items instanceof Mage_Downloadable_Model_Sample) {
            $where = ['sample_id = ?'    => $items->getId()];
        } else {
            $where = ['sample_id in (?)' => $items];
        }

        if ($where) {
            $writeAdapter->delete(
                $this->getMainTable(),
                $where,
            );
            $writeAdapter->delete(
                $this->getTable('downloadable/sample_title'),
                $where,
            );
        }

        return $this;
    }

    /**
     * Retrieve links searchable data
     *
     * @param  int   $productId
     * @param  int   $storeId
     * @return array
     */
    public function getSearchableData($productId, $storeId)
    {
        $adapter = $this->_getReadAdapter();
        $ifNullDefaultTitle = $adapter->getIfNullSql('st.title', 'd.title');
        $select = $adapter->select()
            ->from(['m' => $this->getMainTable()], null)
            ->join(
                ['d' => $this->getTable('downloadable/sample_title')],
                'd.sample_id=m.sample_id AND d.store_id=0',
                [],
            )
            ->joinLeft(
                ['st' => $this->getTable('downloadable/sample_title')],
                'st.sample_id=m.sample_id AND st.store_id=:store_id',
                ['title' => $ifNullDefaultTitle],
            )
            ->where('m.product_id=:product_id', $productId);
        $bind = [
            ':store_id'   => (int) $storeId,
            ':product_id' => $productId,
        ];

        return $adapter->fetchCol($select, $bind);
    }
}
