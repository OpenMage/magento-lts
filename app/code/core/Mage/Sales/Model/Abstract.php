<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */
/**
 * Sales abstract model
 * Provide date processing functionality
 *
 * @method Mage_Sales_Model_Resource_Order_Abstract _getResource()
 * @method Mage_Sales_Model_Resource_Order_Abstract getResource()
 * @method $this                                    setBillingAddress(Mage_Customer_Model_Address_Abstract $address)
 * @method $this                                    setShippingAddress(Mage_Customer_Model_Address_Abstract $address)
 * @method $this                                    setTransactionId(int $value)
 */
abstract class Mage_Sales_Model_Abstract extends Mage_Core_Model_Abstract
{
    public const XML_PATH_EMAIL_ENABLE_QUEUE_USAGE = 'sales_email/general/enable_queue_usage';

    /**
     * Get object store identifier
     *
     * @return int|Mage_Core_Model_Store|string
     */
    abstract public function getStore();

    /**
     * Processing object after save data
     * Updates relevant grid table records.
     *
     * @return $this
     */
    #[Override]
    public function afterCommitCallback()
    {
        if (!$this->getForceUpdateGridRecords()) {
            $this->_getResource()->updateGridRecords($this->getId());
        }

        return parent::afterCommitCallback();
    }

    /**
     * Get object created at date affected current active store timezone
     *
     * @return Zend_Date
     */
    public function getCreatedAtDate()
    {
        return Mage::app()->getLocale()->date(
            Varien_Date::toTimestamp($this->getCreatedAt()),
            null,
            null,
            true,
        );
    }

    /**
     * Get object created at date affected with object store timezone
     *
     * @return Zend_Date
     */
    public function getCreatedAtStoreDate()
    {
        return Mage::app()->getLocale()->storeDate(
            $this->getStore(),
            Varien_Date::toTimestamp($this->getCreatedAt()),
            true,
        );
    }
    /**
     * @return null|string
     */
    public function getBackUrl()
    {
        return $this->getDataByKey('back_url');
    }
    /**
     * @return null|Mage_Customer_Model_Address_Abstract
     */
    public function getBillingAddress()
    {
        return $this->getDataByKey('billing_address');
    }
    /**
     * @return null|bool
     */
    public function getForceUpdateGridRecords()
    {
        return $this->getDataByKey('force_update_grid_records');
    }
    /**
     * @return null|Mage_Customer_Model_Address_Abstract
     */
    public function getShippingAddress()
    {
        return $this->getDataByKey('shipping_address');
    }
}
