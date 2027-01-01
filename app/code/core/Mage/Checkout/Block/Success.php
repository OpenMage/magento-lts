<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Checkout
 */
/**
 * Class Mage_Checkout_Block_Success
 *
 * @package    Mage_Checkout
 */
class Mage_Checkout_Block_Success extends Mage_Core_Block_Template
{
    /**
     * @return string
     */
    public function getRealOrderId()
    {
        $order = Mage::getModel('sales/order')->load($this->getLastOrderId());
        return $order->getIncrementId();
    }
    /**
     * @return int|null
     */
    public function getLastOrderId()
    {
        return $this->getDataByKey('last_order_id');
    }
}
