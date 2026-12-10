<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

/**
 * Quote addresses shipping rates collection
 *
 * @package    Mage_Sales
 *
 * @extends Mage_Core_Model_Resource_Db_Collection_Abstract<Mage_Sales_Model_Quote_Address_Rate>
 */
class Mage_Sales_Model_Resource_Quote_Address_Rate_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * Whether to load fixed items only
     *
     * @var bool
     */
    protected $_allowFixedOnly   = false;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('sales/quote_address_rate');
    }

    /**
     * Set filter by address id
     *
     * @param  int   $addressId
     * @return $this
     */
    public function setAddressFilter($addressId)
    {
        if ($addressId) {
            $this->addFieldToFilter('address_id', $addressId);
        } else {
            $this->_totalRecords = 0;
            $this->_setIsLoaded(true);
        }

        return $this;
    }

    /**
     * Setter for loading fixed items only
     *
     * @param  bool  $value
     * @return $this
     */
    public function setFixedOnlyFilter($value)
    {
        $this->_allowFixedOnly = (bool) $value;
        return $this;
    }

    /**
     * Don't add item to the collection if only fixed are allowed and its carrier is not fixed
     *
     * @param Mage_Sales_Model_Quote_Address_Rate $rate
     * @inheritDoc
     * @throws Exception
     */
    #[Override]
    public function addItem(Varien_Object $rate)
    {
        if ($this->_allowFixedOnly) {
            $carrier = Mage::getModel('shipping/config')->getCarrierInstance($rate->getCarrier());
            if (!$carrier instanceof Mage_Shipping_Model_Carrier_Abstract) {
                return $this;
            }

            if (!$carrier->isFixed()) {
                return $this;
            }
        }

        return parent::addItem($rate);
    }
}
