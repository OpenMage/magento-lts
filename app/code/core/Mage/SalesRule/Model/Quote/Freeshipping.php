<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_SalesRule
 */

/**
 * Class Mage_SalesRule_Model_Quote_Freeshipping
 *
 * @package    Mage_SalesRule
 */
class Mage_SalesRule_Model_Quote_Freeshipping extends Mage_Sales_Model_Quote_Address_Total_Abstract
{
    /**
     * Discount calculation object
     *
     * @var Mage_SalesRule_Model_Validator
     */
    protected $_calculator;

    public function __construct()
    {
        $this->setCode('discount');
        $this->_calculator = Mage::getSingleton('salesrule/validator');
    }

    /**
     * Collect information about free shipping for all address items
     *
     * @return $this
     */
    #[Override]
    public function collect(Mage_Sales_Model_Quote_Address $address)
    {
        parent::collect($address);
        $quote = $address->getQuote();
        $store = Mage::app()->getStore($quote->getStoreId());

        $wasFree = $address->getFreeShipping();
        $address->setFreeShipping(0);
        $items = $this->_getAddressItems($address);
        if (!count($items)) {
            return $this;
        }

        $this->_calculator->init($store->getWebsiteId(), $quote->getCustomerGroupId(), $quote->getCouponCode());
        if ($this->_calculator->hasCartAmountRules()) {
            $address->setData(Mage_SalesRule_Model_Quote_CartAmounts::DATA_KEY, [
                'shipping_method' => (string) $address->getShippingMethod(),
            ]);
            if ($wasFree) {
                $address->setCollectShippingRates(true);
            }
            foreach ($items as $item) {
                if ($item->getFreeShipping()) {
                    $address->setCollectShippingRates(true);
                }
                $item->setFreeShipping(false);
            }
            $this->_calculator->prepareCartAmountConditions($address);
        }

        $this->applyFreeShipping($address, $items);
        return $this;
    }

    /**
     * @param Mage_Sales_Model_Quote_Item_Abstract[] $items
     */
    public function applyFreeShipping(Mage_Sales_Model_Quote_Address $address, array $items): bool
    {
        $isAllFree = true;
        $hasFreeItems = false;
        foreach ($items as $item) {
            if ($item->getNoDiscount()) {
                $isAllFree = false;
                $item->setFreeShipping(false);
            } else {
                /**
                 * Child item discount we calculate for parent
                 */
                if ($item->getParentItemId()) {
                    continue;
                }

                $this->_calculator->processFreeShipping($item);
                $isItemFree = (bool) $item->getFreeShipping();
                $hasFreeItems = $hasFreeItems || $isItemFree;
                $isAllFree = $isAllFree && $isItemFree;
                if ($item->getHasChildren() && $item->isChildrenCalculated()) {
                    foreach ($item->getChildren() as $child) {
                        $this->_calculator->processFreeShipping($child);
                        $hasFreeItems = $hasFreeItems || $child->getFreeShipping();
                        /**
                         * Parent free shipping we apply to all children
                         */
                        if ($isItemFree) {
                            $child->setFreeShipping($isItemFree);
                        }
                    }
                }
            }
        }

        if ($isAllFree && !$address->getFreeShipping()) {
            $address->setFreeShipping(true);
        }

        return $hasFreeItems || $address->getFreeShipping();
    }

    /**
     * Add information about free shipping for all address items to address object
     * By default we not present such information
     *
     * @return $this
     */
    #[Override]
    public function fetch(Mage_Sales_Model_Quote_Address $address)
    {
        return $this;
    }
}
