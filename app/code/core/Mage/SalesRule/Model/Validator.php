<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_SalesRule
 */

/**
 * SalesRule Validator Model
 *
 * Allows dispatching before and after events for each controller action
 *
 * @package    Mage_SalesRule
 *
 * @method string getCouponCode()
 * @method int    getCustomerGroupId()
 * @method int    getWebsiteId()
 * @method $this  setCouponCode(string $value)
 * @method $this  setCustomerGroupId(int $value)
 * @method $this  setWebsiteId(int $value)
 */
class Mage_SalesRule_Model_Validator extends Mage_Core_Model_Abstract
{
    /**
     * Rule source collection
     *
     * @var Mage_SalesRule_Model_Resource_Rule_Collection
     */
    protected $_rules;

    private ?string $cartAmountRulesKey = null;

    /** @var array<int, Mage_SalesRule_Model_Rule> Rules that need the tax and shipping amounts */
    private array $cartAmountRules = [];

    /** @var array<int, list<Mage_SalesRule_Model_Rule>> Rules that can still grant or stop free shipping per item */
    private array $pendingFreeShippingRules = [];

    /**
     * Rounding deltas
     *
     * @var array
     */
    protected $_roundingDeltas = [];

    /**
     * Base rounding deltas
     *
     * @var array
     */
    protected $_baseRoundingDeltas = [];

    /**
     * Quote address
     *
     * @var null|Mage_Sales_Model_Quote_Address
     */
    protected $_address = null;

    /**
     * Defines if method Mage_SalesRule_Model_Validator::process() was already called
     * Used for clearing applied rule ids in Quote and in Address
     *
     * @deprecated since 1.4.2.0
     * @var bool
     */
    protected $_isFirstTimeProcessRun = false;

    /**
     * Defines if method Mage_SalesRule_Model_Validator::reset() wasn't called in this request
     *
     * The first reset() of the request clears the applied rule ids of the quote and of the address. Each later
     * collection of the totals is cleared by the observers of its start instead (see resetAddressValidation() and
     * resetQuoteValidation()).
     *
     * @var bool
     */
    protected $_isFirstTimeResetRun = true;

    /**
     * Information about item totals for rules.
     * @var array
     */
    protected $_rulesItemTotals = [];

    /**
     * Store information about addresses which cart fixed rule applied for
     *
     * @var array
     */
    protected $_cartFixedRuleUsedForAddress = [];

    /**
     * Defines if rule with stop further rules is already applied
     *
     * @var bool
     */
    protected $_stopFurtherRules = false;

    /**
     * Init validator
     * Init process load collection of rules for specific website,
     * customer group and coupon code
     *
     * @param  int                  $websiteId
     * @param  int                  $customerGroupId
     * @param  string               $couponCode
     * @return $this
     * @throws Zend_Cache_Exception
     */
    public function init($websiteId, $customerGroupId, $couponCode)
    {
        $this->setWebsiteId($websiteId)
            ->setCustomerGroupId($customerGroupId)
            ->setCouponCode($couponCode);

        $key = $websiteId . '_' . $customerGroupId . '_' . $couponCode;
        $this->_rules[$key] ??= Mage::getResourceModel('salesrule/rule_collection')
            ->setValidationFilter($websiteId, $customerGroupId, $couponCode)
            ->load();

        if ($key !== $this->cartAmountRulesKey) {
            $this->cartAmountRules = [];
            foreach ($this->_rules[$key] as $rule) {
                $conditions = $rule->getConditions();
                if ($conditions instanceof Mage_SalesRule_Model_Rule_Condition_Combine && $conditions->hasCartAmountCondition()) {
                    $this->cartAmountRules[spl_object_id($rule)] = $rule;
                }
            }
            $this->cartAmountRulesKey = $key;
        }

        return $this;
    }

    /**
     * Forget whether the loaded rules are valid for an address, and what the rules set on the address
     *
     * The result of _canProcessRule() is cached on the rules, which the validator keeps for the whole
     * request. A totals collection must validate the rules against the quote as it is now (payment
     * method, items, addresses), not as it was in an earlier collection of the same request, so the
     * cache is cleared when a collection of the address starts and only shared by the collectors of
     * that one collection (the nominal and regular discount and the free shipping collectors).
     *
     * The applied rule ids, the coupon code and the discount labels of the address are cleared with it, so that
     * they name only the rules that apply in this collection: the collectors only add to them.
     */
    public function resetAddressValidation(Mage_Sales_Model_Quote_Address $address): static
    {
        $this->pendingFreeShippingRules = [];
        $address->unsetData(Mage_SalesRule_Model_Quote_CartAmounts::DATA_KEY)
            ->unsetData(Mage_SalesRule_Model_Rule_Condition_Combine::EARLY_CONDITION_RESULTS);
        foreach ((array) $this->_rules as $rules) {
            foreach ($rules as $rule) {
                /** @var Mage_SalesRule_Model_Rule $rule */
                $rule->unsIsValidForAddress($address);
            }
        }

        $address->setAppliedRuleIds('');
        $address->unsCouponCode();
        $address->setDiscountDescriptionArray([]);

        return $this;
    }

    /**
     * Forget which address of the quote a whole-cart fixed rule went to, when a collection of the quote starts
     *
     * Each collection gives the rule to the first address it applies to in that collection. An address chosen in
     * an earlier collection may no longer qualify, and would keep the rule from the address that does.
     *
     * @see self::_canApplyCartFixedRuleToAddress()
     */
    public function resetQuoteValidation(): static
    {
        $this->_cartFixedRuleUsedForAddress = [];

        return $this;
    }

    /**
     * Get rules collection for current object state
     *
     * @return Mage_SalesRule_Model_Resource_Rule_Collection
     */
    protected function _getRules()
    {
        $key = $this->getWebsiteId() . '_' . $this->getCustomerGroupId() . '_' . $this->getCouponCode();
        return $this->_rules[$key] ?? null;
    }

    /**
     * Get address object which can be used for discount calculation
     *
     * @return Mage_Sales_Model_Quote_Address
     * @throws Mage_Core_Exception
     */
    protected function _getAddress(Mage_Sales_Model_Quote_Item_Abstract $item)
    {
        if ($item instanceof Mage_Sales_Model_Quote_Address_Item) {
            $address = $item->getAddress();
        } elseif ($this->_address) {
            $address = $this->_address;
        } elseif ($item->getQuote()->getItemVirtualQty() > 0) {
            $address = $item->getQuote()->getBillingAddress();
        } else {
            $address = $item->getQuote()->getShippingAddress();
        }

        return $address;
    }

    /**
     * Check if rule can be applied for specific address/quote/customer
     *
     * @param  Mage_SalesRule_Model_Rule      $rule
     * @param  Mage_Sales_Model_Quote_Address $address
     * @return bool
     * @throws Mage_Core_Exception
     */
    protected function _canProcessRule($rule, $address)
    {
        // Nominal items are collected separately, before the regular address amounts exist.
        $usesCartAmounts = isset($this->cartAmountRules[spl_object_id($rule)]);
        if ($usesCartAmounts && !isset($address->getData(Mage_SalesRule_Model_Quote_CartAmounts::DATA_KEY)['base_shipping_amount'])) {
            return false;
        }

        // The captured amounts belong to this collection only, even for an unsaved address.
        if ($rule->hasIsValidForAddress($address) && ($usesCartAmounts || !$address->isObjectNew())) {
            return $rule->getIsValidForAddress($address);
        }

        /**
         * check per coupon usage limit
         */
        if ($rule->getCouponType() != Mage_SalesRule_Model_Rule::COUPON_TYPE_NO_COUPON) {
            $couponCode = $address->getQuote()->getCouponCode();
            if (strlen($couponCode)) {
                $coupon = Mage::getModel('salesrule/coupon');
                $coupon->load($couponCode, 'code');
                if ($coupon->getId()) {
                    // check entire usage limit
                    if ($coupon->getUsageLimit() && $coupon->getTimesUsed() >= $coupon->getUsageLimit()) {
                        $rule->setIsValidForAddress($address, false);
                        return false;
                    }

                    // check coupon expiration
                    if ($coupon->hasExpirationDate() && ($coupon->getExpirationDate() < Mage::getModel('core/date')->date())) {
                        $rule->setIsValidForAddress($address, false);
                        return false;
                    }

                    // check per customer usage limit
                    $customerId = $address->getQuote()->getCustomerId();
                    if ($customerId && $coupon->getUsagePerCustomer()) {
                        $couponUsage = new Varien_Object();
                        Mage::getResourceModel('salesrule/coupon_usage')->loadByCustomerCoupon(
                            $couponUsage,
                            $customerId,
                            $coupon->getId(),
                        );
                        if ($couponUsage->getCouponId()
                            && $couponUsage->getTimesUsed() >= $coupon->getUsagePerCustomer()
                        ) {
                            $rule->setIsValidForAddress($address, false);
                            return false;
                        }
                    }
                }
            }
        }

        /**
         * check per rule usage limit
         */
        $ruleId = $rule->getId();
        if ($ruleId && $rule->getUsesPerCustomer()) {
            $customerId     = $address->getQuote()->getCustomerId();
            $ruleCustomer   = Mage::getModel('salesrule/rule_customer');
            $ruleCustomer->loadByCustomerRule($customerId, $ruleId);
            if ($ruleCustomer->getId() && $ruleCustomer->getTimesUsed() >= $rule->getUsesPerCustomer()) {
                $rule->setIsValidForAddress($address, false);
                return false;
            }
        }

        $rule->afterLoad();
        /**
         * quote does not meet rule's conditions
         */
        if (!$rule->validate($address)) {
            $rule->setIsValidForAddress($address, false);
            return false;
        }

        /**
         * passed all validations, remember to be valid
         */
        $rule->setIsValidForAddress($address, true);
        return true;
    }

    public function hasCartAmountRules(): bool
    {
        return $this->cartAmountRules !== [];
    }

    public function prepareCartAmountConditions(Mage_Sales_Model_Quote_Address $address): void
    {
        $results = [];
        foreach ($this->cartAmountRules as $rule) {
            if (!$address->isObjectNew() || $rule->getSimpleFreeShipping() || $rule->getStopRulesProcessing()) {
                $conditions = $rule->getConditions();
                if ($conditions instanceof Mage_SalesRule_Model_Rule_Condition_Combine) {
                    $conditions->collectEarlyConditionResults($address, $results);
                }
            }
        }
        if ($results !== []) {
            $address->setData(Mage_SalesRule_Model_Rule_Condition_Combine::EARLY_CONDITION_RESULTS, $results);
        }
    }

    /**
     * Keep the legacy checks at their original stage. Record only the matches that can
     * grant or stop free shipping while the regular rates are still being calculated.
     */
    private function prepareFreeShippingRules(
        Mage_Sales_Model_Quote_Address $address,
        Mage_Sales_Model_Quote_Item_Abstract $item,
    ): void {
        $itemRules = [];
        $offersFreeShipping = false;
        foreach ($this->_getRules() as $rule) {
            /** @var Mage_SalesRule_Model_Rule $rule */
            $needsAmounts = isset($this->cartAmountRules[spl_object_id($rule)]);
            if (!$needsAmounts && !$this->_canProcessRule($rule, $address)) {
                continue;
            }

            if ((!$rule->getSimpleFreeShipping() && !$rule->getStopRulesProcessing())
                || !$this->matchesFreeShippingActions($rule, $item)
            ) {
                continue;
            }

            $itemRules[] = $rule;
            $offersFreeShipping = $offersFreeShipping || $rule->getSimpleFreeShipping();
            if (!$needsAmounts && $rule->getStopRulesProcessing()) {
                break;
            }
        }

        if ($offersFreeShipping) {
            $this->pendingFreeShippingRules[spl_object_id($item)] = $itemRules;
        }
    }

    public function hasPendingFreeShipping(): bool
    {
        return $this->pendingFreeShippingRules !== [];
    }

    private function matchesFreeShippingActions(
        Mage_SalesRule_Model_Rule $rule,
        Mage_Sales_Model_Quote_Item_Abstract $item,
    ): bool {
        return $rule->getActions()->validate($item);
    }

    /**
     * Recheck amount rules if the carrier removed the selected method. For an unsaved
     * address the discount collector uses its current prices, as it does for existing rules.
     */
    public function finishFreeShipping(Mage_Sales_Model_Quote_Address $address, bool $methodChanged): void
    {
        $this->pendingFreeShippingRules = [];
        $earlyResultsKey = Mage_SalesRule_Model_Rule_Condition_Combine::EARLY_CONDITION_RESULTS;
        $useCurrentPrices = $address->isObjectNew() && $address->hasData($earlyResultsKey);
        if ($useCurrentPrices) {
            $address->unsetData($earlyResultsKey);
        }

        if ($methodChanged || $useCurrentPrices) {
            foreach ($this->cartAmountRules as $rule) {
                $rule->unsIsValidForAddress($address);
            }
        }
    }

    /**
     * Quote item free shipping ability check
     * This process not affect information about applied rules, coupon code etc.
     * This information will be added during discount amounts processing
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function processFreeShipping(Mage_Sales_Model_Quote_Item_Abstract $item)
    {
        $address = $this->_getAddress($item);
        $item->setFreeShipping(false);
        $amounts = $address->getData(Mage_SalesRule_Model_Quote_CartAmounts::DATA_KEY);
        if ($amounts !== null && !isset($amounts['base_shipping_amount'])) {
            $this->prepareFreeShippingRules($address, $item);
            return $this;
        }

        $usePreparedRules = $amounts !== null && $this->hasPendingFreeShipping();
        $rules = $usePreparedRules ? ($this->pendingFreeShippingRules[spl_object_id($item)] ?? []) : $this->_getRules();

        foreach ($rules as $rule) {
            /** @var Mage_SalesRule_Model_Rule $rule */
            if ($usePreparedRules) {
                if (isset($this->cartAmountRules[spl_object_id($rule)]) && !$this->_canProcessRule($rule, $address)) {
                    continue;
                }
            } elseif (!$this->_canProcessRule($rule, $address) || !$this->matchesFreeShippingActions($rule, $item)) {
                continue;
            }

            switch ($rule->getSimpleFreeShipping()) {
                case Mage_SalesRule_Model_Rule::FREE_SHIPPING_ITEM:
                    $item->setFreeShipping($rule->getDiscountQty() ? $rule->getDiscountQty() : true);
                    break;

                case Mage_SalesRule_Model_Rule::FREE_SHIPPING_ADDRESS:
                    $address->setFreeShipping(true);
                    break;
            }

            if ($rule->getStopRulesProcessing()) {
                break;
            }
        }

        return $this;
    }

    /**
     * Set the address the discount collector processes, and reset quote and address applied rules
     *
     * The applied rules are cleared here only on the first call of the request, whoever calls it. A collection
     * of the address totals clears the address rules when it starts (resetAddressValidation()), before the nominal
     * and the regular discount collectors both call this method and add their rules, and a collection of the quote
     * clears the quote rules when it starts (Mage_SalesRule_Model_Observer::resetQuoteRuleValidation()).
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function reset(Mage_Sales_Model_Quote_Address $address)
    {
        if ($this->_isFirstTimeResetRun) {
            $address->setAppliedRuleIds('');
            $address->getQuote()->setAppliedRuleIds('');
            $this->_isFirstTimeResetRun = false;
        }

        $this->_address = $address;

        return $this;
    }

    /**
     * Quote item discount calculation process
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function process(Mage_Sales_Model_Quote_Item_Abstract $item)
    {
        $item->setDiscountAmount(0);
        $item->setBaseDiscountAmount(0);
        $item->setDiscountPercent(0);
        // set again below only by a rule that applies in this collection
        $item->setOriginalDiscountAmount(0);
        $item->setBaseOriginalDiscountAmount(0);

        $quote      = $item->getQuote();
        $address    = $this->_getAddress($item);

        $itemPrice              = $this->_getItemPrice($item);
        $baseItemPrice          = $this->_getItemBasePrice($item);
        $itemOriginalPrice      = $this->_getItemOriginalPrice($item);
        $baseItemOriginalPrice  = $this->_getItemBaseOriginalPrice($item);

        if ($itemPrice < 0) {
            return $this;
        }

        $appliedRuleIds = [];
        $this->_stopFurtherRules = false;
        foreach ($this->_getRules() as $rule) {
            /** @var Mage_SalesRule_Model_Rule $rule */
            if (!$this->_canProcessRule($rule, $address)) {
                continue;
            }

            if (!$rule->getActions()->validate($item)) {
                continue;
            }

            $qty = $this->_getItemQty($item, $rule);
            $rulePercent = min(100, $rule->getDiscountAmount());

            $discountAmount = 0;
            $baseDiscountAmount = 0;
            //discount for original price
            $originalDiscountAmount = 0;
            $baseOriginalDiscountAmount = 0;
            // false when a whole-cart fixed rule of a multishipping quote went to another address
            $appliesToAddress = true;

            switch ($rule->getSimpleAction()) {
                case Mage_SalesRule_Model_Rule::TO_PERCENT_ACTION:
                    $rulePercent = max(0, 100 - $rule->getDiscountAmount());
                    //no break;
                case Mage_SalesRule_Model_Rule::BY_PERCENT_ACTION:
                    $step = $rule->getDiscountStep();
                    if ($step) {
                        $qty = floor($qty / $step) * $step;
                    }

                    $_rulePct = $rulePercent / 100;
                    $discountAmount    = ($qty * $itemPrice - $item->getDiscountAmount()) * $_rulePct;
                    $baseDiscountAmount = ($qty * $baseItemPrice - $item->getBaseDiscountAmount()) * $_rulePct;
                    //get discount for original price
                    $originalDiscountAmount    = ($qty * $itemOriginalPrice - $item->getDiscountAmount()) * $_rulePct;
                    $baseOriginalDiscountAmount
                        = ($qty * $baseItemOriginalPrice - $item->getDiscountAmount()) * $_rulePct;

                    if (!$rule->getDiscountQty() || $rule->getDiscountQty() > $qty) {
                        $discountPercent = min(100, $item->getDiscountPercent() + $rulePercent);
                        $item->setDiscountPercent($discountPercent);
                    }

                    break;
                case Mage_SalesRule_Model_Rule::TO_FIXED_ACTION:
                    $quoteAmount = $quote->getStore()->convertPrice($rule->getDiscountAmount());
                    $discountAmount    = $qty * ($itemPrice - $quoteAmount);
                    $baseDiscountAmount = $qty * ($baseItemPrice - $rule->getDiscountAmount());
                    //get discount for original price
                    $originalDiscountAmount    = $qty * ($itemOriginalPrice - $quoteAmount);
                    $baseOriginalDiscountAmount = $qty * ($baseItemOriginalPrice - $rule->getDiscountAmount());
                    break;

                case Mage_SalesRule_Model_Rule::BY_FIXED_ACTION:
                    $step = $rule->getDiscountStep();
                    if ($step) {
                        $qty = floor($qty / $step) * $step;
                    }

                    $quoteAmount        = $quote->getStore()->convertPrice($rule->getDiscountAmount());
                    $discountAmount     = $qty * $quoteAmount;
                    $baseDiscountAmount = $qty * $rule->getDiscountAmount();
                    break;

                case Mage_SalesRule_Model_Rule::CART_FIXED_ACTION:
                    if (empty($this->_rulesItemTotals[$rule->getId()])) {
                        Mage::throwException(Mage::helper('salesrule')->__('Item totals are not set for rule.'));
                    }

                    if (!$this->_canApplyCartFixedRuleToAddress($rule, $address)) {
                        $appliesToAddress = false;
                        break;
                    }

                    $cartRules = $address->getCartFixedRules();
                    $cartRules[$rule->getId()] ??= $rule->getDiscountAmount();

                    if ($cartRules[$rule->getId()] > 0) {
                        if ($this->_rulesItemTotals[$rule->getId()]['items_count'] <= 1) {
                            $quoteAmount = $quote->getStore()->convertPrice($cartRules[$rule->getId()]);
                            $baseDiscountAmount = min($baseItemPrice * $qty, $cartRules[$rule->getId()]);
                        } else {
                            $discountRate = $baseItemPrice * $qty
                                / $this->_rulesItemTotals[$rule->getId()]['base_items_price'];
                            $maximumItemDiscount = $rule->getDiscountAmount() * $discountRate;
                            $quoteAmount = $quote->getStore()->convertPrice($maximumItemDiscount);

                            $baseDiscountAmount = min($baseItemPrice * $qty, $maximumItemDiscount);
                            $this->_rulesItemTotals[$rule->getId()]['items_count']--;
                        }

                        $discountAmount = min($itemPrice * $qty, $quoteAmount);
                        $discountAmount = $quote->getStore()->roundPrice($discountAmount);
                        $baseDiscountAmount = $quote->getStore()->roundPrice($baseDiscountAmount);

                        //get discount for original price
                        $originalDiscountAmount = min($itemOriginalPrice * $qty, $quoteAmount);
                        $baseOriginalDiscountAmount = $quote->getStore()->roundPrice($baseItemOriginalPrice);

                        $cartRules[$rule->getId()] -= $baseDiscountAmount;
                    }

                    $address->setCartFixedRules($cartRules);

                    break;

                case Mage_SalesRule_Model_Rule::BUY_X_GET_Y_ACTION:
                    $discountStep = $rule->getDiscountStep();
                    $amount = $rule->getDiscountAmount();
                    if (!$discountStep || $amount > $discountStep) {
                        break;
                    }

                    $buyAndDiscountQty = $discountStep + $amount;

                    $fullRuleQtyPeriod = floor($qty / $buyAndDiscountQty);
                    $freeQty  = $qty - $fullRuleQtyPeriod * $buyAndDiscountQty;

                    $discountQty = $fullRuleQtyPeriod * $amount;
                    if ($freeQty > $discountStep) {
                        $discountQty += $freeQty - $discountStep;
                    }

                    $discountAmount    = $discountQty * $itemPrice;
                    $baseDiscountAmount = $discountQty * $baseItemPrice;
                    //get discount for original price
                    $originalDiscountAmount    = $discountQty * $itemOriginalPrice;
                    $baseOriginalDiscountAmount = $discountQty * $baseItemOriginalPrice;
                    break;
            }

            if (!$appliesToAddress) {
                // The rule is neither applied nor recorded here, but it still keeps the lower-priority rules from
                // the address, as it does on a quote with a single address
                if ($rule->getStopRulesProcessing()) {
                    $this->_stopFurtherRules = true;
                    break;
                }

                continue;
            }

            $result = new Varien_Object([
                'discount_amount'      => $discountAmount,
                'base_discount_amount' => $baseDiscountAmount,
            ]);
            Mage::dispatchEvent('salesrule_validator_process', [
                'rule'    => $rule,
                'item'    => $item,
                'address' => $address,
                'quote'   => $quote,
                'qty'     => $qty,
                'result'  => $result,
            ]);

            $discountAmount = $result->getDiscountAmount();
            $baseDiscountAmount = $result->getBaseDiscountAmount();

            /**
             * Process "delta" rounding
             */
            $percentKey = (string) $item->getDiscountPercent();
            if ($percentKey) {
                $delta      = $this->_roundingDeltas[$percentKey] ?? 0;
                $baseDelta  = $this->_baseRoundingDeltas[$percentKey] ?? 0;
                $discountAmount += $delta;
                $baseDiscountAmount += $baseDelta;

                $this->_roundingDeltas[$percentKey]     = $discountAmount
                    - $quote->getStore()->roundPrice($discountAmount);
                $this->_baseRoundingDeltas[$percentKey] = $baseDiscountAmount
                    - $quote->getStore()->roundPrice($baseDiscountAmount);
                $discountAmount = $quote->getStore()->roundPrice($discountAmount);
                $baseDiscountAmount = $quote->getStore()->roundPrice($baseDiscountAmount);
            } else {
                $discountAmount     = $quote->getStore()->roundPrice($discountAmount);
                $baseDiscountAmount = $quote->getStore()->roundPrice($baseDiscountAmount);
            }

            /**
             * We can't use row total here because row total not include tax
             * Discount can be applied on price included tax
             */

            $itemDiscountAmount = $item->getDiscountAmount();
            $itemBaseDiscountAmount = $item->getBaseDiscountAmount();

            $discountAmount     = min($itemDiscountAmount + $discountAmount, $itemPrice * $qty);
            $baseDiscountAmount = min($itemBaseDiscountAmount + $baseDiscountAmount, $baseItemPrice * $qty);

            $item->setDiscountAmount($discountAmount);
            $item->setBaseDiscountAmount($baseDiscountAmount);

            $item->setOriginalDiscountAmount($originalDiscountAmount);
            $item->setBaseOriginalDiscountAmount($baseOriginalDiscountAmount);

            $ruleId = $rule->getRuleId();
            $appliedRuleIds[$ruleId] = $ruleId;

            $this->_maintainAddressCouponCode($address, $rule);
            $this->_addDiscountDescription($address, $rule);

            if ($rule->getStopRulesProcessing()) {
                $this->_stopFurtherRules = true;
                break;
            }
        }

        $item->setAppliedRuleIds(implode(',', $appliedRuleIds));
        $address->setAppliedRuleIds($this->mergeIds($address->getAppliedRuleIds(), $appliedRuleIds));
        $quote->setAppliedRuleIds($this->mergeIds($quote->getAppliedRuleIds(), $appliedRuleIds));

        return $this;
    }

    /**
     * Apply discount amount to FPT
     *
     * @param  array               $items
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function processWeeeAmount(Mage_Sales_Model_Quote_Address $address, $items)
    {
        /** @var Mage_Weee_Helper_Data $helper */
        $helper = $this->_getHelper('weee');
        $quote = $address->getQuote();
        $store = $quote->getStore();

        if (!$helper->isEnabled() || !$helper->isDiscounted()) {
            return $this;
        }

        /**
         *   for calculating weee tax discount
         */
        /** @var Mage_Tax_Model_Config $config */
        $config = $this->_getSingleton('tax/config');
        /** @var Mage_Tax_Model_Calculation $calculator */
        $calculator = $this->_getSingleton('tax/calculation');
        $request = $calculator->getRateRequest(
            $address,
            $quote->getBillingAddress(),
            $quote->getCustomerTaxClassId(),
            $store,
        );

        /** @var Mage_Weee_Helper_Data $helper */
        $helper = $this->_getHelper('weee');

        $applyTaxAfterDiscount = $config->applyTaxAfterDiscount();
        $discountTax = $config->discountTax();
        $includeInSubtotal = $helper->includeInSubtotal();

        foreach ($this->_getRules() as $rule) {
            /** @var Mage_SalesRule_Model_Rule $rule */
            if (isset($this->cartAmountRules[spl_object_id($rule)]) && !$this->_canProcessRule($rule, $address)) {
                continue;
            }
            $rulePercent = min(100, $rule->getDiscountAmount());
            switch ($rule->getSimpleAction()) {
                case Mage_SalesRule_Model_Rule::TO_PERCENT_ACTION:
                    $rulePercent = max(0, 100 - $rule->getDiscountAmount());
                    // no break
                case Mage_SalesRule_Model_Rule::BY_PERCENT_ACTION:
                    foreach ($items as $item) {
                        $weeeTaxAppliedAmounts = $helper->getApplied($item);

                        //Total weee discount for the item
                        $totalWeeeDiscount = 0;
                        $totalBaseWeeeDiscount = 0;

                        foreach ($weeeTaxAppliedAmounts as $weeeTaxAppliedAmount) {
                            /* we get the discount by row since we don't need to display the individual amounts */
                            $weeeTaxAppliedRowAmount = $weeeTaxAppliedAmount['row_amount'];
                            $baseWeeeTaxAppliedRowAmount = $weeeTaxAppliedAmount['base_row_amount'];
                            $request->setProductClassId($item->getProduct()->getTaxClassId());
                            $rate = $calculator->getRate($request);

                            /*
                             * calculate weee discount
                             */
                            if ($helper->isTaxable()) {
                                if ($applyTaxAfterDiscount) {
                                    if ($discountTax) {
                                        $weeeTax = $weeeTaxAppliedRowAmount * $rate / 100;
                                        $baseWeeeTax = $baseWeeeTaxAppliedRowAmount * $rate / 100;
                                        $weeeDiscount = ($weeeTaxAppliedRowAmount + $weeeTax) * $rulePercent / 100;
                                        $baseWeeeDiscount = ($baseWeeeTaxAppliedRowAmount + $baseWeeeTax)
                                            * $rulePercent / 100;
                                    } else {
                                        $weeeDiscount = $weeeTaxAppliedRowAmount * $rulePercent / 100;
                                        $baseWeeeDiscount = $baseWeeeTaxAppliedRowAmount * $rulePercent / 100;
                                    }
                                } elseif ($discountTax) {
                                    $weeeTax = $weeeTaxAppliedRowAmount * $rate / 100;
                                    $baseWeeeTax = $baseWeeeTaxAppliedRowAmount * $rate / 100;
                                    $weeeDiscount = ($weeeTaxAppliedRowAmount + $weeeTax) * $rulePercent / 100;
                                    $baseWeeeDiscount = ($baseWeeeTaxAppliedRowAmount + $baseWeeeTax)
                                        * $rulePercent / 100;
                                } else {
                                    $weeeDiscount = $weeeTaxAppliedRowAmount * $rulePercent / 100;
                                    $baseWeeeDiscount = $baseWeeeTaxAppliedRowAmount * $rulePercent / 100;
                                }
                            } else {
                                // weee is not taxable
                                $weeeDiscount = $weeeTaxAppliedRowAmount * $rulePercent / 100;
                                $baseWeeeDiscount = $baseWeeeTaxAppliedRowAmount * $rulePercent / 100;
                            }

                            if (!$includeInSubtotal) {
                                $helper->setWeeeTaxesAppliedProperty(
                                    $item,
                                    $weeeTaxAppliedAmount['title'],
                                    'weee_discount',
                                    $weeeDiscount,
                                );
                                $helper->setWeeeTaxesAppliedProperty(
                                    $item,
                                    $weeeTaxAppliedAmount['title'],
                                    'base_weee_discount',
                                    $baseWeeeDiscount,
                                );
                            }

                            //Record the total weee discount
                            $totalBaseWeeeDiscount += $baseWeeeDiscount;
                            $totalWeeeDiscount += $weeeDiscount;
                        }

                        if (!$totalBaseWeeeDiscount && !$totalWeeeDiscount) {
                            //skip further processing if there is no weee discount associated with the item
                            continue;
                        }

                        $discountPercentage = $item->getDiscountPercent();

                        $totalWeeeDiscount = $this->_roundWithDeltas(
                            $discountPercentage,
                            $totalWeeeDiscount,
                            $quote->getStore(),
                        );
                        $totalBaseWeeeDiscount = $this->_roundWithDeltasForBase(
                            $discountPercentage,
                            $totalBaseWeeeDiscount,
                            $quote->getStore(),
                        );

                        $item->setWeeeDiscount($totalWeeeDiscount);
                        $item->setBaseWeeeDiscount($totalBaseWeeeDiscount);

                        //Set the total discount replicated on all weee attributes.
                        //we need to do this as the mage_sales_order_item does not store the weee discount
                        //We need to store this as we want to keep the rounded amounts
                        if (!$includeInSubtotal) {
                            $helper->setWeeeTaxesAppliedProperty(
                                $item,
                                null,
                                'total_base_weee_discount',
                                $totalBaseWeeeDiscount,
                            );
                            $helper->setWeeeTaxesAppliedProperty(
                                $item,
                                null,
                                'total_weee_discount',
                                $totalWeeeDiscount,
                            );
                        }

                        if ($includeInSubtotal) {
                            $item->setDiscountAmount($item->getDiscountAmount() + $totalWeeeDiscount);
                            $item->setBaseDiscountAmount($item->getBaseDiscountAmount() + $totalBaseWeeeDiscount);
                            $address->addTotalAmount('discount', -$totalWeeeDiscount);
                            $address->addBaseTotalAmount('discount', -$totalBaseWeeeDiscount);
                        } elseif ($applyTaxAfterDiscount) {
                            $address->setExtraTaxAmount($address->getExtraTaxAmount() - $totalWeeeDiscount);
                            $address->setBaseExtraTaxAmount(
                                $address->getBaseExtraTaxAmount() - $totalBaseWeeeDiscount,
                            );
                            $address->setWeeeDiscount($address->getWeeeDiscount() + $totalWeeeDiscount);
                            $address->setBaseWeeeDiscount($address->getBaseWeeeDiscount() + $totalBaseWeeeDiscount);
                        } else {
                            //tax has already been calculated, we need to remove weeeDiscount from total tax
                            $address->setExtraTaxAmount($address->getExtraTaxAmount() - $totalWeeeDiscount);
                            $address->setBaseExtraTaxAmount(
                                $address->getBaseExtraTaxAmount() - $totalBaseWeeeDiscount,
                            );
                            $address->addTotalAmount('tax', -$totalWeeeDiscount);
                            $address->addBaseTotalAmount('tax', -$totalBaseWeeeDiscount);
                            $address->setWeeeDiscount($address->getWeeeDiscount() + $totalWeeeDiscount);
                            $address->setBaseWeeeDiscount($address->getBaseWeeeDiscount() + $totalBaseWeeeDiscount);
                        }
                    }

                    break;
            }
        }

        return $this;
    }

    /**
     * Round the amount with deltas collected
     *
     * @param  string                $key
     * @param  float                 $amount
     * @param  Mage_Core_Model_Store $store
     * @return float
     */
    protected function _roundWithDeltas($key, $amount, $store)
    {
        $delta = $this->_roundingDeltas[$key] ?? 0;
        $this->_roundingDeltas[$key] = $store->roundPrice($amount + $delta)
            - $amount;
        return $store->roundPrice($amount + $delta);
    }

    /**
     * Round the amount with deltas collected
     *
     * @param  string                $key
     * @param  float                 $amount
     * @param  Mage_Core_Model_Store $store
     * @return float
     */
    protected function _roundWithDeltasForBase($key, $amount, $store)
    {
        $delta = isset($this->_baseRoundingDeltas[$key])
            ? $this->_roundingDeltas[$key] : 0;
        $this->_baseRoundingDeltas[$key] = $store->roundPrice($amount + $delta)
            - $amount;
        return $store->roundPrice($amount + $delta);
    }

    /**
     * Apply discounts to shipping amount
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function processShippingAmount(Mage_Sales_Model_Quote_Address $address)
    {
        $shippingAmount = $address->getShippingAmountForDiscount();
        if ($shippingAmount !== null) {
            $baseShippingAmount = $address->getBaseShippingAmountForDiscount();
        } else {
            $shippingAmount     = $address->getShippingAmount();
            $baseShippingAmount = $address->getBaseShippingAmount();
        }

        $quote              = $address->getQuote();
        $appliedRuleIds = [];
        foreach ($this->_getRules() as $rule) {
            /** @var Mage_SalesRule_Model_Rule $rule */
            if (!$rule->getApplyToShipping()) {
                continue;
            }

            if (!$this->_canProcessRule($rule, $address)) {
                continue;
            }

            $discountAmount = 0;
            $baseDiscountAmount = 0;
            $rulePercent = min(100, $rule->getDiscountAmount());
            // false when a whole-cart fixed rule of a multishipping quote went to another address
            $appliesToAddress = true;
            switch ($rule->getSimpleAction()) {
                case Mage_SalesRule_Model_Rule::TO_PERCENT_ACTION:
                    $rulePercent = max(0, 100 - $rule->getDiscountAmount());
                    // no break
                case Mage_SalesRule_Model_Rule::BY_PERCENT_ACTION:
                    $discountAmount    = ($shippingAmount - $address->getShippingDiscountAmount()) * $rulePercent / 100;
                    $baseDiscountAmount = ($baseShippingAmount
                        - $address->getBaseShippingDiscountAmount()) * $rulePercent / 100;
                    $discountPercent = min(100, $address->getShippingDiscountPercent() + $rulePercent);
                    $address->setShippingDiscountPercent($discountPercent);
                    break;
                case Mage_SalesRule_Model_Rule::TO_FIXED_ACTION:
                    $quoteAmount = $quote->getStore()->convertPrice($rule->getDiscountAmount());
                    $discountAmount    = $shippingAmount - $quoteAmount;
                    $baseDiscountAmount = $baseShippingAmount - $rule->getDiscountAmount();
                    break;
                case Mage_SalesRule_Model_Rule::BY_FIXED_ACTION:
                    $quoteAmount        = $quote->getStore()->convertPrice($rule->getDiscountAmount());
                    $discountAmount     = $quoteAmount;
                    $baseDiscountAmount = $rule->getDiscountAmount();
                    break;
                case Mage_SalesRule_Model_Rule::CART_FIXED_ACTION:
                    if (!$this->_canApplyCartFixedRuleToAddress($rule, $address)) {
                        $appliesToAddress = false;
                        break;
                    }

                    $cartRules = $address->getCartFixedRules();
                    $cartRules[$rule->getId()] ??= $rule->getDiscountAmount();

                    if ($cartRules[$rule->getId()] > 0) {
                        $quoteAmount        = $quote->getStore()->convertPrice($cartRules[$rule->getId()]);
                        $discountAmount     = min(
                            $shippingAmount - $address->getShippingDiscountAmount(),
                            $quoteAmount,
                        );
                        $baseDiscountAmount = min(
                            $baseShippingAmount - $address->getBaseShippingDiscountAmount(),
                            $cartRules[$rule->getId()],
                        );
                        $cartRules[$rule->getId()] -= $baseDiscountAmount;
                    }

                    $address->setCartFixedRules($cartRules);
                    break;
            }

            if (!$appliesToAddress) {
                // The rule is neither applied nor recorded here, but it still keeps the lower-priority rules from
                // the address, as it does on a quote with a single address
                if ($rule->getStopRulesProcessing()) {
                    break;
                }

                continue;
            }

            $discountAmount     = min($address->getShippingDiscountAmount() + $discountAmount, $shippingAmount);
            $baseDiscountAmount = min(
                $address->getBaseShippingDiscountAmount() + $baseDiscountAmount,
                $baseShippingAmount,
            );
            $address->setShippingDiscountAmount($discountAmount);
            $address->setBaseShippingDiscountAmount($baseDiscountAmount);
            $ruleId = $rule->getRuleId();
            $appliedRuleIds[$ruleId] = $ruleId;

            $this->_maintainAddressCouponCode($address, $rule);
            $this->_addDiscountDescription($address, $rule);
            if ($rule->getStopRulesProcessing()) {
                break;
            }
        }

        $address->setAppliedRuleIds($this->mergeIds($address->getAppliedRuleIds(), $appliedRuleIds));
        $quote->setAppliedRuleIds($this->mergeIds($quote->getAppliedRuleIds(), $appliedRuleIds));

        return $this;
    }

    /**
     * Merge two sets of ids
     *
     * @param  array|string $value1
     * @param  array|string $value2
     * @param  bool         $asString
     * @return array|string
     */
    public function mergeIds($value1, $value2, $asString = true)
    {
        if (!is_array($value1)) {
            $value1 = empty($value1) ? [] : explode(',', $value1);
        }

        if (!is_array($value2)) {
            $value2 = empty($value2) ? [] : explode(',', $value2);
        }

        $array = array_unique(array_merge($value1, $value2));
        if ($asString) {
            return implode(',', $array);
        }

        return $array;
    }

    /**
     * Set information about usage cart fixed rule by quote address
     *
     * @param int $ruleId
     * @param int $itemId
     */
    public function setCartFixedRuleUsedForAddress($ruleId, $itemId)
    {
        $this->_cartFixedRuleUsedForAddress[$ruleId] = $itemId;
    }

    /**
     * Retrieve information about usage cart fixed rule by quote address
     *
     * @param  int      $ruleId
     * @return null|int
     */
    public function getCartFixedRuleUsedForAddress($ruleId)
    {
        return $this->_cartFixedRuleUsedForAddress[$ruleId] ?? null;
    }

    /**
     * Whether a whole-cart fixed discount may be applied to the address
     *
     * Each address of a multishipping quote keeps its own discount budget and becomes its own
     * order, so the rule goes to the first address that uses it, to its items and its shipping,
     * and the other addresses get none of it. Other quotes have a single address.
     */
    protected function _canApplyCartFixedRuleToAddress(
        Mage_SalesRule_Model_Rule $rule,
        Mage_Sales_Model_Quote_Address $address
    ): bool {
        if (!$address->getQuote()->getIsMultiShipping()) {
            return true;
        }

        $usedForAddressId = $this->getCartFixedRuleUsedForAddress($rule->getId());
        if ($usedForAddressId && $usedForAddressId != $address->getId()) {
            return false;
        }

        $this->setCartFixedRuleUsedForAddress($rule->getId(), $address->getId());
        return true;
    }

    /**
     * Calculate quote totals for each rule and save results
     *
     * @param  mixed               $items
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function initTotals($items, Mage_Sales_Model_Quote_Address $address)
    {
        $address->setCartFixedRules([]);

        if (!$items) {
            return $this;
        }

        foreach ($this->_getRules() as $rule) {
            if (Mage_SalesRule_Model_Rule::CART_FIXED_ACTION === $rule->getSimpleAction()
                && $this->_canProcessRule($rule, $address)
            ) {
                $ruleTotalItemsPrice = 0;
                $ruleTotalBaseItemsPrice = 0;
                $validItemsCount = 0;

                foreach ($items as $item) {
                    //Skipping child items to avoid double calculations
                    if ($item->getParentItemId()) {
                        continue;
                    }

                    if (!$rule->getActions()->validate($item)) {
                        continue;
                    }

                    $qty = $this->_getItemQty($item, $rule);
                    $ruleTotalItemsPrice += $this->_getItemPrice($item) * $qty;
                    $ruleTotalBaseItemsPrice += $this->_getItemBasePrice($item) * $qty;
                    $validItemsCount++;
                }

                $this->_rulesItemTotals[$rule->getId()] = [
                    'items_price' => $ruleTotalItemsPrice,
                    'base_items_price' => $ruleTotalBaseItemsPrice,
                    'items_count' => $validItemsCount,
                ];
            }
        }

        $this->_stopFurtherRules = false;
        return $this;
    }

    /**
     * Set coupon code to address if $rule contains validated coupon
     *
     * @param Mage_Sales_Model_Quote_Address $address
     * @param Mage_SalesRule_Model_Rule      $rule
     *
     * @return $this
     */
    protected function _maintainAddressCouponCode($address, $rule)
    {
        /*
        Rule is a part of rules collection, which includes only rules with 'No Coupon' type or with validated coupon.
        As a result, if rule uses coupon code(s) ('Specific' or 'Auto' Coupon Type), it always contains validated
        coupon
        */
        if ($rule->getCouponType() != Mage_SalesRule_Model_Rule::COUPON_TYPE_NO_COUPON) {
            $address->setCouponCode($this->getCouponCode());
        }

        return $this;
    }

    /**
     * Add rule discount description label to address object
     *
     * @param  Mage_Sales_Model_Quote_Address $address
     * @param  Mage_SalesRule_Model_Rule      $rule
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _addDiscountDescription($address, $rule)
    {
        $description = $address->getDiscountDescriptionArray();
        $ruleLabel = $rule->getStoreLabel($address->getQuote()->getStore());
        $label = '';
        if ($ruleLabel) {
            $label = $ruleLabel;
        } elseif (strlen($address->getCouponCode())) {
            $label = $address->getCouponCode();
        }

        if (strlen($label)) {
            $description[$rule->getId()] = $label;
        }

        $address->setDiscountDescriptionArray($description);

        return $this;
    }

    /**
     * Return item price
     *
     * @param  Mage_Sales_Model_Quote_Item_Abstract $item
     * @return float
     */
    protected function _getItemPrice($item)
    {
        return $item->getDiscountCalculationPrice() ?? $item->getCalculationPrice();
    }

    /**
     * Return item original price
     *
     * @param  Mage_Sales_Model_Quote_Item_Abstract $item
     * @return float
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    protected function _getItemOriginalPrice($item)
    {
        return Mage::helper('tax')->getPrice($item, $item->getOriginalPrice(), true);
    }

    /**
     * Return item base price
     *
     * @param  Mage_Sales_Model_Quote_Item_Abstract $item
     * @return float
     */
    protected function _getItemBasePrice($item)
    {
        $price = $item->getDiscountCalculationPrice();
        return ($price !== null) ? $item->getBaseDiscountCalculationPrice() : $item->getBaseCalculationPrice();
    }

    /**
     * Return item base original price
     *
     * @param  Mage_Sales_Model_Quote_Item_Abstract $item
     * @return float
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    protected function _getItemBaseOriginalPrice($item)
    {
        return Mage::helper('tax')->getPrice($item, $item->getBaseOriginalPrice(), true);
    }

    /**
     * Return discount item qty
     *
     * @param  Mage_Sales_Model_Quote_Item_Abstract $item
     * @param  Mage_SalesRule_Model_Rule            $rule
     * @return int
     */
    protected function _getItemQty($item, $rule)
    {
        $qty = $item->getTotalQty();
        return $rule->getDiscountQty() ? min($qty, $rule->getDiscountQty()) : $qty;
    }

    /**
     * Convert address discount description array to string
     *
     * @param  Mage_Sales_Model_Quote_Address $address
     * @param  string                         $separator
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function prepareDescription($address, $separator = ', ')
    {
        $descriptionArray = $address->getDiscountDescriptionArray();
        /** @see Mage_SalesRule_Model_Validator::_getAddress */
        if (!$descriptionArray && $address->getQuote()->getItemVirtualQty() > 0) {
            $descriptionArray = $address->getQuote()->getBillingAddress()->getDiscountDescriptionArray();
        }

        $description = $descriptionArray && is_array($descriptionArray)
            ? implode($separator, array_unique($descriptionArray))
            : '';

        $address->setDiscountDescription($description);
        return $this;
    }

    /**
     * wrap Mage::getSingleton
     *
     * @param  string                   $name
     * @return Mage_Core_Model_Abstract
     */
    protected function _getSingleton($name)
    {
        return Mage::getSingleton($name);
    }

    /**
     * wrap Mage::helper
     *
     * @param  string                    $name
     * @return Mage_Core_Helper_Abstract
     */
    protected function _getHelper($name)
    {
        return Mage::helper($name);
    }

    /**
     * Return items list sorted by possibility to apply prioritized rules
     *
     * @param  array $items
     * @return array $items
     */
    public function sortItemsByPriority($items)
    {
        $itemsSorted = [];
        foreach ($this->_getRules() as $rule) {
            foreach ($items as $itemKey => $itemValue) {
                if ($rule->getActions()->validate($itemValue)) {
                    unset($items[$itemKey]);
                    $itemsSorted[] = $itemValue;
                }
            }
        }

        if ($itemsSorted !== []) {
            return array_merge($itemsSorted, $items);
        }

        return $items;
    }
}
