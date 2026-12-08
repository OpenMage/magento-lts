<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Shipping
 */

/**
 * @package    Mage_Shipping
 *
 * @phpstan-import-type ConfigStoreId from Mage
 */
class Mage_Shipping_Model_Config extends Varien_Object
{
    /**
     * Shipping origin settings
     */
    public const XML_PATH_ORIGIN_COUNTRY_ID = 'shipping/origin/country_id';

    public const XML_PATH_ORIGIN_REGION_ID  = 'shipping/origin/region_id';

    public const XML_PATH_ORIGIN_CITY       = 'shipping/origin/city';

    public const XML_PATH_ORIGIN_POSTCODE   = 'shipping/origin/postcode';

    /**
     * Cache for carrier instances
     *
     * @var Mage_Shipping_Model_Carrier_Abstract[]
     */
    protected static $_carriers;

    /**
     * Retrieve active system carriers
     *
     * @param  ConfigStoreId                                       $store
     * @return array<string, Mage_Shipping_Model_Carrier_Abstract>
     */
    public function getActiveCarriers($store = null)
    {
        $carriers = [];
        $config = Mage::getStoreConfig('carriers', $store);
        foreach ($config as $code => $carrierConfig) {
            if (Mage::getStoreConfigFlag('carriers/' . $code . '/active', $store)) {
                $carrierModel = $this->_getCarrier($code, $carrierConfig, $store);
                if ($carrierModel instanceof Mage_Shipping_Model_Carrier_Abstract) {
                    $carriers[$code] = $carrierModel;
                }
            }
        }

        return $carriers;
    }

    /**
     * Retrieve all system carriers
     *
     * @param  ConfigStoreId                                       $store
     * @return array<string, Mage_Shipping_Model_Carrier_Abstract>
     */
    public function getAllCarriers($store = null)
    {
        $carriers = [];
        $config = Mage::getStoreConfig('carriers', $store);
        foreach ($config as $code => $carrierConfig) {
            $model = $this->_getCarrier($code, $carrierConfig, $store);
            if ($model instanceof Mage_Shipping_Model_Carrier_Abstract) {
                $carriers[$code] = $model;
            }
        }

        return $carriers;
    }

    /**
     * Retrieve carrier model instance by carrier code
     *
     * @param  string                                     $carrierCode
     * @param  ConfigStoreId                              $store
     * @return false|Mage_Shipping_Model_Carrier_Abstract
     */
    public function getCarrierInstance($carrierCode, $store = null)
    {
        $carrierConfig = Mage::getStoreConfig('carriers/' . $carrierCode, $store);
        if (is_array($carrierConfig) && $carrierConfig !== []) {
            return $this->_getCarrier($carrierCode, $carrierConfig, $store);
        }

        return false;
    }

    /**
     * Get carrier model object
     *
     * @param  string                                     $code
     * @param  array                                      $config
     * @param  ConfigStoreId                              $store
     * @return false|Mage_Shipping_Model_Carrier_Abstract
     */
    protected function _getCarrier($code, $config, $store = null)
    {
        if (!isset($config['model'])) {
            return false;
        }

        $modelName = $config['model'];
        /** @var Mage_Shipping_Model_Carrier_Abstract $carrier */
        $carrier = Mage::getModel($modelName);
        if (!$carrier instanceof Mage_Shipping_Model_Carrier_Abstract) {
            return false;
        }

        $carrier->setId($code)->setStore($store);
        self::$_carriers[$code] = $carrier;
        return self::$_carriers[$code];
    }
}
