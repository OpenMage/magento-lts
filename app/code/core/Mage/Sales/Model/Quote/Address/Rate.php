<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */
/**
 * @package    Mage_Sales
 *
 * @method Mage_Sales_Model_Resource_Quote_Address_Rate            _getResource()
 * @method Mage_Sales_Model_Resource_Quote_Address_Rate_Collection getCollection()
 * @method Mage_Sales_Model_Resource_Quote_Address_Rate            getResource()
 * @method Mage_Sales_Model_Resource_Quote_Address_Rate_Collection getResourceCollection()
 * @method $this                                                   setAddressId(int $value)
 * @method $this                                                   setCarrier(string $value)
 * @method $this                                                   setCarrierSortOrder(int $value)
 * @method $this                                                   setCarrierTitle(string $value)
 * @method $this                                                   setCode(string $value)
 * @method $this                                                   setErrorMessage(string $value)
 * @method $this                                                   setMethod(string $value)
 * @method $this                                                   setMethodDescription(string $value)
 * @method $this                                                   setMethodTitle(string $value)
 * @method $this                                                   setPrice(float $value)
 */
class Mage_Sales_Model_Quote_Address_Rate extends Mage_Shipping_Model_Rate_Abstract
{
    protected $_address;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('sales/quote_address_rate');
    }

    /**
     * @return $this
     */
    #[Override]
    protected function _beforeSave()
    {
        parent::_beforeSave();
        if ($this->getAddress()) {
            $this->setAddressId($this->getAddress()->getId());
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function setAddress(Mage_Sales_Model_Quote_Address $address)
    {
        $this->_address = $address;
        return $this;
    }

    /**
     * @return mixed
     */
    public function getAddress()
    {
        return $this->_address;
    }

    /**
     * Check whether the rate can be the shipping method of its address
     *
     * A carrier that does not apply to the address is stored as an error row ("Show Method if Not Applicable"),
     * with an error message, no method and no price. It is shown to the customer but is not a shipping offer.
     */
    public function isSelectable(): bool
    {
        return !$this->getErrorMessage() && (string) $this->getMethod() !== '';
    }

    /**
     * @return $this
     */
    public function importShippingRate(Mage_Shipping_Model_Rate_Result_Abstract $rate)
    {
        if ($rate instanceof Mage_Shipping_Model_Rate_Result_Error) {
            $this
                ->setCode($rate->getCarrier() . '_error')
                ->setCarrier($rate->getCarrier())
                ->setCarrierTitle($rate->getCarrierTitle())
                ->setErrorMessage($rate->getErrorMessage())
            ;
        } elseif ($rate instanceof Mage_Shipping_Model_Rate_Result_Method) {
            $this
                ->setCode($rate->getCarrier() . '_' . $rate->getMethod())
                ->setCarrier($rate->getCarrier())
                ->setCarrierTitle($rate->getCarrierTitle())
                ->setMethod($rate->getMethod())
                ->setMethodTitle($rate->getMethodTitle())
                ->setMethodDescription($rate->getMethodDescription())
                ->setPrice($rate->getPrice())
            ;
        }

        return $this;
    }
    /**
     * @return null|int
     */
    public function getAddressId()
    {
        return $this->getDataByKey('address_id');
    }
    /**
     * @return null|string
     */
    public function getCarrier()
    {
        return $this->getDataByKey('carrier');
    }
    /**
     * @return null|int
     */
    public function getCarrierSortOrder()
    {
        return $this->getDataByKey('carrier_sort_order');
    }
    /**
     * @return null|string
     */
    public function getCarrierTitle()
    {
        return $this->getDataByKey('carrier_title');
    }
    /**
     * @return null|string
     */
    public function getCode()
    {
        return $this->getDataByKey('code');
    }
    /**
     * @return null|string
     */
    public function getErrorMessage()
    {
        return $this->getDataByKey('error_message');
    }
    /**
     * @return null|string
     */
    public function getMethod()
    {
        return $this->getDataByKey('method');
    }
    /**
     * @return null|string
     */
    public function getMethodDescription()
    {
        return $this->getDataByKey('method_description');
    }
    /**
     * @return null|string
     */
    public function getMethodTitle()
    {
        return $this->getDataByKey('method_title');
    }
    /**
     * @return null|float
     */
    public function getPrice()
    {
        return $this->getDataByKey('price');
    }
}
