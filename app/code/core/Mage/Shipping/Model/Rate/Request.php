<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Shipping
 */
/**
 * Fields:
 * - orig:
 *   - country_id: UK
 *   - region_id: 1
 *   - postcode: 90034
 * - dest:
 *   - country_id: UK
 *   - region_id: 2
 *   - postcode: 01005
 * - package:
 *   - value: $100
 *   - weight: 1.5 lb
 *   - height: 10"
 *   - width: 10"
 *   - depth: 10"
 * - order:
 *   - total_qty: 10
 *   - subtotal: $100
 * - option
 *   - insurance: true
 *   - handling: $1
 * - table (shiptable)
 *   - condition_name: package_weight
 * - limit
 *   - carrier: ups
 *   - method: 3dp
 * - ups
 *   - pickup: CC
 *   - container: CP
 *   - address: RES
 *
 * @package    Mage_Shipping
 *
 * @method $this setAllItems(array $items)
 * @method $this setBaseCurrency(Mage_Directory_Model_Currency $value)
 * @method $this setBaseSubtotalInclTax(float $value)
 * @method $this setCity(string $value)
 * @method $this setConditionName(array|string $value)
 * @method $this setCountryId(string $value)
 * @method $this setDestCity(string $value)
 * @method $this setDestCountryId(string $value)
 * @method $this setDestPostcode(string $value)
 * @method $this setDestRegionCode(string $value)
 * @method $this setDestRegionId(int $value)
 * @method $this setDestStreet(string $value)
 * @method $this setFreeMethodWeight(float $value)
 * @method $this setFreeShipping(bool $flag)
 * @method $this setLimitCarrier(string $value)
 * @method $this setLimitMethod(string $value)
 * @method $this setOptionHandling(float $flag)
 * @method $this setOptionInsurance(bool $value)
 * @method $this setOrderSubtotal(float $value)
 * @method $this setOrderTotalQty(float $value)
 * @method $this setOrigCity(string $value)
 * @method $this setOrigCountryId(string $value)
 * @method $this setOrigPostcode(string $value)
 * @method $this setOrigRegionId(int $value)
 * @method $this setPackageCurrency(Mage_Directory_Model_Currency $value)
 * @method $this setPackageDepth(int $value)
 * @method $this setPackageHeight(int $value)
 * @method $this setPackagePhysicalValue(float $value)
 * @method $this setPackageQty(float $value)
 * @method $this setPackageValue(float $value)
 * @method $this setPackageValueWithDiscount(float $value)
 * @method $this setPackageWeight(float $value)
 *
 * @method $this setPackageWidth(int $value)
 * @method $this setPostcode(string $value)
 * @method $this setRegionId(string $value)
 * @method $this setStoreId(int $value)
 * @method $this setWebsiteId(int $value)
 */
class Mage_Shipping_Model_Rate_Request extends Varien_Object
{
    /**
     * @return null|Mage_Sales_Model_Quote_Item[]
     */
    public function getAllItems()
    {
        return $this->getDataByKey('all_items');
    }
    /**
     * @return null|Mage_Directory_Model_Currency
     */
    public function getBaseCurrency()
    {
        return $this->getDataByKey('base_currency');
    }
    /**
     * @return null|float
     */
    public function getBaseSubtotalInclTax()
    {
        return $this->getDataByKey('base_subtotal_incl_tax');
    }
    /**
     * @return null|(array | string)
     */
    public function getConditionName()
    {
        return $this->getDataByKey('condition_name');
    }
    /**
     * @return null|string
     */
    public function getDestCity()
    {
        return $this->getDataByKey('dest_city');
    }
    /**
     * @return null|string
     */
    public function getDestCountryId()
    {
        return $this->getDataByKey('dest_country_id');
    }
    /**
     * @return null|string
     */
    public function getDestPostcode()
    {
        return $this->getDataByKey('dest_postcode');
    }
    /**
     * @return null|string
     */
    public function getDestRegionCode()
    {
        return $this->getDataByKey('dest_region_code');
    }
    /**
     * @return null|int
     */
    public function getDestRegionId()
    {
        return $this->getDataByKey('dest_region_id');
    }
    /**
     * @return null|(null | string)
     */
    public function getDestStreet()
    {
        return $this->getDataByKey('dest_street');
    }
    /**
     * @return null|float
     */
    public function getFreeMethodWeight()
    {
        return $this->getDataByKey('free_method_weight');
    }
    /**
     * @return null|bool
     */
    public function getFreeShipping()
    {
        return $this->getDataByKey('free_shipping');
    }
    /**
     * @return null|string
     */
    public function getLimitCarrier()
    {
        return $this->getDataByKey('limit_carrier');
    }
    /**
     * @return null|string
     */
    public function getLimitMethod()
    {
        return $this->getDataByKey('limit_method');
    }
    /**
     * @return null|float
     */
    public function getOptionHandling()
    {
        return $this->getDataByKey('option_handling');
    }
    /**
     * @return null|bool
     */
    public function getOptionInsurance()
    {
        return $this->getDataByKey('option_insurance');
    }
    /**
     * @return null|float
     */
    public function getOrderSubtotal()
    {
        return $this->getDataByKey('order_subtotal');
    }
    /**
     * @return null|float
     */
    public function getOrderTotalQty()
    {
        return $this->getDataByKey('order_total_qty');
    }
    /**
     * @return null|string
     */
    public function getOrigCity()
    {
        return $this->getDataByKey('orig_city');
    }
    /**
     * @return null|string
     */
    public function getOrigCountryId()
    {
        return $this->getDataByKey('orig_country_id');
    }
    /**
     * @return null|string
     */
    public function getOrigPostcode()
    {
        return $this->getDataByKey('orig_postcode');
    }
    /**
     * @return null|int
     */
    public function getOrigRegionId()
    {
        return $this->getDataByKey('orig_region_id');
    }
    /**
     * @return null|Mage_Directory_Model_Currency
     */
    public function getPackageCurrency()
    {
        return $this->getDataByKey('package_currency');
    }
    /**
     * @return null|int
     */
    public function getPackageDepth()
    {
        return $this->getDataByKey('package_depth');
    }
    /**
     * @return null|int
     */
    public function getPackageHeight()
    {
        return $this->getDataByKey('package_height');
    }
    /**
     * @return null|float
     */
    public function getPackagePhysicalValue()
    {
        return $this->getDataByKey('package_physical_value');
    }
    /**
     * @return null|float
     */
    public function getPackageQty()
    {
        return $this->getDataByKey('package_qty');
    }
    /**
     * @return null|float
     */
    public function getPackageValue()
    {
        return $this->getDataByKey('package_value');
    }
    /**
     * @return null|float
     */
    public function getPackageValueWithDiscount()
    {
        return $this->getDataByKey('package_value_with_discount');
    }
    /**
     * @return null|float
     */
    public function getPackageWeight()
    {
        return $this->getDataByKey('package_weight');
    }
    /**
     * @return null|int
     */
    public function getPackageWidth()
    {
        return $this->getDataByKey('package_width');
    }
    /**
     * @return null|Mage_Core_Model_Store
     */
    public function getStore()
    {
        return $this->getDataByKey('store');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|int
     */
    public function getWebsiteId()
    {
        return $this->getDataByKey('website_id');
    }
}
