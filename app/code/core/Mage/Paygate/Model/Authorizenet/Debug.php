<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paygate
 */
/**
 * @package    Mage_Paygate
 *
 * @method Mage_Paygate_Model_Resource_Authorizenet_Debug            _getResource()
 * @method Mage_Paygate_Model_Resource_Authorizenet_Debug_Collection getCollection()
 * @method Mage_Paygate_Model_Resource_Authorizenet_Debug            getResource()
 * @method Mage_Paygate_Model_Resource_Authorizenet_Debug_Collection getResourceCollection()
 * @method $this                                                     setRequestBody(string $value)
 * @method $this                                                     setRequestDump(string $value)
 * @method $this                                                     setRequestSerialized(string $value)
 * @method $this                                                     setResponseBody(string $value)
 * @method $this                                                     setResultDump(string $value)
 * @method $this                                                     setResultSerialized(string $value)
 */
class Mage_Paygate_Model_Authorizenet_Debug extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('paygate/authorizenet_debug');
    }
    /**
     * @return null|string
     */
    public function getRequestBody()
    {
        return $this->getDataByKey('request_body');
    }
    /**
     * @return null|string
     */
    public function getRequestDump()
    {
        return $this->getDataByKey('request_dump');
    }
    /**
     * @return null|string
     */
    public function getRequestSerialized()
    {
        return $this->getDataByKey('request_serialized');
    }
    /**
     * @return null|string
     */
    public function getResponseBody()
    {
        return $this->getDataByKey('response_body');
    }
    /**
     * @return null|string
     */
    public function getResultDump()
    {
        return $this->getDataByKey('result_dump');
    }
    /**
     * @return null|string
     */
    public function getResultSerialized()
    {
        return $this->getDataByKey('result_serialized');
    }
}
