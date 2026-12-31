<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Checkout
 */

/**
 * One page checkout processing model
 *
 * @package    Mage_Checkout
 */
class Mage_Checkout_Model_Type_Onepage
{
    /**
     * Checkout types: Checkout as Guest, Register, Logged In Customer
     */
    public const METHOD_GUEST    = 'guest';

    public const METHOD_REGISTER = 'register';

    public const METHOD_CUSTOMER = 'customer';

    /**
     * Checkout session key of the checkout methods that quotes' billing information was saved under, by quote id
     *
     * The checkout session keeps one quote per website, so it can hold one entry for each of them.
     */
    private const BILLING_CHECKOUT_METHOD = 'billing_checkout_method';

    /**
     * Error message of "customer already exists"
     *
     * @var string
     */
    private $_customerEmailExistsMessage = '';

    /**
     * @var Mage_Customer_Model_Session
     */
    protected $_customerSession;

    /**
     * @var Mage_Checkout_Model_Session
     */
    protected $_checkoutSession;

    /**
     * @var null|Mage_Sales_Model_Quote
     */
    protected $_quote = null;

    /**
     * @var Mage_Checkout_Helper_Data
     */
    protected $_helper;

    /**
     * Class constructor
     * Set customer already exists message
     */
    public function __construct()
    {
        $this->_helper = Mage::helper('checkout');
        $this->_customerEmailExistsMessage = Mage::helper('checkout')->__('There is already a customer registered using this email address. Please login using this email address or enter a different email address to register your account.');
        $this->_checkoutSession = Mage::getSingleton('checkout/session');
        $this->_customerSession = Mage::getSingleton('customer/session');
    }

    /**
     * Get frontend checkout session object
     *
     * @return Mage_Checkout_Model_Session
     */
    public function getCheckout()
    {
        return $this->_checkoutSession;
    }

    /**
     * Quote object getter
     *
     * @return Mage_Sales_Model_Quote
     */
    public function getQuote()
    {
        return $this->_quote ?? $this->_checkoutSession->getQuote();
    }

    /**
     * Declare checkout quote instance
     *
     * @return $this
     */
    public function setQuote(Mage_Sales_Model_Quote $quote)
    {
        $this->_quote = $quote;
        return $this;
    }

    /**
     * Get customer session object
     *
     * @return Mage_Customer_Model_Session
     */
    public function getCustomerSession()
    {
        return $this->_customerSession;
    }

    /**
     * Initialize quote state to be valid for one page checkout
     *
     * @return $this
     */
    public function initCheckout()
    {
        $checkout = $this->getCheckout();
        $customerSession = $this->getCustomerSession();
        if (is_array($checkout->getStepData())) {
            foreach (array_keys($checkout->getStepData()) as $step) {
                if ($step !== 'login' && !($customerSession->isLoggedIn() && $step === 'billing')) {
                    $checkout->setStepData($step, 'allow', false);
                }
            }
        }

        $quoteSave = false;
        $collectTotals = false;

        /**
         * Reset multishipping flag before any manipulations with quote address
         * addAddress method for quote object related on this flag
         */
        if ($this->getQuote()->getIsMultiShipping()) {
            $this->getQuote()->setIsMultiShipping(false);
            $quoteSave = true;
        }

        /**
         *  Reset customer balance
         */
        if ($this->getQuote()->getUseCustomerBalance()) {
            $this->getQuote()->setUseCustomerBalance(false);
            $quoteSave = true;
            $collectTotals = true;
        }

        /**
         *  Reset reward points
         */
        if ($this->getQuote()->getUseRewardPoints()) {
            $this->getQuote()->setUseRewardPoints(false);
            $quoteSave = true;
            $collectTotals = true;
        }

        if ($collectTotals) {
            $this->getQuote()->collectTotals();
        }

        if ($quoteSave) {
            $this->getQuote()->save();
        }

        /*
        * want to load the correct customer information by assigning to address
        * instead of just loading from sales/quote_address
        */
        $customer = $customerSession->getCustomer();
        if ($customer) {
            $this->getQuote()->assignCustomer($customer);
        }

        return $this;
    }

    /**
     * Get quote checkout method
     *
     * @return string
     */
    public function getCheckoutMethod()
    {
        if ($this->getCustomerSession()->isLoggedIn()) {
            return self::METHOD_CUSTOMER;
        }

        if (!$this->getQuoteCheckoutMethod($this->getQuote())) {
            if ($this->_helper->isAllowedGuestCheckout($this->getQuote())) {
                $this->getQuote()->setCheckoutMethod(self::METHOD_GUEST);
            } else {
                $this->getQuote()->setCheckoutMethod(self::METHOD_REGISTER);
            }
        }

        return $this->getQuoteCheckoutMethod($this->getQuote());
    }

    /**
     * The quote's checkout method, as the deprecated Mage_Sales_Model_Quote::getCheckoutMethod() returns it
     */
    protected function getQuoteCheckoutMethod(Mage_Sales_Model_Quote $quote): string
    {
        return Mage::helper('checkout')->getQuoteCheckoutMethod($quote);
    }

    /**
     * Specify checkout method
     *
     * Only "guest" and "register" can be chosen; a logged-in customer always checks out as "customer". Changing the
     * method requires the billing information to be saved again, because the billing step checks the customer data
     * (and the checkout CAPTCHA) for the method chosen at that time.
     *
     * @param  string $method
     * @return array
     */
    public function saveCheckoutMethod($method)
    {
        if (!in_array($method, [self::METHOD_GUEST, self::METHOD_REGISTER], true)) {
            return ['error' => -1, 'message' => Mage::helper('checkout')->__('Invalid data.')];
        }

        $quote = $this->getQuote();
        if ($method === self::METHOD_GUEST && !$this->_helper->isAllowedGuestCheckout($quote)) {
            return [
                'error'   => -1,
                'message' => Mage::helper('checkout')->__('Sorry, guest checkout is not enabled. Please try again or contact store owner.'),
            ];
        }

        if ($method !== (string) $quote->getDataByKey('checkout_method')) {
            $quote->setPasswordHash(null);
            $this->getCheckout()->setStepData('billing', 'complete', false);
            $this->forgetBillingCheckoutMethod();
        }

        $quote->setCheckoutMethod($method)->save();
        $this->getCheckout()->setStepData('billing', 'allow', true);
        return [];
    }

    /**
     * Record that the current quote's billing information was saved, and checked, under its current checkout method
     *
     * For a shopper who is not logged in, validate() (which saveOrder() calls first) accepts only the checkout method
     * recorded here for the quote. saveBilling() records it when it has saved the billing information.
     *
     * A custom checkout that saves the billing information without saveBilling() calls this afterwards, and only
     * once it has checked what the billing step checks for that method: the customer data, including the password
     * of a new account and that its email address is not registered yet, and the checkout CAPTCHA, which the
     * captcha module checks only when the billing step is posted to the one page checkout controller. Recording a
     * method without these checks lets an order bypass them.
     *
     * The record is kept when the order is placed, so a shopper whose payment is declined or cancelled after the
     * order was placed, as with PayPal's hosted payment pages, can place it again. Choosing another checkout method
     * or saving the billing information again forgets it, and the checkout success page forgets it.
     */
    public function recordBillingCheckoutMethod(): void
    {
        $this->setBillingCheckoutMethod($this->getQuoteCheckoutMethod($this->getQuote()));
    }

    /**
     * Forget the checkout method that a quote's billing information was saved under
     *
     * @param null|int $quoteId the current quote if null
     */
    public function forgetBillingCheckoutMethod(?int $quoteId = null): void
    {
        $this->setBillingCheckoutMethod(null, $quoteId);
    }

    /**
     * Remember the checkout method a quote's billing information was saved under, or forget it
     *
     * @param null|int $quoteId the current quote if null
     */
    private function setBillingCheckoutMethod(?string $method, ?int $quoteId = null): void
    {
        $quoteId ??= (int) $this->getQuote()->getId();
        $methods = $this->getBillingCheckoutMethods();
        if ($method === null || $quoteId <= 0) {
            unset($methods[$quoteId]);
        } else {
            $methods[$quoteId] = $method;
        }

        if ($methods === []) {
            $this->getCheckout()->unsetData(self::BILLING_CHECKOUT_METHOD);
            return;
        }

        $this->getCheckout()->setData(self::BILLING_CHECKOUT_METHOD, $methods);
    }

    /**
     * The checkout method the current quote's billing information was saved under, null when it was not saved
     */
    private function getBillingCheckoutMethod(): ?string
    {
        $quoteId = (int) $this->getQuote()->getId();
        return $quoteId > 0 ? $this->getBillingCheckoutMethods()[$quoteId] ?? null : null;
    }

    /**
     * The checkout methods that quotes' billing information was saved under, by quote id
     *
     * @return array<int, string>
     */
    private function getBillingCheckoutMethods(): array
    {
        $methods = $this->getCheckout()->getData(self::BILLING_CHECKOUT_METHOD);
        if (!is_array($methods)) {
            return [];
        }

        return array_filter($methods, static fn(mixed $method, int|string $quoteId): bool => is_int($quoteId) && is_string($method), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Get customer address by identifier
     *
     * @param  int                         $addressId
     * @return Mage_Customer_Model_Address
     */
    public function getAddress($addressId)
    {
        $address = Mage::getModel('customer/address')->load((int) $addressId);
        $address->explodeStreetAddress();
        if ($address->getRegionId()) {
            $address->setRegion($address->getRegionId());
        }

        return $address;
    }

    /**
     * Save billing address information to quote
     * This method is called by One Page Checkout JS (AJAX) while saving the billing information.
     *
     * @param  array               $data
     * @param  int                 $customerAddressId
     * @return array|true
     * @throws Mage_Core_Exception
     */
    public function saveBilling($data, $customerAddressId)
    {
        if (empty($data)) {
            return ['error' => -1, 'message' => Mage::helper('checkout')->__('Invalid data.')];
        }

        // the quote's billing information counts as saved only once this call succeeds
        $this->forgetBillingCheckoutMethod();

        $address = $this->getQuote()->getBillingAddress();
        /** @var Mage_Customer_Model_Form $addressForm */
        $addressForm = Mage::getModel('customer/form');
        $addressForm->setFormCode('customer_address_edit')
            ->setEntityType('customer_address')
            ->setIsAjaxRequest(Mage::app()->getRequest()->isAjax());

        if (!empty($customerAddressId)) {
            $customerAddress = Mage::getModel('customer/address')->load($customerAddressId);
            if ($customerAddress->getId()) {
                if ($customerAddress->getCustomerId() != $this->getQuote()->getCustomerId()) {
                    return ['error' => 1,
                        'message' => Mage::helper('checkout')->__('Customer Address is not valid.'),
                    ];
                }

                $address->importCustomerAddress($customerAddress)->setSaveInAddressBook(0);
                $addressForm->setEntity($address);
                $addressErrors  = $addressForm->validateData($address->getData());
                if ($addressErrors !== true) {
                    return ['error' => 1, 'message' => $addressErrors];
                }
            }
        } else {
            $addressForm->setEntity($address);
            // emulate request object
            $addressData    = $addressForm->extractData($addressForm->prepareRequest($data));
            $addressErrors  = $addressForm->validateData($addressData);
            if ($addressErrors !== true) {
                return ['error' => 1, 'message' => array_values($addressErrors)];
            }

            $addressForm->compactData($addressData);
            //unset billing address attributes which were not shown in form
            foreach ($addressForm->getAttributes() as $attribute) {
                if (!isset($data[$attribute->getAttributeCode()])) {
                    $address->setData($attribute->getAttributeCode());
                }
            }

            $address->setCustomerAddressId(null);
            // Additional form data, not fetched by extractData (as it fetches only attributes)
            $address->setSaveInAddressBook(empty($data['save_in_address_book']) ? 0 : 1);
        }

        // set email for newly created user
        if (!$address->getEmail() && $this->getQuote()->getCustomerEmail()) {
            $address->setEmail($this->getQuote()->getCustomerEmail());
        }

        // validate billing address
        if (($validateRes = $address->validate()) !== true) {
            return ['error' => 1, 'message' => $validateRes];
        }

        $address->implodeStreetAddress();

        if (($result = $this->_validateCustomerData($data)) !== true) {
            return $result;
        }

        if (!$this->getQuote()->getCustomerId()
            && self::METHOD_REGISTER === $this->getQuoteCheckoutMethod($this->getQuote())
            && $this->_customerEmailExists($address->getEmail(), Mage::app()->getWebsite()->getId())
        ) {
            return ['error' => 1, 'message' => $this->_customerEmailExistsMessage];
        }

        if (!$this->getQuote()->isVirtual()) {
            /**
             * Billing address using options
             */
            $usingCase = isset($data['use_for_shipping']) ? (int) $data['use_for_shipping'] : 0;

            switch ($usingCase) {
                case 0:
                    $shipping = $this->getQuote()->getShippingAddress();
                    $shipping->setSameAsBilling(0);
                    break;
                case 1:
                    $billing = clone $address;
                    $billing->unsAddressId()->unsAddressType();
                    $shipping = $this->getQuote()->getShippingAddress();
                    $shippingMethod = $shipping->getShippingMethod();

                    // Billing address properties that must be always copied to shipping address
                    $requiredBillingAttributes = ['customer_address_id'];

                    // don't reset original shipping data, if it was not changed by customer
                    foreach ($shipping->getData() as $shippingKey => $shippingValue) {
                        if (!is_null($shippingValue) && !is_null($billing->getData($shippingKey))
                            && !isset($data[$shippingKey]) && !in_array($shippingKey, $requiredBillingAttributes)
                        ) {
                            $billing->unsetData($shippingKey);
                        }
                    }

                    $shipping->addData($billing->getData())
                        ->setSameAsBilling(1)
                        ->setSaveInAddressBook(0)
                        ->setShippingMethod($shippingMethod)
                        ->setCollectShippingRates(true);
                    $this->getCheckout()->setStepData('shipping', 'complete', true);
                    $this->_setCartCouponCode();
                    break;
            }
        }

        $this->getQuote()->collectTotals();
        $this->getQuote()->save();

        if (!$this->getQuote()->isVirtual() && $this->getCheckout()->getStepData('shipping', 'complete') == true) {
            //Recollect Shipping rates for shipping methods
            $this->getQuote()->getShippingAddress()->setCollectShippingRates(true);
        }

        $this->getCheckout()
            ->setStepData('billing', 'allow', true)
            ->setStepData('billing', 'complete', true)
            ->setStepData('shipping', 'allow', true);

        $this->recordBillingCheckoutMethod();

        return [];
    }

    /**
     * Validate customer data and set some its data for further usage in quote
     * Will return either true or array with error messages
     *
     * @return array|true
     */
    protected function _validateCustomerData(array $data)
    {
        /** @var Mage_Customer_Model_Form $customerForm */
        $customerForm = Mage::getModel('customer/form');
        $customerForm->setFormCode('checkout_register')
            ->setIsAjaxRequest(Mage::app()->getRequest()->isAjax());

        $quote = $this->getQuote();
        if ($quote->getCustomerId()) {
            $customer = $quote->getCustomer();
            $customerForm->setEntity($customer);
            $customerData = $quote->getCustomer()->getData();
        } else {
            /** @var Mage_Customer_Model_Customer $customer */
            $customer = Mage::getModel('customer/customer');
            $customerForm->setEntity($customer);
            $customerRequest = $customerForm->prepareRequest($data);
            $customerData = $customerForm->extractData($customerRequest);
        }

        $customerErrors = $customerForm->validateData($customerData);
        if ($customerErrors !== true) {
            return [
                'error'     => -1,
                'message'   => implode(', ', $customerErrors),
            ];
        }

        if ($quote->getCustomerId()) {
            return true;
        }

        $customerForm->compactData($customerData);

        if ($this->getQuoteCheckoutMethod($quote) === self::METHOD_REGISTER) {
            // set customer password
            $customer->setPassword($customerRequest->getParam('customer_password'));
            $customer->setPasswordConfirmation($customerRequest->getParam('confirm_password'));
        } else {
            // spoof customer password for guest
            $password = $customer->generatePassword();
            $customer->setPassword($password);
            $customer->setPasswordConfirmation($password);
            // set NOT LOGGED IN group id explicitly,
            // otherwise copyFieldset('customer_account', 'to_quote') will fill it with default group id value
            $customer->setGroupId(Mage_Customer_Model_Group::NOT_LOGGED_IN_ID);
        }

        $result = $customer->validate();
        if ($result !== true && is_array($result)) {
            return [
                'error'   => -1,
                'message' => implode(', ', $result),
            ];
        }

        if ($this->getQuoteCheckoutMethod($quote) === self::METHOD_REGISTER) {
            // save customer encrypted password in quote
            $quote->setPasswordHash($customer->encryptPassword($customer->getPassword()));
        }

        // copy customer/guest email to address
        $quote->getBillingAddress()->setEmail($customer->getEmail());

        // copy customer data to quote
        Mage::helper('core')->copyFieldset('customer_account', 'to_quote', $customer, $quote);

        return true;
    }

    /**
     * Validate customer data and set some its data for further usage in quote
     * Will return either true or array with error messages
     *
     * @return array|true
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_4_0_1)]
    protected function _processValidateCustomer(Mage_Sales_Model_Quote_Address $address)
    {
        // set customer date of birth for further usage
        $dob = '';
        if ($address->getDob()) {
            $dob = Mage::app()->getLocale()->date($address->getDob(), null, null, false)->toString('yyyy-MM-dd');
            $this->getQuote()->setCustomerDob($dob);
        }

        // set customer tax/vat number for further usage
        if ($address->getTaxvat()) {
            $this->getQuote()->setCustomerTaxvat($address->getTaxvat());
        }

        // set customer gender for further usage
        if ($address->getGender()) {
            $this->getQuote()->setCustomerGender($address->getGender());
        }

        // invoke customer model, if it is registering
        if (self::METHOD_REGISTER === $this->getQuoteCheckoutMethod($this->getQuote())) {
            // set customer password hash for further usage
            $customer = Mage::getModel('customer/customer');
            $this->getQuote()->setPasswordHash($customer->encryptPassword($address->getCustomerPassword()));

            // validate customer
            foreach ([
                'firstname'    => 'firstname',
                'lastname'     => 'lastname',
                'email'        => 'email',
                'password'     => 'customer_password',
                'confirmation' => 'confirm_password',
                'taxvat'       => 'taxvat',
                'gender'       => 'gender',
            ] as $key => $dataKey
            ) {
                $customer->setData($key, $address->getData($dataKey));
            }

            if ($dob) {
                $customer->setDob($dob);
            }

            $validationResult = $customer->validate();
            if ($validationResult !== true && is_array($validationResult)) {
                return [
                    'error'   => -1,
                    'message' => implode(', ', $validationResult),
                ];
            }
        } elseif (self::METHOD_GUEST === $this->getQuoteCheckoutMethod($this->getQuote())) {
            $email = $address->getDataByKey('email');
            /** @var Mage_Core_Helper_Validate $validator */
            $validator = Mage::helper('core/validate');
            if ($validator->validateEmail($email)->count() > 0) {
                return [
                    'error'   => -1,
                    'message' => Mage::helper('checkout')->__('Invalid email address "%s"', $email),
                ];
            }
        }

        return true;
    }

    /**
     * Save checkout shipping address
     *
     * @param  array $data
     * @param  int   $customerAddressId
     * @return array
     */
    public function saveShipping($data, $customerAddressId)
    {
        if (empty($data)) {
            return ['error' => -1, 'message' => Mage::helper('checkout')->__('Invalid data.')];
        }

        $address = $this->getQuote()->getShippingAddress();

        /** @var Mage_Customer_Model_Form $addressForm */
        $addressForm    = Mage::getModel('customer/form');
        $addressForm->setFormCode('customer_address_edit')
            ->setEntityType('customer_address')
            ->setIsAjaxRequest(Mage::app()->getRequest()->isAjax());

        if (!empty($customerAddressId)) {
            $customerAddress = Mage::getModel('customer/address')->load($customerAddressId);
            if ($customerAddress->getId()) {
                if ($customerAddress->getCustomerId() != $this->getQuote()->getCustomerId()) {
                    return ['error' => 1,
                        'message' => Mage::helper('checkout')->__('Customer Address is not valid.'),
                    ];
                }

                $address->importCustomerAddress($customerAddress)->setSaveInAddressBook(0);
                $addressForm->setEntity($address);
                $addressErrors  = $addressForm->validateData($address->getData());
                if ($addressErrors !== true) {
                    return ['error' => 1, 'message' => $addressErrors];
                }
            }
        } else {
            $addressForm->setEntity($address);
            // emulate request object
            $addressData    = $addressForm->extractData($addressForm->prepareRequest($data));
            $addressErrors  = $addressForm->validateData($addressData);
            if ($addressErrors !== true) {
                return ['error' => 1, 'message' => $addressErrors];
            }

            $addressForm->compactData($addressData);
            // unset shipping address attributes which were not shown in form
            foreach ($addressForm->getAttributes() as $attribute) {
                if (!isset($data[$attribute->getAttributeCode()])) {
                    $address->setData($attribute->getAttributeCode());
                }
            }

            $address->setCustomerAddressId(null);
            // Additional form data, not fetched by extractData (as it fetches only attributes)
            $address->setSaveInAddressBook(empty($data['save_in_address_book']) ? 0 : 1);
            $address->setSameAsBilling(empty($data['same_as_billing']) ? 0 : 1);
        }

        $address->implodeStreetAddress();
        $address->setCollectShippingRates(true);

        if (($validateRes = $address->validate()) !== true) {
            return ['error' => 1, 'message' => $validateRes];
        }

        $this->_setCartCouponCode();

        $this->getQuote()->collectTotals()->save();

        $this->getCheckout()
            ->setStepData('shipping', 'complete', true)
            ->setStepData('shipping_method', 'allow', true);

        return [];
    }

    /**
     * Specify quote shipping method
     *
     * @param  string $shippingMethod
     * @return array
     */
    public function saveShippingMethod($shippingMethod)
    {
        if (empty($shippingMethod)) {
            return ['error' => -1, 'message' => Mage::helper('checkout')->__('Invalid shipping method.')];
        }

        // a carrier error row ("Show Method if Not Applicable") is listed but cannot be selected
        $rate = $this->getQuote()->getShippingAddress()->getSelectableShippingRateByCode($shippingMethod);
        if (!$rate) {
            return ['error' => -1, 'message' => Mage::helper('checkout')->__('Invalid shipping method.')];
        }

        $this->getQuote()->getShippingAddress()
            ->setShippingMethod($shippingMethod);

        $this->getCheckout()
            ->setStepData('shipping_method', 'complete', true)
            ->setStepData('payment', 'allow', true);

        return [];
    }

    /**
     * Specify quote payment method
     *
     * @param  array $data
     * @return array
     */
    public function savePayment($data)
    {
        if (empty($data)) {
            return ['error' => -1, 'message' => Mage::helper('checkout')->__('Invalid data.')];
        }

        $quote = $this->getQuote();
        if ($quote->isVirtual()) {
            $quote->getBillingAddress()->setPaymentMethod($data['method'] ?? null);
        } else {
            $quote->getShippingAddress()->setPaymentMethod($data['method'] ?? null);
        }

        // shipping totals may be affected by payment method
        if (!$quote->isVirtual() && $quote->getShippingAddress()) {
            $quote->getShippingAddress()->setCollectShippingRates(true);
        }

        $data['checks'] = Mage_Payment_Model_Method_Abstract::CHECK_USE_CHECKOUT
            | Mage_Payment_Model_Method_Abstract::CHECK_USE_FOR_COUNTRY
            | Mage_Payment_Model_Method_Abstract::CHECK_USE_FOR_CURRENCY
            | Mage_Payment_Model_Method_Abstract::CHECK_ORDER_TOTAL_MIN_MAX
            | Mage_Payment_Model_Method_Abstract::CHECK_ZERO_TOTAL;

        $payment = $quote->getPayment();
        $payment->importData($data);

        $quote->save();

        $this->getCheckout()
            ->setStepData('payment', 'complete', true)
            ->setStepData('review', 'allow', true);

        return [];
    }

    /**
     * Validate quote state to be integrated with one page checkout process
     */
    public function validate()
    {
        $quote  = $this->getQuote();
        if ($quote->getIsMultiShipping()) {
            Mage::throwException(Mage::helper('checkout')->__('Invalid checkout type.'));
        }

        // the service checks it again when it places the order; checking it here refuses the order before the quote
        // is prepared for a guest or a new customer
        $this->createQuoteService($quote)->validateMinimumOrderAmount();

        if ($this->getQuoteCheckoutMethod($quote) === self::METHOD_GUEST && !$this->_helper->isAllowedGuestCheckout($quote, $quote->getStoreId())) {
            Mage::throwException(Mage::helper('checkout')->__('Sorry, guest checkout is not enabled. Please try again or contact store owner.'));
        }

        $method = $this->getCheckoutMethod();
        if ($method === self::METHOD_CUSTOMER) {
            return;
        }

        if ($method !== self::METHOD_GUEST && $method !== self::METHOD_REGISTER) {
            $this->getCheckout()->setGotoSection('login');
            Mage::throwException(Mage::helper('checkout')->__('Please choose to register or to checkout as a guest'));
        }

        // the billing step checked the customer data (and the checkout CAPTCHA) for the method chosen at that time
        if ($this->getBillingCheckoutMethod() !== $method) {
            $this->getCheckout()->setGotoSection('billing');
            Mage::throwException(Mage::helper('checkout')->__('Your checkout method has changed. Please enter your billing information again.'));
        }
    }

    /**
     * Prepare quote for guest checkout order submit
     *
     * @return $this
     */
    protected function _prepareGuestQuote()
    {
        $quote = $this->getQuote();
        $quote->setCustomerId(null)
            ->setCustomerEmail($quote->getBillingAddress()->getEmail())
            ->setCustomerIsGuest(true)
            ->setCustomerGroupId(Mage_Customer_Model_Group::NOT_LOGGED_IN_ID);
        return $this;
    }

    /**
     * Prepare quote for customer registration and customer order submit
     */
    protected function _prepareNewCustomerQuote()
    {
        $quote      = $this->getQuote();
        $billing    = $quote->getBillingAddress();
        $shipping   = $quote->isVirtual() ? null : $quote->getShippingAddress();

        //$customer = Mage::getModel('customer/customer');
        $customer = $quote->getCustomer();
        /** @var Mage_Customer_Model_Customer $customer */
        $customerBilling = $billing->exportCustomerAddress();
        $customer->addAddress($customerBilling);
        $billing->setCustomerAddress($customerBilling);
        $customerBilling->setIsDefaultBilling(true);
        if ($shipping && !$shipping->getSameAsBilling()) {
            $customerShipping = $shipping->exportCustomerAddress();
            $customer->addAddress($customerShipping);
            $shipping->setCustomerAddress($customerShipping);
            $customerShipping->setIsDefaultShipping(true);
        } else {
            $customerBilling->setIsDefaultShipping(true);
        }

        Mage::helper('core')->copyFieldset('checkout_onepage_quote', 'to_customer', $quote, $customer);
        $customer->setPassword($customer->decryptPassword($quote->getPasswordHash()));
        $customer->setPasswordCreatedAt(Mage::helper('core/clock')->getTimestamp());
        $quote->setCustomer($customer)
            ->setCustomerId(true);
        $quote->setPasswordHash('');
    }

    /**
     * Prepare quote for customer order submit
     */
    protected function _prepareCustomerQuote()
    {
        $quote      = $this->getQuote();
        $billing    = $quote->getBillingAddress();
        $shipping   = $quote->isVirtual() ? null : $quote->getShippingAddress();

        $customer = $this->getCustomerSession()->getCustomer();
        if (!$billing->getCustomerId() || $billing->getSaveInAddressBook()) {
            $customerBilling = $billing->exportCustomerAddress();
            $customer->addAddress($customerBilling);
            $billing->setCustomerAddress($customerBilling);
        }

        if ($shipping && !$shipping->getSameAsBilling()
            && (!$shipping->getCustomerId() || $shipping->getSaveInAddressBook())
        ) {
            $customerShipping = $shipping->exportCustomerAddress();
            $customer->addAddress($customerShipping);
            $shipping->setCustomerAddress($customerShipping);
        }

        if (isset($customerBilling) && !$customer->getDefaultBilling()) {
            $customerBilling->setIsDefaultBilling(true);
        }

        if ($shipping && isset($customerShipping) && !$customer->getDefaultShipping()) {
            $customerShipping->setIsDefaultShipping(true);
        } elseif (isset($customerBilling) && !$customer->getDefaultShipping()) {
            $customerBilling->setIsDefaultShipping(true);
        }

        $quote->setCustomer($customer);
    }

    /**
     * Involve new customer to system
     *
     * @return $this
     */
    protected function _involveNewCustomer()
    {
        $customer = $this->getQuote()->getCustomer();
        if ($customer->isConfirmationRequired()) {
            $customer->sendNewAccountEmail('confirmation', '', $this->getQuote()->getStoreId());
            $url = Mage::helper('customer')->getEmailConfirmationUrl($customer->getEmail());
            $this->getCustomerSession()->addSuccess(
                Mage::helper('customer')->__('Account confirmation is required. Please, check your e-mail for confirmation link. To resend confirmation email please <a href="%s">click here</a>.', $url),
            );
        } else {
            $customer->sendNewAccountEmail('registered', '', $this->getQuote()->getStoreId());
            $this->getCustomerSession()->loginById($customer->getId());
        }

        return $this;
    }

    /**
     * Create order based on checkout type. Create customer if necessary.
     *
     * @return $this
     */
    public function saveOrder()
    {
        $this->validate();
        $isNewCustomer = false;
        switch ($this->getCheckoutMethod()) {
            case self::METHOD_GUEST:
                $this->_prepareGuestQuote();
                break;
            case self::METHOD_REGISTER:
                $this->_prepareNewCustomerQuote();
                $isNewCustomer = true;
                break;
            default:
                $this->_prepareCustomerQuote();
                break;
        }

        $service = $this->createQuoteService($this->getQuote());
        $service->submitAll();

        if ($isNewCustomer) {
            try {
                $this->_involveNewCustomer();
            } catch (Exception $exception) {
                Mage::logException($exception);
            }
        }

        // keep the billing record (recordBillingCheckoutMethod()): a payment declined later on a hosted payment page
        // restores this quote, and the shopper places its order again
        $this->_checkoutSession->setLastQuoteId($this->getQuote()->getId())
            ->setLastSuccessQuoteId($this->getQuote()->getId())
            ->clearHelperData();

        $order = $service->getOrder();
        if ($order) {
            Mage::dispatchEvent(
                'checkout_type_onepage_save_order_after',
                ['order' => $order, 'quote' => $this->getQuote()],
            );

            /**
             * a flag to set that there will be redirect to third party after confirmation
             * eg: paypal standard ipn
             */
            $redirectUrl = $this->getQuote()->getPayment()->getOrderPlaceRedirectUrl();
            /**
             * we only want to send to customer about new order when there is no redirect to third party
             */
            if (!$redirectUrl && $order->getCanSendNewEmailFlag()) {
                try {
                    $order->queueNewOrderEmail();
                } catch (Exception $exception) {
                    Mage::logException($exception);
                }
            }

            // add order information to the session
            $this->_checkoutSession->setLastOrderId($order->getId())
                ->setRedirectUrl($redirectUrl)
                ->setLastRealOrderId($order->getIncrementId());

            // as well a billing agreement can be created
            $agreement = $order->getPayment()->getBillingAgreement();
            if ($agreement) {
                $this->_checkoutSession->setLastBillingAgreementId($agreement->getId());
            }
        }

        // add recurring profiles information to the session
        $profiles = $service->getRecurringPaymentProfiles();
        if ($profiles) {
            $ids = [];
            /** @var Mage_Sales_Model_Recurring_Profile $profile */
            foreach ($profiles as $profile) {
                $ids[] = $profile->getId();
            }

            $this->_checkoutSession->setLastRecurringProfileIds($ids);
            // TODO: send recurring profile emails
        }

        Mage::dispatchEvent(
            'checkout_submit_all_after',
            ['order' => $order, 'quote' => $this->getQuote(), 'recurring_profiles' => $profiles],
        );

        return $this;
    }

    /**
     * The service that places the order of a quote
     */
    protected function createQuoteService(Mage_Sales_Model_Quote $quote): Mage_Sales_Model_Service_Quote
    {
        return Mage::getModel('sales/service_quote', $quote);
    }

    /**
     * Validate quote state to be able submitted from one page checkout page
     *
     * @throws Mage_Core_Exception
     */
    #[Deprecated(message: 'after 1.4 - service model doing quote validation')]
    protected function validateOrder()
    {
        if ($this->getQuote()->getIsMultiShipping()) {
            Mage::throwException(Mage::helper('checkout')->__('Invalid checkout type.'));
        }

        if (!$this->getQuote()->isVirtual()) {
            $address = $this->getQuote()->getShippingAddress();
            $addressValidation = $address->validate();
            if ($addressValidation !== true) {
                Mage::throwException(Mage::helper('checkout')->__('Please check shipping address information.'));
            }

            $method = $address->getShippingMethod();
            $rate  = $address->getShippingRateByCode($method);
            if (!$this->getQuote()->isVirtual() && (!$method || !$rate)) {
                Mage::throwException(Mage::helper('checkout')->__('Please specify shipping method.'));
            }
        }

        $addressValidation = $this->getQuote()->getBillingAddress()->validate();
        if ($addressValidation !== true) {
            Mage::throwException(Mage::helper('checkout')->__('Please check billing address information.'));
        }

        if (!($this->getQuote()->getPayment()->getMethod())) {
            Mage::throwException(Mage::helper('checkout')->__('Please select valid payment method.'));
        }
    }

    /**
     * Check if customer email exists
     *
     * @param  string                             $email
     * @param  int                                $websiteId
     * @return false|Mage_Customer_Model_Customer
     */
    protected function _customerEmailExists($email, $websiteId = null)
    {
        $customer = Mage::getModel('customer/customer');
        if ($websiteId) {
            $customer->setWebsiteId($websiteId);
        }

        $customer->loadByEmail($email);
        if ($customer->getId()) {
            return $customer;
        }

        return false;
    }

    /**
     * Get last order increment id by order id
     *
     * @return string
     */
    public function getLastOrderId()
    {
        $lastId  = $this->getCheckout()->getLastOrderId();
        $orderId = false;
        if ($lastId) {
            $order = Mage::getModel('sales/order');
            $order->load($lastId);
            $orderId = $order->getIncrementId();
        }

        return $orderId;
    }

    /**
     * Sets cart coupon code from checkout to quote
     *
     * @return $this
     */
    protected function _setCartCouponCode()
    {
        if ($couponCode = $this->getCheckout()->getCartCouponCode()) {
            $this->getQuote()->setCouponCode($couponCode);
        }

        return $this;
    }
}
