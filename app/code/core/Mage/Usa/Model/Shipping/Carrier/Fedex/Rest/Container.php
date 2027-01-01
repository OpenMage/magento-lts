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
     * @return int|null
     */
    public function getHeight()
    {
        return $this->getDataByKey('height');
    }
    /**
     * @return int|null
     */
    public function getLength()
    {
        return $this->getDataByKey('length');
    }
    /**
     * @return float|null
     */
    public function getTotalWeight()
    {
        return $this->getDataByKey('total_weight');
    }
    /**
     * @return int|null
     */
    public function getWidth()
    {
        return $this->getDataByKey('width');
    }
}
