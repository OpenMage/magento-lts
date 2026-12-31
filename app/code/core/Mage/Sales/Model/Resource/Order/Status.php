<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

/**
 * Order status resource model
 *
 * @package    Mage_Sales
 */
class Mage_Sales_Model_Resource_Order_Status extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Status labels table
     *
     * @var string
     */
    protected $_labelsTable;

    /**
     * Status state table
     *
     * @var string
     */
    protected $_stateTable;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('sales/order_status', 'status');
        $this->_isPkAutoIncrement = false;
        $this->_labelsTable = $this->getTable('sales/order_status_label');
        $this->_stateTable  = $this->getTable('sales/order_status_state');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _getLoadSelect($field, $value, $object)
    {
        if ($field == 'default_state') {
            return $this->_getReadAdapter()->select()
                ->from($this->getMainTable(), ['label'])
                ->join(
                    ['state_table' => $this->_stateTable],
                    $this->getMainTable() . '.status = state_table.status',
                    'status',
                )
                ->where('state_table.state = ?', $value)
                ->order('state_table.is_default DESC')
                ->limit(1);
        }

        return parent::_getLoadSelect($field, $value, $object);
    }

    /**
     * Refuse to create a status whose code does not have the required format
     *
     * The status code is the primary key and is not auto-incremented, so save() inserts a row for any
     * code that does not exist yet. Existing statuses keep their code, whatever its format.
     *
     * @inheritDoc
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object)
    {
        $code = $object->getDataByKey('status');
        if (!$this->_statusExists($code)) {
            $validator = $object instanceof Mage_Sales_Model_Order_Status
                ? $object
                : Mage::getSingleton('sales/order_status');
            if (!$validator->isValidStatusCode($code)) {
                Mage::throwException(Mage::helper('sales')->__(
                    'The status code must be 2 to 32 characters long and contain only lowercase letters (a-z), digits (0-9) and underscores (_), starting with a letter.',
                ));
            }
        }

        return parent::_beforeSave($object);
    }

    /**
     * Check whether a status with the given code exists
     *
     * @param mixed $code
     */
    protected function _statusExists($code): bool
    {
        if (!is_scalar($code) || (string) $code === '') {
            return false;
        }

        $select = $this->_getWriteAdapter()->select()
            ->from($this->getMainTable(), ['status'])
            ->where('status = ?', (string) $code)
            ->limit(1);

        return $this->_getWriteAdapter()->fetchOne($select) !== false;
    }

    /**
     * Store labels getter
     *
     * @return array
     */
    public function getStoreLabels(Mage_Core_Model_Abstract $status)
    {
        $select = $this->_getWriteAdapter()->select()
            ->from($this->_labelsTable, ['store_id', 'label'])
            ->where('status = ?', $status->getStatus());
        return $this->_getReadAdapter()->fetchPairs($select);
    }

    /**
     * Save status labels per store
     *
     * @param Mage_Sales_Model_Order|Mage_Sales_Model_Order_Status $object
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object)
    {
        if ($object->hasStoreLabels()) {
            $labels = $object->getStoreLabels();
            $this->_getWriteAdapter()->delete(
                $this->_labelsTable,
                ['status = ?' => $object->getStatus()],
            );
            $data = [];
            foreach ($labels as $storeId => $label) {
                if (empty($label)) {
                    continue;
                }

                $data[] = [
                    'status'    => $object->getStatus(),
                    'store_id'  => $storeId,
                    'label'     => $label,
                ];
            }

            if ($data !== []) {
                $this->_getWriteAdapter()->insertMultiple($this->_labelsTable, $data);
            }
        }

        return parent::_afterSave($object);
    }

    /**
     * Assign order status to order state
     *
     * @param  string $status
     * @param  string $state
     * @param  bool   $isDefault
     * @return $this
     */
    public function assignState($status, $state, $isDefault)
    {
        if ($isDefault) {
            $this->_getWriteAdapter()->update(
                $this->_stateTable,
                ['is_default' => 0],
                ['state = ?' => $state],
            );
        }

        $this->_getWriteAdapter()->insertOnDuplicate(
            $this->_stateTable,
            [
                'status'     => $status,
                'state'      => $state,
                'is_default' => (int) $isDefault,
            ],
        );
        return $this;
    }

    /**
     * Unassign order status from order state
     *
     * @param  string $status
     * @param  string $state
     * @return $this
     */
    public function unassignState($status, $state)
    {
        $select = $this->_getWriteAdapter()->select()
            ->from($this->_stateTable, ['qty' => new Zend_Db_Expr('COUNT(*)')])
            ->where('state = ?', $state);

        if ($this->_getWriteAdapter()->fetchOne($select) == 1) {
            throw new Mage_Core_Exception(
                Mage::helper('sales')->__("Last status can't be unassigned from state."),
            );
        }

        $select = $this->_getWriteAdapter()->select()
            ->from($this->_stateTable, 'is_default')
            ->where('state = ?', $state)
            ->where('status = ?', $status)
            ->limit(1);
        $isDefault = $this->_getWriteAdapter()->fetchOne($select);
        $this->_getWriteAdapter()->delete(
            $this->_stateTable,
            [
                'state = ?' => $state,
                'status = ?' => $status,
            ],
        );

        if ($isDefault) {
            $select = $this->_getWriteAdapter()->select()
                ->from($this->_stateTable, 'status')
                ->where('state = ?', $state)
                ->limit(1);
            $defaultStatus = $this->_getWriteAdapter()->fetchOne($select);
            if ($defaultStatus) {
                $this->_getWriteAdapter()->update(
                    $this->_stateTable,
                    ['is_default' => 1],
                    [
                        'state = ?' => $state,
                        'status = ?' => $defaultStatus,
                    ],
                );
            }
        }

        return $this;
    }
}
