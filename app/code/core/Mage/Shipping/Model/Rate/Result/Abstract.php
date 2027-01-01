<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Shipping
 */
/**
 * Class Mage_Shipping_Model_Rate_Result_Abstract
 *
 * @package    Mage_Shipping
 */
class Mage_Shipping_Model_Rate_Result_Abstract extends Varien_Object
{
    /**
     * @return string|null
     */
    public function getCarrier()
    {
        return $this->getDataByKey('carrier');
    }
    /**
     * @return string|null
     */
    public function getCarrierTitle()
    {
        return $this->getDataByKey('carrier_title');
    }
    /**
     * @return string|null
     */
    public function getMethodDescription()
    {
        return $this->getDataByKey('method_description');
    }
    /**
     * @return string|null
     */
    public function getMethodTitle()
    {
        return $this->getDataByKey('method_title');
    }
}
