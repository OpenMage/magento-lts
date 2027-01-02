<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

/**
 * PayPal Standard Checkout Module
 *
 * @package    Mage_Paypal
 */
class Mage_Paypal_Model_Standard extends Mage_Payment_Model_Method_Abstract
{
    protected $_code  = Mage_Paypal_Model_Config::METHOD_WPS;

    protected $_formBlockType = 'paypal/standard_form';

    protected $_infoBlockType = 'paypal/payment_info';

    protected $_isInitializeNeeded      = true;

    protected $_canUseInternal          = false;

    protected $_canUseForMultishipping  = false;

    /**
     * Config instance
     * @var Mage_Paypal_Model_Config
     */
    protected $_config = null;

    /**
     * Whether method is available for specified currency
     *
     * @param  string $currencyCode
     * @return bool
     */
    #[Override]
    public function canUseForCurrency($currencyCode)
    {
        return $this->getConfig()->isCurrencyCodeSupported($currencyCode);
    }

    /**
     * Get paypal session namespace
     *
     * @return Mage_Paypal_Model_Session
     */
    public function getSession()
    {
        return Mage::getSingleton('paypal/session');
    }

    /**
     * Get checkout session namespace
     *
     * @return Mage_Checkout_Model_Session
     */
    public function getCheckout()
    {
        return Mage::getSingleton('checkout/session');
    }

    /**
     * Get current quote
     *
     * @return Mage_Sales_Model_Quote
     */
    public function getQuote()
    {
        return $this->getCheckout()->getQuote();
    }

    /**
     * Create main block for standard form
     */
    public function createFormBlock($name)
    {
        return $this->getLayout()->createBlock('paypal/standard_form', $name)
            ->setMethod('paypal_standard')
            ->setPayment($this->getPayment())
            ->setTemplate('paypal/standard/form.phtml');
    }

    /**
     * Return Order place redirect url
     *
     * @return string
     */
    public function getOrderPlaceRedirectUrl()
    {
        return Mage::getUrl('paypal/standard/redirect', ['_secure' => true]);
    }

    /**
     * Return form field array
     *
     * @return array
     */
    public function getStandardCheckoutFormFields()
    {
        $orderIncrementId = $this->getCheckout()->getLastRealOrderId();
        $order = Mage::getModel('sales/order')->loadByIncrementId($orderIncrementId);
        /** @var Mage_Paypal_Model_Api_Standard $api */
        $api = Mage::getModel('paypal/api_standard')->setConfigObject($this->getConfig());
        $api->setOrderId($orderIncrementId)
            ->setCurrencyCode($order->getBaseCurrencyCode())
            //->setPaymentAction()
            ->setOrder($order)
            ->setNotifyUrl(Mage::getUrl('paypal/ipn/'))
            ->setReturnUrl(Mage::getUrl('paypal/standard/success'))
            ->setCancelUrl(
                Mage::helper('paypal/checkout')->addCancelNonceToUrl(
                    Mage::getUrl('paypal/standard/cancel'),
                    $orderIncrementId,
                ),
            );

        // export address
        $isOrderVirtual = $order->getIsVirtual();
        $address = $isOrderVirtual ? $order->getBillingAddress() : $order->getShippingAddress();
        if ($isOrderVirtual) {
            $api->setNoShipping(true);
        } elseif ($address->validate()) {
            $api->setAddress($address);
        }

        // add cart totals and line items
        $api->setPaypalCart(Mage::getModel('paypal/cart', [$order]))
            ->setIsLineItemsEnabled($this->_config->lineItemsEnabled)
        ;
        $api->setCartSummary($this->_getAggregatedCartSummary());
        $api->setLocale($api->getLocaleCode());
        return $api->getStandardCheckoutRequest();
    }

    /**
     * Instantiate state and set it to state object
     * @param string        $paymentAction
     * @param Varien_Object $stateObject
     */
    #[Override]
    public function initialize($paymentAction, $stateObject)
    {
        $state = Mage_Sales_Model_Order::STATE_PENDING_PAYMENT;
        $stateObject->setState($state);
        $stateObject->setStatus('pending_payment');
        $stateObject->setIsNotified(false);

        return $this;
    }

    /**
     * Config instance getter
     * @return Mage_Paypal_Model_Config
     */
    public function getConfig()
    {
        if ($this->_config === null) {
            $params = [$this->_code];
            if ($store = $this->getStore()) {
                $params[] = is_object($store) ? $store->getId() : $store;
            }

            $this->_config = Mage::getModel('paypal/config', $params);
        }

        return $this->_config;
    }

    /**
     * Check whether payment method can be used
     * @param  null|Mage_Sales_Model_Quote $quote
     * @return bool
     */
    #[Override]
    public function isAvailable($quote = null)
    {
        return parent::isAvailable($quote) && $this->getConfig()->isMethodAvailable();
    }

    /**
     * @inheritDoc
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    #[Override]
    public function getConfigData($field, $storeId = null)
    {
        // @phpstan-ignore property.dynamicName
        return $this->getConfig()->{$field} ?? parent::getConfigData($field, $storeId);
    }

    /**
     * Aggregated cart summary label getter
     *
     * @return string
     */
    private function _getAggregatedCartSummary()
    {
        if ($this->_config->lineItemsSummary) {
            return $this->_config->lineItemsSummary;
        }

        return Mage::app()->getStore($this->getStore())->getFrontendName();
    }
}
