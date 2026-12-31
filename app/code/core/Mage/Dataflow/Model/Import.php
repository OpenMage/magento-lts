<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Dataflow
 */
/**
 * DataFlow Import Model
 *
 * @package    Mage_Dataflow
 *
 * @method Mage_Dataflow_Model_Resource_Import            _getResource()
 * @method Mage_Dataflow_Model_Resource_Import_Collection getCollection()
 * @method Mage_Dataflow_Model_Resource_Import            getResource()
 * @method Mage_Dataflow_Model_Resource_Import_Collection getResourceCollection()
 * @method $this                                          setSerialNumber(int $value)
 * @method $this                                          setSessionId(int $value)
 * @method $this                                          setStatus(int $value)
 * @method $this                                          setValue(string $value)
 */
class Mage_Dataflow_Model_Import extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('dataflow/import');
    }
    /**
     * @return null|int
     */
    public function getSerialNumber()
    {
        return $this->getDataByKey('serial_number');
    }
    /**
     * @return null|int
     */
    public function getSessionId()
    {
        return $this->getDataByKey('session_id');
    }
    /**
     * @return null|int
     */
    public function getStatus()
    {
        return $this->getDataByKey('status');
    }
    /**
     * @return null|string
     */
    public function getValue()
    {
        return $this->getDataByKey('value');
    }
}
