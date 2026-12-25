<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

/**
 * Sales Order Email items default renderer
 *
 * @package    Mage_Sales
 */
class Mage_Sales_Block_Order_Email_Items_Default extends Mage_Sales_Block_Order_Email_Items_AbstractDefault
{
    /**
     * Retrieve current order model instance
     *
     * @return Mage_Sales_Model_Order
     */
    public function getOrder()
    {
        return $this->getItem()->getOrder();
    }

    /**
     * @inerhitDoc
     */
    public function getItemOptionsData(): array
    {
        return $this->getItem()->getOrderItem()->getProductOptions();
    }

    /**
     * @param  Mage_Core_Model_Abstract|Mage_Sales_Model_Order_Creditmemo_Item|Mage_Sales_Model_Order_Invoice_Item $item
     * @return string
     */
    public function getSku($item)
    {
        $sku = $item->getOrderItem()->getProductOptionByCode('simple_sku');
        if (is_string($sku) && $sku !== '') {
            return $sku;
        }

        return $item->getSku();
    }

    /**
     * Return product additional information block
     *
     * @return Mage_Core_Block_Abstract|Mage_Core_Block_Text_List
     */
    public function getProductAdditionalInformationBlock()
    {
        return $this->getLayout()->getBlock('additional.product.info');
    }
}
