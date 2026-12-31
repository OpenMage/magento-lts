<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Dataflow
 */
/**
 * Dataflow Batch export model
 *
 * @package    Mage_Dataflow
 *
 * @method Mage_Dataflow_Model_Resource_Batch_Export _getResource()
 * @method Mage_Dataflow_Model_Resource_Batch_Export getResource()
 * @method $this                                     setBatchId(int $value)
 * @method $this                                     setStatus(int $value)
 */
class Mage_Dataflow_Model_Batch_Export extends Mage_Dataflow_Model_Batch_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('dataflow/batch_export');
    }
    /**
     * @return null|int
     */
    public function getBatchId()
    {
        return $this->getDataByKey('batch_id');
    }
    /**
     * @return null|int
     */
    public function getStatus()
    {
        return $this->getDataByKey('status');
    }
}
