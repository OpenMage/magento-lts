<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_SalesRule
 */

/**
 * SalesRule Model Observer
 *
 * @package    Mage_SalesRule
 */
class Mage_SalesRule_Model_Observer
{
    /**
     * Sales Rule Validator
     *
     * @var Mage_SalesRule_Model_Validator
     */
    protected $_validator;

    /**
     * Get quote item validator/processor object
     *
     * @param  Varien_Event                   $event
     * @return Mage_SalesRule_Model_Validator
     * @deprecated
     */
    public function getValidator($event)
    {
        if (!$this->_validator) {
            $this->_validator = Mage::getModel('salesrule/validator')
                ->init($event->getWebsiteId(), $event->getCustomerGroupId(), $event->getCouponCode());
        }

        return $this->_validator;
    }

    /**
     * Process quote item (apply discount to item)
     *
     * @param  Varien_Event_Observer $observer
     * @throws Mage_Core_Exception
     * @deprecated process call moved to total model
     * @SuppressWarnings("PHPMD.CamelCaseMethodName")
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    public function sales_quote_address_discount_item($observer)
    {
        $this->getValidator($observer->getEvent())
            ->process($observer->getEvent()->getItem());
    }

    /**
     * Registered callback: called after an order is placed
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     * @throws Throwable
     * @SuppressWarnings("PHPMD.CamelCaseMethodName")
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    public function sales_order_afterPlace($observer)
    {
        /** @var Mage_Sales_Model_Order $order */
        $order = $observer->getEvent()->getOrder();

        if (!$order) {
            return $this;
        }

        $customerId = $order->getCustomerId();

        // lookup rule ids — applied rules can produce zero discount (e.g. free-shipping-only rules)
        $ruleIds = array_unique(array_filter(
            array_map(intval(...), explode(',', (string) $order->getAppliedRuleIds())),
            static fn(int $ruleId): bool => $ruleId > 0,
        ));

        foreach ($ruleIds as $ruleId) {
            $rule = Mage::getModel('salesrule/rule');
            // phpcs:ignore Ecg.Performance.Loop.ModelLSD
            $rule->load($ruleId);
            if ($rule->getId()) {
                $rule->setTimesUsed($rule->getTimesUsed() + 1);
                // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                $rule->save();

                if ($customerId) {
                    $ruleCustomer = Mage::getModel('salesrule/rule_customer');
                    $ruleCustomer->loadByCustomerRule($customerId, $ruleId);

                    if ($ruleCustomer->getId()) {
                        $ruleCustomer->setTimesUsed($ruleCustomer->getTimesUsed() + 1);
                    } else {
                        $ruleCustomer
                            ->setCustomerId($customerId)
                            ->setRuleId($ruleId)
                            ->setTimesUsed(1);
                    }

                    // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                    $ruleCustomer->save();
                }
            }
        }

        $couponCode = (string) $order->getCouponCode();
        if ($ruleIds !== [] && $couponCode !== '') {
            $coupon = Mage::getModel('salesrule/coupon');
            $coupon->load($couponCode, 'code');
            if ($coupon->getId()) {
                $coupon->setTimesUsed($coupon->getTimesUsed() + 1);
                $coupon->save();
                if ($customerId) {
                    $couponUsage = Mage::getResourceModel('salesrule/coupon_usage');
                    $couponUsage->updateCustomerCouponTimesUsed($customerId, $coupon->getId());
                }
            }
        }

        return $this;
    }

    /**
     * Registered callback: called after an order payment is canceled
     *
     * @param Varien_Event_Observer $observer
     * @SuppressWarnings("PHPMD.CamelCaseMethodName")
     * @throws Mage_Core_Exception
     * @throws Throwable
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    public function sales_order_paymentCancel($observer)
    {
        $event = $observer->getEvent();
        /** @var Mage_Sales_Model_Order $order */
        $order = $event->getPayment()->getOrder();

        if ($order->canCancel() && $code = $order->getCouponCode()) {
            // Decrement coupon times_used
            $coupon = Mage::getModel('salesrule/coupon')->loadByCode($code);
            if ($coupon->getId()) {
                $coupon->setTimesUsed($coupon->getTimesUsed() - 1);
                $coupon->save();

                // Decrement times_used on rule
                $rule = Mage::getModel('salesrule/rule');
                $rule->load($coupon->getRuleId());
                if ($rule->getId()) {
                    $rule->setTimesUsed($rule->getTimesUsed() - 1);
                    $rule->save();
                }

                if ($customerId = $order->getCustomerId()) {
                    // Decrement coupon_usage times_used
                    Mage::getResourceModel('salesrule/coupon_usage')->updateCustomerCouponTimesUsed($customerId, $coupon->getId(), true);

                    // Decrement rule times_used
                    $customerCoupon = Mage::getModel('salesrule/rule_customer')->loadByCustomerRule($customerId, $coupon->getRuleId());
                    if ($customerCoupon->getId()) {
                        $customerCoupon->setTimesUsed($customerCoupon->getTimesUsed() - 1);
                        $customerCoupon->save();
                    }
                }
            }
        }
    }

    /**
     * Refresh sales coupons report statistics for last day
     *
     * @param  Mage_Cron_Model_Schedule $schedule
     * @return $this
     * @throws Zend_Date_Exception
     */
    public function aggregateSalesReportCouponsData($schedule)
    {
        Mage::app()->getLocale()->emulate(0);
        $currentDate = Mage::app()->getLocale()->date();
        $date = $currentDate->subHour(25);
        Mage::getResourceModel('salesrule/report_rule')->aggregate($date);
        Mage::app()->getLocale()->revert();
        return $this;
    }

    /**
     * Check rules that contains affected attribute
     * If rules were found they will be set to inactive and notice will be add to admin session
     *
     * @param  string    $attributeCode
     * @return $this
     * @throws Throwable
     */
    protected function _checkSalesRulesAvailability($attributeCode)
    {
        /** @var Mage_SalesRule_Model_Resource_Rule_Collection $collection */
        $collection = Mage::getResourceModel('salesrule/rule_collection')
            ->addAttributeInConditionFilter($attributeCode);

        $disabledRulesCount = 0;
        foreach ($collection as $rule) {
            $rule->setIsActive(0);
            $this->_removeAttributeFromConditions($rule->getConditions(), $attributeCode);
            $this->_removeAttributeFromConditions($rule->getActions(), $attributeCode);
            // phpcs:ignore Ecg.Performance.Loop.ModelLSD
            $rule->save();

            $disabledRulesCount++;
        }

        if ($disabledRulesCount) {
            Mage::getSingleton('adminhtml/session')->addWarning(
                Mage::helper('salesrule')->__('%d Shopping Cart Price Rules based on "%s" attribute have been disabled.', $disabledRulesCount, $attributeCode),
            );
        }

        return $this;
    }

    /**
     * Remove catalog attribute condition by attribute code from rule conditions
     *
     * @param Mage_Rule_Model_Condition_Combine $combine
     * @param string                            $attributeCode
     */
    protected function _removeAttributeFromConditions($combine, $attributeCode)
    {
        $conditions = $combine->getConditions();
        foreach ($conditions as $conditionId => $condition) {
            if ($condition instanceof Mage_Rule_Model_Condition_Combine) {
                $this->_removeAttributeFromConditions($condition, $attributeCode);
            }

            if ($condition instanceof Mage_SalesRule_Model_Rule_Condition_Product && $condition->getAttribute() == $attributeCode) {
                unset($conditions[$conditionId]);
            }
        }

        $combine->setConditions($conditions);
    }

    /**
     * After save attribute if it is not used for promo rules already check rules for containing this attribute
     *
     * @return $this
     * @throws Throwable
     */
    public function catalogAttributeSaveAfter(Varien_Event_Observer $observer)
    {
        /** @var Mage_Catalog_Model_Entity_Attribute $attribute */
        $attribute = $observer->getEvent()->getAttribute();
        if ($attribute->dataHasChangedFor('is_used_for_promo_rules') && !$attribute->getIsUsedForPromoRules()) {
            $this->_checkSalesRulesAvailability($attribute->getAttributeCode());
        }

        return $this;
    }

    /**
     * After delete attribute check rules that contains deleted attribute
     * If rules was found they will seted to inactive and added notice to admin session
     *
     * @return $this
     * @throws Throwable
     */
    public function catalogAttributeDeleteAfter(Varien_Event_Observer $observer)
    {
        /** @var Mage_Catalog_Model_Entity_Attribute $attribute */
        $attribute = $observer->getEvent()->getAttribute();
        if ($attribute->getIsUsedForPromoRules()) {
            $this->_checkSalesRulesAvailability($attribute->getAttributeCode());
        }

        return $this;
    }

    /**
     * Append sales rule product attributes to select by quote item collection
     *
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function addProductAttributes(Varien_Event_Observer $observer)
    {
        /** @var Varien_Object $attributesTransfer */
        $attributesTransfer = $observer->getEvent()->getAttributes();

        $attributes = Mage::getResourceModel('salesrule/rule')
            ->getActiveAttributes(
                Mage::app()->getWebsite()->getId(),
                Mage::getSingleton('customer/session')->getCustomer()->getGroupId(),
            );
        $result = [];
        foreach ($attributes as $attribute) {
            $result[$attribute['attribute_code']] = true;
        }

        $attributesTransfer->addData($result);
        return $this;
    }

    /**
     * Validate the cart rules again for each collection of an address' totals, and keep only what the rules that
     * apply in this collection set on the address
     *
     * Event: sales_quote_address_collect_totals_before
     */
    public function resetAddressRuleValidation(Varien_Event_Observer $observer): static
    {
        /** @var Mage_Sales_Model_Quote_Address $address */
        $address = $observer->getEvent()->getQuoteAddress();
        Mage::getSingleton('salesrule/validator')->resetAddressValidation($address);

        return $this;
    }

    /**
     * Start a collection of the quote's totals without the cart rules of an earlier collection
     *
     * The quote's applied rules are cleared (its addresses add theirs again), and a whole-cart fixed rule of a
     * multishipping quote goes again to the first address it applies to.
     *
     * Event: sales_quote_collect_totals_before
     */
    public function resetQuoteRuleValidation(Varien_Event_Observer $observer): static
    {
        /** @var Mage_Sales_Model_Quote $quote */
        $quote = $observer->getEvent()->getQuote();
        $quote->setAppliedRuleIds('');
        Mage::getSingleton('salesrule/validator')->resetQuoteValidation();

        return $this;
    }

    /**
     * Add coupon's rule name to order data
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function addSalesRuleNameToOrder($observer)
    {
        /** @var Mage_Sales_Model_Order $order */
        $order = $observer->getOrder();
        $couponCode = $order->getCouponCode();

        if (empty($couponCode)) {
            return $this;
        }

        /**
         * @var Mage_SalesRule_Model_Coupon $couponModel
         */
        $couponModel = Mage::getModel('salesrule/coupon');
        $couponModel->loadByCode($couponCode);

        $ruleId = $couponModel->getRuleId();

        if (empty($ruleId)) {
            return $this;
        }

        /**
         * @var Mage_SalesRule_Model_Rule $ruleModel
         */
        $ruleModel = Mage::getModel('salesrule/rule');
        $ruleModel->load($ruleId);

        $order->setCouponRuleName($ruleModel->getName());

        return $this;
    }
}
