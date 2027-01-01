<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Shipping
 */
/**
 * @package    Mage_Shipping
 *
 * @method $this                           setBaseCurrencyCode(string $value)
 * @method $this                           setOrderShipment(Mage_Sales_Model_Order_Shipment $orderShipment)
 * @method $this                           setPackages(int $value)
 * @method $this                           setPackageWeight(float $value)
 * @method $this                           setRecipientAddressCity(string $value)
 * @method $this                           setRecipientAddressCountryCode(string $value)
 * @method $this                           setRecipientAddressPostalCode(int $value)
 * @method $this                           setRecipientAddressRegionCode(string $value)
 * @method $this                           setRecipientAddressStateOrProvinceCode(string $value)
 * @method $this                           setRecipientAddressStreet(string $value)
 * @method $this                           setRecipientAddressStreet1(string $value)
 * @method $this                           setRecipientAddressStreet2(string $value)
 * @method $this                           setRecipientContactCompanyName(string $value)
 * @method $this                           setRecipientContactPersonFirstName(string $value)
 * @method $this                           setRecipientContactPersonLastName(string $value)
 * @method $this                           setRecipientContactPersonName(string $value)
 * @method $this                           setRecipientContactPhoneNumber(int $value)
 * @method $this                           setRecipientEmail(string $value)
 * @method $this                           setShipperAddressCity(string $value)
 * @method $this                           setShipperAddressCountryCode(string $value)
 * @method $this                           setShipperAddressPostalCode(int $value)
 * @method $this                           setShipperAddressStateOrProvinceCode(string $value)
 * @method $this                           setShipperAddressStreet(string $value)
 * @method $this                           setShipperAddressStreet1(string $value)
 * @method $this                           setShipperAddressStreet2(string $value)
 * @method $this                           setShipperContactCompanyName(string $value)
 * @method $this                           setShipperContactPersonFirstName(string $value)
 * @method $this                           setShipperContactPersonLastName(string $value)
 * @method $this                           setShipperContactPersonName(string $value)
 * @method $this                           setShipperContactPhoneNumber(int $value)
 * @method $this                           setShipperEmail(string $value)
 * @method $this                           setShippingMethod(string $value)
 * @method $this                           setStoreId(int $value)
 */
class Mage_Shipping_Model_Shipment_Request extends Varien_Object
{
    /**
     * @return Mage_Sales_Model_Order_Shipment|null
     */
    public function getOrderShipment()
    {
        return $this->getDataByKey('order_shipment');
    }
    /**
     * @return float|null
     */
    public function getPackageWeight()
    {
        return $this->getDataByKey('package_weight');
    }
    /**
     * @return string|null
     */
    public function getRecipientAddressCity()
    {
        return $this->getDataByKey('recipient_address_city');
    }
    /**
     * @return string|null
     */
    public function getRecipientAddressCountryCode()
    {
        return $this->getDataByKey('recipient_address_country_code');
    }
    /**
     * @return int|null
     */
    public function getRecipientAddressPostalCode()
    {
        return $this->getDataByKey('recipient_address_postal_code');
    }
    /**
     * @return string|null
     */
    public function getRecipientAddressStateOrProvinceCode()
    {
        return $this->getDataByKey('recipient_address_state_or_province_code');
    }
    /**
     * @return string|null
     */
    public function getRecipientAddressStreet()
    {
        return $this->getDataByKey('recipient_address_street');
    }
    /**
     * @return string|null
     */
    public function getRecipientAddressStreet1()
    {
        return $this->getDataByKey('recipient_address_street1');
    }
    /**
     * @return string|null
     */
    public function getRecipientAddressStreet2()
    {
        return $this->getDataByKey('recipient_address_street2');
    }
    /**
     * @return string|null
     */
    public function getRecipientContactCompanyName()
    {
        return $this->getDataByKey('recipient_contact_company_name');
    }
    /**
     * @return string|null
     */
    public function getRecipientContactPersonFirstName()
    {
        return $this->getDataByKey('recipient_contact_person_first_name');
    }
    /**
     * @return string|null
     */
    public function getRecipientContactPersonLastName()
    {
        return $this->getDataByKey('recipient_contact_person_last_name');
    }
    /**
     * @return string|null
     */
    public function getRecipientContactPersonName()
    {
        return $this->getDataByKey('recipient_contact_person_name');
    }
    /**
     * @return int|null
     */
    public function getRecipientContactPhoneNumber()
    {
        return $this->getDataByKey('recipient_contact_phone_number');
    }
    /**
     * @return string|null
     */
    public function getShipperAddressCity()
    {
        return $this->getDataByKey('shipper_address_city');
    }
    /**
     * @return string|null
     */
    public function getShipperAddressCountryCode()
    {
        return $this->getDataByKey('shipper_address_country_code');
    }
    /**
     * @return int|null
     */
    public function getShipperAddressPostalCode()
    {
        return $this->getDataByKey('shipper_address_postal_code');
    }
    /**
     * @return string|null
     */
    public function getShipperAddressStateOrProvinceCode()
    {
        return $this->getDataByKey('shipper_address_state_or_province_code');
    }
    /**
     * @return string|null
     */
    public function getShipperAddressStreet()
    {
        return $this->getDataByKey('shipper_address_street');
    }
    /**
     * @return string|null
     */
    public function getShipperAddressStreet1()
    {
        return $this->getDataByKey('shipper_address_street1');
    }
    /**
     * @return string|null
     */
    public function getShipperAddressStreet2()
    {
        return $this->getDataByKey('shipper_address_street2');
    }
    /**
     * @return string|null
     */
    public function getShipperContactCompanyName()
    {
        return $this->getDataByKey('shipper_contact_company_name');
    }
    /**
     * @return string|null
     */
    public function getShipperContactPersonFirstName()
    {
        return $this->getDataByKey('shipper_contact_person_first_name');
    }
    /**
     * @return string|null
     */
    public function getShipperContactPersonLastName()
    {
        return $this->getDataByKey('shipper_contact_person_last_name');
    }
    /**
     * @return string|null
     */
    public function getShipperContactPersonName()
    {
        return $this->getDataByKey('shipper_contact_person_name');
    }
    /**
     * @return int|null
     */
    public function getShipperContactPhoneNumber()
    {
        return $this->getDataByKey('shipper_contact_phone_number');
    }
    /**
     * @return string|null
     */
    public function getShippingMethod()
    {
        return $this->getDataByKey('shipping_method');
    }
}
