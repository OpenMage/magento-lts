<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Usa
 */
/**
 * @method $this setHeight(int $value)
 * @method $this setLength(int $value)
 * @method $this setTotalWeight(float $value)
 * @method $this setWidth(int $value)
 */
class Mage_Usa_Model_Shipping_Carrier_Fedex_Rest_Container extends Varien_Object
{
    /**
     * @return null|int
     */
    public function getHeight()
    {
        return $this->getDataByKey('height');
    }
    /**
     * @return null|int
     */
    public function getLength()
    {
        return $this->getDataByKey('length');
    }
    /**
     * @return null|float
     */
    public function getTotalWeight()
    {
        return $this->getDataByKey('total_weight');
    }
    /**
     * @return null|int
     */
    public function getWidth()
    {
        return $this->getDataByKey('width');
    }
}
