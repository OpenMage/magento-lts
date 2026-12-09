<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

/**
 * Quote submit service model
 *
 * @package    Mage_Sales
 */
class Mage_Sales_Model_Service_Quote
{
    /**
     * Quote object
     *
     * @var Mage_Sales_Model_Quote
     */
    protected $_quote;

    /**
     * Quote convert object
     *
     * @var Mage_Sales_Model_Convert_Quote
     */
    protected $_convertor;

    /**
     * List of additional order attributes which will be added to order before save
     *
     * @var array
     */
    protected $_orderData = [];

    /**
     * List of recurring payment profiles that may have been generated before placing the order
     *
     * @var array
     */
    protected $_recurringPaymentProfiles = [];

    /**
     * Order that may be created during submission
     *
     * @var Mage_Sales_Model_Order
     */
    protected $_order = null;

    /**
     * If it is true, quote will be inactivated after submitting order or nominal items
     *
     * @var bool
     */
    protected $_shouldInactivateQuote = true;

    /**
     * Whether the shipping rates of the quote were requested again for this submission
     *
     * @var bool
     */
    protected $_shippingRatesRevalidated = false;

    /**
     * Class constructor
     */
    public function __construct(Mage_Sales_Model_Quote $quote)
    {
        $this->_quote       = $quote;
        $this->_convertor   = Mage::getModel('sales/convert_quote');
    }

    /**
     * Quote converter declaration
     *
     * @return $this
     */
    public function setConvertor(Mage_Sales_Model_Convert_Quote $convertor)
    {
        $this->_convertor = $convertor;
        return $this;
    }

    /**
     * Get assigned quote object
     *
     * @return Mage_Sales_Model_Quote
     */
    public function getQuote()
    {
        return $this->_quote;
    }

    /**
     * Specify additional order data
     *
     * @return $this
     */
    public function setOrderData(array $data)
    {
        $this->_orderData = $data;
        return $this;
    }

    /**
     * @see submitOrder()
     * @see submitAll()
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_4_0_1)]
    public function submit()
    {
        return $this->submitOrder();
    }

    /**
     * Submit the quote. Quote submit process will create the order based on quote data
     *
     * @return Mage_Sales_Model_Order
     */
    public function submitOrder()
    {
        if (!$this->_shippingRatesRevalidated) {
            $this->revalidateShippingRates();
        }

        $this->_deleteNominalItems();
        $this->_validate();
        $quote = $this->_quote;
        $isVirtual = $quote->isVirtual();

        $transaction = Mage::getModel('core/resource_transaction');
        if ($quote->getCustomerId()) {
            $transaction->addObject($quote->getCustomer());
        }

        $transaction->addObject($quote);

        $quote->reserveOrderId();
        if ($isVirtual) {
            $order = $this->_convertor->addressToOrder($quote->getBillingAddress());
        } else {
            $order = $this->_convertor->addressToOrder($quote->getShippingAddress());
        }

        $order->setBillingAddress($this->_convertor->addressToOrderAddress($quote->getBillingAddress()));
        if ($quote->getBillingAddress()->getCustomerAddress()) {
            $order->getBillingAddress()->setCustomerAddress($quote->getBillingAddress()->getCustomerAddress());
        }

        if (!$isVirtual) {
            $order->setShippingAddress($this->_convertor->addressToOrderAddress($quote->getShippingAddress()));
            if ($quote->getShippingAddress()->getCustomerAddress()) {
                $order->getShippingAddress()->setCustomerAddress($quote->getShippingAddress()->getCustomerAddress());
            }
        }

        $order->setPayment($this->_convertor->paymentToOrderPayment($quote->getPayment()));

        foreach ($this->_orderData as $key => $value) {
            $order->setData($key, $value);
        }

        foreach ($quote->getAllItems() as $item) {
            $orderItem = $this->_convertor->itemToOrderItem($item);
            if ($item->getParentItem()) {
                $orderItem->setParentItem($order->getItemByQuoteItemId($item->getParentItem()->getId()));
            }

            $order->addItem($orderItem);
        }

        $order->setQuote($quote);

        $transaction->addObject($order);
        $transaction->addCommitCallback($order->place(...));
        $transaction->addCommitCallback($order->save(...));

        Mage::unregister('current_order');
        Mage::register('current_order', $order);

        /**
         * We can use configuration data for declare new order status
         */
        Mage::dispatchEvent('checkout_type_onepage_save_order', ['order' => $order, 'quote' => $quote]);
        Mage::dispatchEvent('sales_model_service_quote_submit_before', ['order' => $order, 'quote' => $quote]);
        try {
            $transaction->save();
        } catch (Exception $exception) {
            if (!Mage::getSingleton('customer/session')->isLoggedIn()) {
                // reset customer ID's on exception, because customer not saved
                $quote->getCustomer()->setId(null);
            }

            //reset order ID's on exception, because order not saved
            $order->setId(null);
            /** @var Mage_Sales_Model_Order_Item $item */
            foreach ($order->getItemsCollection() as $item) {
                $item->setOrderId(null);
                $item->setItemId(null);
            }

            Mage::dispatchEvent('sales_model_service_quote_submit_failure', ['order' => $order, 'quote' => $quote]);
            throw $exception;
        }

        $this->_inactivateQuote();
        Mage::dispatchEvent('sales_model_service_quote_submit_success', ['order' => $order, 'quote' => $quote]);
        Mage::dispatchEvent('sales_model_service_quote_submit_after', ['order' => $order, 'quote' => $quote]);
        $this->_order = $order;
        return $order;
    }

    /**
     * Submit nominal items
     */
    public function submitNominalItems()
    {
        $this->_validate();
        $this->_submitRecurringPaymentProfiles();
        $this->_inactivateQuote();
        $this->_deleteNominalItems();
    }

    /**
     * Submit all available items
     * All created items will be set to the object
     */
    public function submitAll()
    {
        // refuse an order with an outdated shipping rate before any recurring payment profile is submitted
        if ($this->_hasOrderItems()) {
            $this->revalidateShippingRates();
        }

        // don't allow submitNominalItems() to deactivate quote
        $shouldInactivateQuoteOld = $this->_shouldInactivateQuote;
        $this->_shouldInactivateQuote = false;
        try {
            $this->submitNominalItems();
            $this->_shouldInactivateQuote = $shouldInactivateQuoteOld;
        } catch (Exception $exception) {
            $this->_shouldInactivateQuote = $shouldInactivateQuoteOld;
            throw $exception;
        }

        // no need to submit the order if there are no normal items remained
        if (!$this->_quote->getAllVisibleItems()) {
            $this->_inactivateQuote();
            return;
        }

        $this->submitOrder();
    }

    /**
     * Request the shipping rates again and refuse the order if its shipping method or shipping price changed
     *
     * The shipping total charges the stored rate of the selected shipping method. New rates are requested only when
     * the code that changed the address or the items asked for it, so the stored rate may have been quoted for
     * another destination or cart, or may no longer be offered. The order is refused rather than charged an amount
     * the customer has not seen. The refreshed rates are saved, so the customer can review and accept them.
     *
     * Quotes in super mode (admin order create and edit) are not checked: the admin chose the shipping method and
     * price, and an order edit has already cancelled the original order when the new one is submitted.
     *
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Sales_Model_Quote_Address_Rate_Exception
     */
    public function revalidateShippingRates()
    {
        $this->_shippingRatesRevalidated = true;
        $quote = $this->_quote;
        if ($quote->isVirtual() || $quote->getIsSuperMode()) {
            return $this;
        }

        $selected = [];
        foreach ($quote->getAllShippingAddresses() as $address) {
            $selected[] = [$address, (string) $address->getShippingMethod(), (float) $address->getBaseShippingAmount()];
            $address->setCollectShippingRates(true);
        }

        if ($selected === []) {
            return $this;
        }

        $quote->setTotalsCollectedFlag(false)->collectTotals();

        $methodRemoved = false;
        $amountChanged = false;
        foreach ($selected as [$address, $method, $baseShippingAmount]) {
            if ($method === '') {
                // _validate() asks for a shipping method
                continue;
            }

            if ((string) $address->getShippingMethod() !== $method || $address->getSelectableShippingRateByCode($method) === false) {
                $methodRemoved = true;
            } elseif (abs($baseShippingAmount - (float) $address->getBaseShippingAmount()) > 0.0001) {
                // amounts are stored with four decimals, so a smaller difference is rounding, not a new price
                $amountChanged = true;
            }
        }

        if (!$methodRemoved && !$amountChanged) {
            return $this;
        }

        if ($quote->getId() !== null) {
            $quote->save();
        }

        if ($methodRemoved) {
            throw new Mage_Sales_Model_Quote_Address_Rate_Exception(
                Mage::helper('sales')->__('The selected shipping method is no longer available. Please select a shipping method again.'),
            );
        }

        throw new Mage_Sales_Model_Quote_Address_Rate_Exception(
            Mage::helper('sales')->__('The shipping cost of your order has changed. Please review the shipping method and place the order again.'),
        );
    }

    /**
     * Return recurring payment profiles
     *
     * @return array
     */
    public function getRecurringPaymentProfiles()
    {
        return $this->_recurringPaymentProfiles;
    }

    /**
     * Get an order that may had been created during submission
     *
     * @return Mage_Sales_Model_Order
     */
    public function getOrder()
    {
        return $this->_order;
    }

    /**
     * Deactivate quote
     *
     * @return $this
     */
    protected function _inactivateQuote()
    {
        if ($this->_shouldInactivateQuote) {
            $this->_quote->setIsActive(false);
        }

        return $this;
    }

    /**
     * Refuse the order if the quote does not reach the store's Minimum Order Amount
     *
     * The storefront checks the Minimum Order Amount when the cart and the checkout page load, but the cart can change
     * afterwards, and an order can be placed without loading those pages (PayPal Express, posted checkout steps), so
     * _validate() checks it again for every order it places. Not checked:
     * - quotes in super mode: orders that an admin creates or edits may be below the minimum;
     * - orders placed in the admin store, which includes the SOAP and XML-RPC API: the minimum is a storefront rule;
     * - multishipping quotes: the multishipping checkout applies its own Minimum Order Amount rule.
     *
     * @throws Mage_Core_Exception with the configured error message, or a default one
     */
    public function validateMinimumOrderAmount(): static
    {
        $quote = $this->getQuote();
        if ($quote->getIsSuperMode() || $quote->getIsMultiShipping() || Mage::app()->getStore()->isAdmin()) {
            return $this;
        }

        if (!$quote->validateMinimumAmount()) {
            /** @var Mage_Checkout_Helper_Data $helper */
            $helper = Mage::helper('checkout');
            Mage::throwException($helper->getMinimumAmountError($quote->getStoreId()));
        }

        return $this;
    }

    /**
     * Validate quote data before converting to order
     *
     * @return $this
     */
    protected function _validate()
    {
        $this->validateMinimumOrderAmount();

        if (!$this->getQuote()->isVirtual()) {
            $address = $this->getQuote()->getShippingAddress();
            $addressValidation = $address->validate();
            if ($addressValidation !== true) {
                Mage::throwException(
                    Mage::helper('sales')->__('Please check shipping address information. %s', implode(' ', $addressValidation)),
                );
            }

            $method = $address->getShippingMethod();
            $rate  = $address->getSelectableShippingRateByCode($method);
            if (!$method || !$rate) {
                Mage::throwException(Mage::helper('sales')->__('Please specify a shipping method.'));
            }
        }

        $addressValidation = $this->getQuote()->getBillingAddress()->validate();
        if ($addressValidation !== true) {
            Mage::throwException(
                Mage::helper('sales')->__('Please check billing address information. %s', implode(' ', $addressValidation)),
            );
        }

        if (!($this->getQuote()->getPayment()->getMethod())) {
            Mage::throwException(Mage::helper('sales')->__('Please select a valid payment method.'));
        }

        $this->validatePaymentMethodTotal();

        return $this;
    }

    /**
     * Refuse the order if its payment method does not accept the order total
     *
     * The checkout checks the payment method's Minimum and Maximum Order Total, and that only the free method settles
     * a zero total, when the method is chosen. The cart can change after that, and the order can be placed without
     * choosing the method again, so _validate() and the multishipping checkout run the checks again. The quote must
     * have a payment method.
     *
     * Quotes in super mode (admin order create and edit) are not checked here: the admin order create model checks
     * the payment method itself.
     *
     * @throws Mage_Core_Exception               when the quote has no payment method
     * @throws Mage_Payment_Model_Info_Exception
     */
    public function validatePaymentMethodTotal(): static
    {
        $quote = $this->getQuote();
        if ($quote->getIsSuperMode()) {
            return $this;
        }

        $method = $quote->getPayment()->getMethodInstance();
        if (!$method->isApplicableToQuote(
            $quote,
            Mage_Payment_Model_Method_Abstract::CHECK_ORDER_TOTAL_MIN_MAX | Mage_Payment_Model_Method_Abstract::CHECK_ZERO_TOTAL,
        )) {
            throw new Mage_Payment_Model_Info_Exception(Mage::helper('sales')->__('The requested Payment Method is not available.'));
        }

        return $this;
    }

    /**
     * Submit recurring payment profiles
     */
    protected function _submitRecurringPaymentProfiles()
    {
        $profiles = $this->_quote->prepareRecurringPaymentProfiles();
        foreach ($profiles as $profile) {
            if (!$profile->isValid()) {
                Mage::throwException($profile->getValidationErrors(true, true));
            }

            $profile->submit();
        }

        $this->_recurringPaymentProfiles = $profiles;
    }

    /**
     * Check whether the quote has items that submitAll() places as an order, not as a recurring payment profile
     *
     * @return bool
     */
    protected function _hasOrderItems()
    {
        foreach ($this->_quote->getAllVisibleItems() as $item) {
            if (!$item->isNominal()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get rid of all nominal items
     */
    protected function _deleteNominalItems()
    {
        foreach ($this->_quote->getAllVisibleItems() as $item) {
            if ($item->isNominal()) {
                $item->isDeleted(true);
            }
        }
    }
}
