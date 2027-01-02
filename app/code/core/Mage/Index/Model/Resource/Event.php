<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Index
 */

/**
 * Index Event Resource Model
 *
 * @package    Mage_Index
 */
class Mage_Index_Model_Resource_Event extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('index/event', 'event_id');
    }

    /**
     * Check if semilar event exist before start saving data
     *
     * @param Mage_Index_Model_Event $object
     * @inheritDoc
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object)
    {
        /**
         * Check if event already exist and merge previous data
         */
        if (!$object->getId()) {
            $select = $this->_getReadAdapter()->select()
                ->from($this->getMainTable())
                ->where('type=?', $object->getType())
                ->where('entity=?', $object->getEntity());
            if ($object->hasEntityPk()) {
                $select->where('entity_pk=?', $object->getEntityPk());
            }

            $data = $this->_getWriteAdapter()->fetchRow($select);
            if ($data) {
                $object->mergePreviousData($data);
            }
        }

        $object->cleanNewData();
        return parent::_beforeSave($object);
    }

    /**
     * Save assigned processes
     *
     * @param Mage_Index_Model_Event $object
     * @inheritDoc
     * @throws Mage_Core_Exception
     * @throws Zend_Db_Exception
     */
    #[Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object)
    {
        $processIds = $object->getProcessIds();
        if (is_array($processIds)) {
            $processTable = $this->getTable('index/process_event');
            if ($processIds === []) {
                $this->_getWriteAdapter()->delete($processTable);
            } else {
                foreach ($processIds as $processId => $processStatus) {
                    if (is_null($processStatus) || $processStatus == Mage_Index_Model_Process::EVENT_STATUS_DONE) {
                        $this->_getWriteAdapter()->delete($processTable, [
                            'process_id = ?' => $processId,
                            'event_id = ?'   => $object->getId(),
                        ]);
                        continue;
                    }

                    $data = [
                        'process_id' => $processId,
                        'event_id'   => $object->getId(),
                        'status'     => $processStatus,
                    ];
                    $this->_getWriteAdapter()->insertOnDuplicate($processTable, $data, ['status']);
                }
            }
        }

        return parent::_afterSave($object);
    }

    /**
     * Update status for events of process
     *
     * @param  array|int|Mage_Index_Model_Process $process
     * @param  string                             $status
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Zend_Db_Adapter_Exception
     */
    public function updateProcessEvents($process, $status = Mage_Index_Model_Process::EVENT_STATUS_DONE)
    {
        $whereCondition = '';
        if ($process instanceof Mage_Index_Model_Process) {
            $whereCondition = ['process_id = ?' => $process->getId()];
        } elseif (is_array($process) && $process !== []) {
            $whereCondition = ['process_id IN (?)' => $process];
        } elseif (!empty($process)) {
            $whereCondition = ['process_id = ?' => $process];
        }

        $this->_getWriteAdapter()->update(
            $this->getTable('index/process_event'),
            ['status' => $status],
            $whereCondition,
        );
        return $this;
    }

    /**
     * Retrieve unprocessed events list by specified process
     *
     * @param  Mage_Index_Model_Process $process
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getUnprocessedEvents($process)
    {
        return $this->_getReadAdapter()->fetchAll($this->getUnprocessedEventsSelect($process));
    }

    /**
     * Check for work without transferring the entire queue to PHP.
     */
    public function hasUnprocessedEvents(Mage_Index_Model_Process $process): bool
    {
        if (static::class !== self::class) {
            return count($this->getUnprocessedEvents($process)) > 0;
        }

        $select = $this->getUnprocessedEventsSelect($process)
            ->reset(Zend_Db_Select::COLUMNS)
            ->columns(new Zend_Db_Expr('1'))
            ->limit(1);

        return (bool) $this->_getReadAdapter()->fetchOne($select);
    }

    /**
     * @param Mage_Index_Model_Process $process
     */
    private function getUnprocessedEventsSelect($process): Varien_Db_Select
    {
        return $this->_getReadAdapter()->select()
            ->from($this->getTable('index/process_event'))
            ->where('process_id = ?', $process->getId())
            ->where('status = ?', Mage_Index_Model_Process::EVENT_STATUS_NEW);
    }
}
