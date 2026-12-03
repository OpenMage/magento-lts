<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

declare(strict_types=1);

use PaypalServerSdkLib\Http\ApiResponse;
use PaypalServerSdkLib\Models\PurchaseUnitRequest;

/**
 * PayPal Express shortcut controller.
 */
class Mage_Paypal_ExpressController extends Mage_Core_Controller_Front_Action
{
    private const CONTENT_TYPE_JSON = 'application/json';

    private const SHORTCUT_CONTEXT_PRODUCT = 'product';

    private const SHORTCUT_CONTEXT_CART = 'cart';

    /**
     * @var false|Mage_Sales_Model_Quote
     */
    protected $_quote = false;

    /**
     * @var null|Mage_Paypal_Model_Paypal
     */
    protected $_paypal = null;

    /**
     * Create a PayPal order from a product or cart shortcut.
     */
    public function startAction(): void
    {
        try {
            if (!$this->_validateFormKey()) {
                Mage::throwException(Mage::helper('paypal')->__('Invalid form key.'));
            }

            // Drop any leftover Buy-Now quote from a prior attempt so the cart quote is what we see when no fresh product is added.
            $this->_clearExpressQuoteSession();

            $quote = $this->_getQuote();
            if (Mage::getSingleton('paypal/helper')->hasPendingPaypalCharge($quote)) {
                // Clearing the shortcut state below would discard a payment the buyer may already have made.
                if (Mage::getSingleton('paypal/checkout_placement')->resolvePendingCharge($quote) instanceof Mage_Sales_Model_Order) {
                    $this->_jsonResponse([
                        'success' => false,
                        'redirect' => Mage::getUrl('checkout/onepage/success', ['_secure' => true]),
                    ]);
                    return;
                }

                $this->_clearExpressQuoteSession();
                $quote = $this->_getQuote();
            }

            $this->_getShortcutState()->clear($quote);

            $isBuyNow = $this->_getShortcutContext() === self::SHORTCUT_CONTEXT_PRODUCT;
            if ($isBuyNow) {
                $this->_addProductToQuote();
                $quote = $this->_getQuote();
            }

            // Checked on the quote PayPal will charge: guest rules can depend on the Buy Now product
            if (!$this->_enforceGuestCheckoutAllowed($quote)) {
                if ($isBuyNow) {
                    $this->_clearExpressQuoteSession();
                }

                return;
            }

            $this->_prepareQuoteForStart($quote);
            $this->_validateQuoteUsable($quote);
            $this->_validateMinimumAmount($quote);

            $fundingSource = (string) $this->getRequest()->getParam('funding_source');
            if ($fundingSource === '') {
                $fundingSource = 'paypal';
            }

            $result = $this->_getPaypal()->create($quote, $fundingSource);
            $resultId = $result['id'] ?? null;
            if (($result['success'] ?? false) !== true || !is_scalar($resultId) || (string) $resultId === '') {
                Mage::throwException((string) ($result['error'] ?? Mage::helper('paypal')->__('Unable to initialize Express Checkout.')));
            }

            $orderId = (string) $resultId;
            $this->_getShortcutState()->store($quote, $orderId);
            $quote->save();
            $this->_jsonResponse([
                'success' => true,
                'id' => $orderId,
            ]);
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_jsonResponse([
                'success' => false,
                'message' => Mage::helper('paypal')->getBuyerErrorMessage($exception),
            ]);
        }
    }

    /**
     * Take the buyer's PayPal approval: import the PayPal address, price shipping and bring PayPal's amount in
     * line with the quote, then send the buyer to the review page.
     */
    public function approveAction(): void
    {
        try {
            if (!$this->getRequest()->isPost() || !$this->_validateFormKey()) {
                Mage::throwException(Mage::helper('paypal')->__('Invalid form key.'));
            }

            $orderId = trim((string) $this->getRequest()->getPost('token'));
            if ($this->_redirectIfOrderPlaced($orderId)) {
                return;
            }

            $this->_importApprovedPaypalOrder($orderId);
            $this->_redirectReview($orderId);
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_getCheckoutSession()->addError(Mage::helper('paypal')->getBuyerErrorMessage($exception));
            $this->_redirect('checkout/cart');
        }
    }

    /**
     * Import the PayPal address, price shipping and bring PayPal's amount in line with the quote.
     *
     * @return bool true when the quote total differs from the amount the buyer approved on PayPal
     */
    private function _importApprovedPaypalOrder(string $orderId): bool
    {
        $quote = $this->_getQuote();
        $this->_getCurrencyLock()->assertHeld($quote);
        $this->_getCurrencyLock()->applyTo($quote);
        $this->_validateShortcutAttempt($quote, $orderId);

        $api = Mage::getSingleton('paypal/helper')->getApi()->setStore($quote->getStore());
        $response = $api->getOrderDetails($orderId);
        if ($response->isError()) {
            Mage::getSingleton('paypal/helper')->handleApiError($response, 'Unable to read PayPal order details.');
        }

        $details = $this->_assertPaypalOrderBelongsToQuote($quote, $response->getBody());
        $this->_assertPatchablePaypalStatus($details);

        Mage::getModel('paypal/express_addressImporter')->importFromOrderDetails($quote, $response->getBody());
        $this->_ignoreAddressValidation($quote);
        // Pre-apply the guest customer-state that Finalizer::_prepareGuestQuote() would set at placeOrder time.
        // Without this, customer_group_id shifts between the review collect (default group) and the placeOrder
        // collect (NOT_LOGGED_IN_ID), which moves tax totals and trips _isPostedGrandTotalCurrent.
        $this->_normalizeCustomerStateForGuest($quote);
        $this->_prepareShippingRates($quote);
        $quote->collectTotals()->save();

        return $this->_patchStalePaypalAmount($api, $orderId, $quote, $details);
    }

    /**
     * Render the store-side PayPal Express review page. It changes nothing: approve and return prepared the quote.
     */
    public function reviewAction(): void
    {
        try {
            $orderId = trim((string) $this->getRequest()->getParam('token'));
            if ($this->_redirectIfOrderPlaced($orderId)) {
                return;
            }

            $quote = $this->_getQuote();
            $this->_getCurrencyLock()->assertHeld($quote);
            $this->_getCurrencyLock()->applyTo($quote);
            $this->_validateShortcutAttempt($quote, $orderId);
            $quote->collectTotals();

            $this->loadLayout()
                ->_initLayoutMessages('checkout/session')
                ->_initLayoutMessages('core/session');
            $headBlock = $this->getLayout()->getBlock('head');
            if ($headBlock instanceof Mage_Page_Block_Html_Head) {
                $headBlock->setTitle($this->__('Review PayPal Order'));
            }

            $reviewBlock = $this->getLayout()->getBlock('paypal.express.review');
            if ($reviewBlock instanceof Mage_Paypal_Block_Express_Review) {
                $reviewBlock->setQuote($quote);
            }

            $this->renderLayout();
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_getCheckoutSession()->addError(Mage::helper('paypal')->getBuyerErrorMessage($exception));
            $this->_redirect('checkout/cart');
        }
    }

    /**
     * Save the selected shipping method and return refreshed totals.
     */
    public function saveShippingMethodAction(): void
    {
        try {
            if (!$this->_validateFormKey()) {
                Mage::throwException(Mage::helper('paypal')->__('Invalid form key.'));
            }

            $quote = $this->_getQuote();
            $orderId = trim((string) $this->getRequest()->getParam('token'));
            $this->_getCurrencyLock()->assertHeld($quote);
            $this->_getCurrencyLock()->applyTo($quote);
            $this->_validateShortcutAttempt($quote, $orderId);

            if ($quote->isVirtual()) {
                Mage::throwException(Mage::helper('paypal')->__('This order does not require a shipping method.'));
            }

            $shippingMethod = trim((string) $this->getRequest()->getPost('shipping_method'));
            if ($shippingMethod === '') {
                Mage::throwException(Mage::helper('paypal')->__('Please specify a shipping method.'));
            }

            $this->_ignoreAddressValidation($quote);
            $address = $quote->getShippingAddress();
            $address->setCollectShippingRates(true)->collectShippingRates();
            $rate = $address->getShippingRateByCode($shippingMethod);
            if (!$rate instanceof Mage_Sales_Model_Quote_Address_Rate) {
                Mage::throwException(Mage::helper('paypal')->__('Please specify a valid shipping method.'));
            }

            $rateErrorMessage = $rate->getErrorMessage();
            if (!in_array($rateErrorMessage, [null, false, ''], true)) {
                Mage::throwException(Mage::helper('paypal')->__('Please specify a valid shipping method.'));
            }

            $address->setShippingMethod($shippingMethod);
            // collectShippingRates() above left the raw base-currency price in shipping_amount (see
            // Mage_Paypal_Model_Helper::recollectShippingTotals()); this collect converts it back, so it must not be
            // short-circuited. The rates are not requested again: the carriers were just asked.
            $quote->setTotalsCollectedFlag(false);
            $quote->collectTotals()->save();

            $this->_jsonResponse([
                'success' => true,
                'totals_html' => $this->_renderTotalsHtml($quote),
                'grand_total' => $this->_formatQuoteGrandTotal($quote),
            ]);
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_jsonResponse([
                'success' => false,
                'message' => Mage::helper('paypal')->getBuyerErrorMessage($exception),
            ]);
        }
    }

    /**
     * Patch the PayPal order, capture/authorize, and submit the Magento order.
     */
    public function placeOrderAction(): void
    {
        $orderId = trim((string) $this->getRequest()->getParam('token'));
        try {
            if (!$this->_validateFormKey()) {
                Mage::throwException(Mage::helper('paypal')->__('Invalid form key.'));
            }

            if ($this->_redirectIfOrderPlaced($orderId)) {
                return;
            }

            $quote = $this->_getQuote();
            $this->_getCurrencyLock()->assertHeld($quote);
            $this->_getCurrencyLock()->applyTo($quote);
            $this->_validateShortcutAttempt($quote, $orderId);
            $this->_validateCheckoutAgreements();

            $api = Mage::getSingleton('paypal/helper')->getApi()->setStore($quote->getStore());
            $response = $api->getOrderDetails($orderId);
            if ($response->isError()) {
                Mage::getSingleton('paypal/helper')->handleApiError($response, 'Unable to read PayPal order details.');
            }

            $details = $this->_assertPaypalOrderBelongsToQuote($quote, $response->getBody());

            // An order PayPal already charged (its charge result was lost, or a concurrent submit got there first)
            // needs no patch: Placement places it, or returns the order already placed for it.
            $isNewCustomer = null;
            if (strtoupper((string) ($details['status'] ?? '')) !== 'COMPLETED') {
                $this->_assertPatchablePaypalStatus($details);
                $this->_assertApprovedForCapture($details);

                $isNewCustomer = Mage::getModel('paypal/checkout_finalizer')->prepareQuoteForCheckout($quote, false);
                $this->_ignoreAddressValidation($quote);

                $quote->collectTotals();
                $this->_validateQuoteUsable($quote);
                $this->_validateMinimumAmount($quote);
                $this->_validateShippingMethod($quote);

                if (!$this->_isPostedGrandTotalCurrent($quote)) {
                    $this->_getCheckoutSession()->addNotice(
                        Mage::helper('paypal')->__('The order total changed. Please review your order before placing it.'),
                    );
                    $quote->save();
                    $this->_patchStalePaypalAmount($api, $orderId, $quote, $details);
                    $this->_redirectReview($orderId);
                    return;
                }

                // Patching an approved order costs us the buyer's approval — PayPal flips it back to
                // PAYER_ACTION_REQUIRED and the capture is then rejected. approveAction already patched the
                // shipping in, so re-sending the same amount here buys nothing and breaks the charge. Only
                // patch when PayPal is actually holding a stale total.
                $this->_patchStalePaypalAmount($api, $orderId, $quote, $details);
            }

            try {
                Mage::getSingleton('paypal/checkout_placement')->placeApprovedOrder($quote, $orderId, true, true, $isNewCustomer, false);
            } catch (Mage_Paypal_Model_Checkout_UnplacedPaymentException $unplacedException) {
                // The buyer is charged and the store notified. The generic handler below would invite a retry.
                $this->_getCheckoutSession()->addError($unplacedException->getMessage());
                $this->_redirect('checkout/cart');
                return;
            } catch (Mage_Paypal_Model_Exception $paypalException) {
                // When the post-approval patch raised the total beyond PayPal's tolerance (their
                // ML-driven overcharge threshold, roughly 115% / +$75), the charge is rejected with
                // PAYER_ACTION_REQUIRED and PayPal expects us to send the buyer back to re-approve
                // the new amount. See developer.paypal.com "overcharge handling".
                if ($paypalException->isPayerActionRequired()
                    && $this->_redirectToPayerAction($orderId, $paypalException)
                ) {
                    return;
                }

                throw $paypalException;
            }

            // Post-success: the placed-order quote is now inactive (set by submitAll) and is referenced by the order;
            // do NOT delete it. Just drop the session pointer and restore the user's prior browsing currency.
            $this->_getCheckoutSession()->unsetData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
            $this->_getCurrencyLock()->restore($quote);
            $this->_redirect('checkout/onepage/success');
        } catch (Exception $exception) {
            Mage::logException($exception);
            Mage::helper('checkout')->sendPaymentFailedEmail($this->_getQuote(), $exception->getMessage());
            $this->_getCheckoutSession()->addError(Mage::helper('paypal')->getBuyerErrorMessage($exception));
            $this->_redirect('checkout/cart');
        }
    }

    /**
     * Cancel the current PayPal shortcut attempt.
     */
    public function cancelAction(): void
    {
        try {
            if (!$this->_validateFormKey()) {
                Mage::throwException(Mage::helper('paypal')->__('Invalid form key.'));
            }

            $quote = $this->_getQuote();
            if (Mage::getSingleton('paypal/checkout_placement')->resolvePendingCharge($quote) instanceof Mage_Sales_Model_Order) {
                $this->_jsonResponse(['success' => true]);
                return;
            }

            $this->_getShortcutState()->clear($quote);
            $quote->setReservedOrderId(null)->save();
            $this->_getCurrencyLock()->restore($quote);
            $this->_clearExpressQuoteSession();
            $this->_jsonResponse(['success' => true]);
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_jsonResponse([
                'success' => false,
                'message' => Mage::helper('paypal')->getBuyerErrorMessage($exception),
            ]);
        }
    }

    /**
     * Add the current product form request to the quote.
     */
    private function _addProductToQuote(): void
    {
        $params = $this->getRequest()->getParams();
        if (isset($params['qty'])) {
            $filter = new Zend_Filter_LocalizedToNormalized(
                ['locale' => Mage::app()->getLocale()->getLocaleCode()],
            );
            $params['qty'] = $filter->filter($params['qty']);
        }

        $productId = (int) ($params['product'] ?? 0);
        if ($productId <= 0) {
            Mage::throwException(Mage::helper('checkout')->__('The product could not be found.'));
        }

        /** @var Mage_Catalog_Model_Product $product */
        $product = Mage::getModel('catalog/product')
            ->setStoreId(Mage::app()->getStore()->getId())
            ->load($productId);
        if ((int) $product->getId() === 0) {
            Mage::throwException(Mage::helper('checkout')->__('The product could not be found.'));
        }

        $quote = $this->_createExpressQuote();

        $request = new Varien_Object($params);
        if (!$request->hasQty()) {
            $defaultQty = Mage::helper('catalog/product')->getDefaultQty($product);
            $request->setQty($defaultQty !== null && $defaultQty !== '' ? $defaultQty : 1);
        }

        if (!$product->isConfigurable() && $product->getStockItem() !== null) {
            $minimumQty = $product->getStockItem()->getMinSaleQty();
            if ($minimumQty > 0 && $request->getQty() < $minimumQty) {
                $request->setQty($minimumQty);
            }
        }

        $result = $quote->addProduct($product, $request);
        if (is_string($result)) {
            Mage::throwException($result);
        }

        $quote->save();
        // The Buy-Now quote id is the only handle the review/placeOrder requests have on this quote;
        // a silent no-op save here would strand them on the cart quote and fail the PayPal match.
        if ((int) $quote->getId() === 0) {
            Mage::throwException(Mage::helper('paypal')->__('Unable to start PayPal checkout for this product. Please try again.'));
        }

        $this->_getCheckoutSession()->setData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID, (int) $quote->getId());
        $this->_quote = $quote;
    }

    /**
     * Build a fresh, isolated quote for the product-page Buy Now flow so the user's cart is not touched.
     */
    private function _createExpressQuote(): Mage_Sales_Model_Quote
    {
        /** @var Mage_Sales_Model_Quote $quote */
        $quote = Mage::getModel('sales/quote');
        $store = Mage::app()->getStore();
        // setStore() only assigns the store object to a property — it records no data change.
        // addProduct() does not dirty the quote row either, so without setStoreId() the first
        // save() hits Mage_Core_Model_Abstract::save()'s "!_hasModelChanged()" early return and
        // silently no-ops, leaving the quote unsaved and getId() null.
        $quote->setStore($store)->setStoreId($store->getId());

        $customerSession = Mage::getSingleton('customer/session');
        if ($customerSession->isLoggedIn()) {
            $customer = $customerSession->getCustomer();
            $quote->assignCustomer($customer);
        }

        return $quote;
    }

    /**
     * Forget any previously stored Buy-Now quote and delete the abandoned record so a popup-closed-mid-flow attempt
     * doesn't leave orphans behind for the stale-quote cron to chase.
     */
    private function _clearExpressQuoteSession(): void
    {
        $session = $this->_getCheckoutSession();
        $expressQuoteId = (int) $session->getData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
        if ($expressQuoteId > 0) {
            try {
                /** @var Mage_Sales_Model_Quote $stale */
                $stale = Mage::getModel('sales/quote')->loadByIdWithoutStore($expressQuoteId);
                // Only delete an abandoned (still-active) Buy-Now quote. A quote whose order succeeded is already
                // inactive via submitAll() and may be referenced by the placed order — leave it alone.
                if ((int) $stale->getId() === $expressQuoteId && (int) $stale->getIsActive() === 1) {
                    // Deleting it would destroy the only record of a payment the buyer may already have made;
                    // keep it in the session so the caller settles that payment first.
                    if (Mage::getSingleton('paypal/helper')->hasPendingPaypalCharge($stale)) {
                        $this->_quote = false;
                        return;
                    }

                    $stale->delete();
                }
            } catch (Throwable $throwable) {
                Mage::logException($throwable);
            }
        }

        $session->unsetData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
        // Drop any leftover prior-currency snapshot so the next attempt's lock() takes a fresh one.
        $this->_getCurrencyLock()->forgetPriorSnapshot();
        $this->_quote = false;
    }

    /**
     * Enforce guest checkout settings before PayPal opens.
     */
    private function _enforceGuestCheckoutAllowed(Mage_Sales_Model_Quote $quote): bool
    {
        if (Mage::getSingleton('customer/session')->isLoggedIn()) {
            return true;
        }

        if (!Mage::helper('checkout')->isAllowedGuestCheckout($quote, $quote->getStoreId())) {
            Mage::getSingleton('core/session')->addNotice(
                Mage::helper('paypal')->__('To proceed to Checkout, please log in using your email address.'),
            );
            $beforeAuthUrl = (string) $this->_getRefererUrl();
            if ($beforeAuthUrl === '' || !$this->_isUrlInternal($beforeAuthUrl)) {
                $beforeAuthUrl = Mage::getUrl('checkout/cart');
            }

            Mage::getSingleton('customer/session')->setBeforeAuthUrl($beforeAuthUrl);
            $this->_jsonResponse(
                [
                    'success' => false,
                    'redirect' => Mage::helper('core/url')->addRequestParam(
                        Mage::helper('customer')->getLoginUrl(),
                        ['context' => 'checkout'],
                    ),
                    'message' => Mage::helper('paypal')->__('To proceed to Checkout, please log in using your email address.'),
                ],
                403,
            );

            return false;
        }

        return true;
    }

    /**
     * Prepare quote state before creating the PayPal order.
     *
     * Mirrors the legacy Mage_Paypal_Model_Express_Checkout::start() — the
     * shipping address is left intact so PayPal can echo any pre-set values
     * back, and the address importer overwrites it on return regardless.
     */
    private function _prepareQuoteForStart(Mage_Sales_Model_Quote $quote): void
    {
        if ((int) $quote->getIsMultiShipping() !== 0) {
            $quote->setIsMultiShipping(false);
            $quote->removeAllAddresses();
        }

        // Clear the previously-selected method and force fresh rate collection so the PayPal popup shows the current shipping cost, not a stale value from a prior session.
        if (!$quote->isVirtual()) {
            $quote->getShippingAddress()
                ->setShippingMethod(null)
                ->setShippingDescription(null)
                ->setCollectShippingRates(true);
        }

        $this->_getCurrencyLock()->lock($quote);
        $quote->getPayment()->setMethod('paypal');
        $quote->collectTotals()->save();
    }

    /**
     * Bypass address validation while we mutate quote addresses via PayPal
     * data. Mirrors the legacy _ignoreAddressValidation() helper.
     */
    private function _ignoreAddressValidation(Mage_Sales_Model_Quote $quote): void
    {
        $quote->getBillingAddress()->setShouldIgnoreValidation(true);
        if (!$quote->isVirtual()) {
            $quote->getShippingAddress()->setShouldIgnoreValidation(true);
        }
    }

    /**
     * Mirror the guest customer-state that Finalizer::_prepareGuestQuote() applies at placeOrder time, so the
     * review-page totals collect against the same customer_group_id (NOT_LOGGED_IN_ID) the placeOrder collect uses.
     * Logged-in users are untouched — assignCustomer() in _createExpressQuote already set their group correctly.
     */
    private function _normalizeCustomerStateForGuest(Mage_Sales_Model_Quote $quote): void
    {
        if (Mage::getSingleton('customer/session')->isLoggedIn()) {
            return;
        }

        $billingEmail = trim((string) $quote->getBillingAddress()->getEmail());
        if ($billingEmail === '') {
            $billingEmail = trim((string) $quote->getCustomerEmail());
        }

        $quote->setCustomerEmail($billingEmail)
            ->setCustomerIsGuest(1)
            ->setCustomerGroupId(Mage_Customer_Model_Group::NOT_LOGGED_IN_ID);
    }

    /**
     * A resubmitted Place Order or a back-button return to review arrives after placement cleared the shortcut
     * session, so the shortcut checks would fail and tell a buyer who has already paid to restart checkout.
     */
    private function _redirectIfOrderPlaced(string $orderId): bool
    {
        if (!Mage::helper('paypal')->isValidPaypalOrderId($orderId)) {
            return false;
        }

        $order = Mage::getSingleton('paypal/checkout_placement')->findOrderByPaypalOrderId($orderId);
        if (!$order instanceof Mage_Sales_Model_Order) {
            return false;
        }

        $session = $this->_getCheckoutSession();
        if ((int) $session->getLastOrderId() === (int) $order->getId() && (int) $session->getLastSuccessQuoteId() > 0) {
            $this->_redirect('checkout/onepage/success');
            return true;
        }

        // The success page shows an order only once: it clears the success marker, and would bounce to an empty cart.
        $session->addSuccess(Mage::helper('paypal')->__('This PayPal payment is already complete and your order has been placed.'));
        $this->_redirect('checkout/cart');
        return true;
    }

    /**
     * Validate that the current request belongs to the active PayPal shortcut attempt.
     */
    private function _validateShortcutAttempt(Mage_Sales_Model_Quote $quote, string $orderId): void
    {
        if ($orderId === '') {
            Mage::throwException(Mage::helper('paypal')->__('PayPal order ID is required.'));
        }

        $storedOrderId = $this->_getShortcutState()->getOrderId($quote);
        if ($storedOrderId === '' || !hash_equals($storedOrderId, $orderId)) {
            Mage::throwException(Mage::helper('paypal')->__('PayPal checkout session has expired. Please restart PayPal checkout.'));
        }
    }

    /**
     * Validate PayPal order details against the quote reserved order id.
     *
     * @return array<string, mixed>
     */
    private function _assertPaypalOrderBelongsToQuote(Mage_Sales_Model_Quote $quote, string $responseBody): array
    {
        $details = json_decode($responseBody, true);
        if (!is_array($details)) {
            Mage::throwException(Mage::helper('paypal')->__('PayPal order details were not valid JSON.'));
        }

        $state = $this->_getShortcutState();
        $storedOrderId = $state->getOrderId($quote);

        $paypalOrderId = (string) ($details['id'] ?? '');
        if ($paypalOrderId === '' || !hash_equals($storedOrderId, $paypalOrderId)) {
            Mage::throwException(Mage::helper('paypal')->__('The PayPal order does not match this checkout session.'));
        }

        $reservedOrderId = $state->getReservedOrderId($quote);

        $unit = is_array($details['purchase_units'][0] ?? null) ? $details['purchase_units'][0] : [];
        $invoiceId = (string) ($unit['invoice_id'] ?? '');
        $referenceId = (string) ($unit['reference_id'] ?? '');
        if (
            $reservedOrderId === ''
            || $invoiceId === ''
            || $referenceId === ''
            || !hash_equals($reservedOrderId, $invoiceId)
            || !hash_equals($reservedOrderId, $referenceId)
        ) {
            Mage::throwException(Mage::helper('paypal')->__('The PayPal order does not match this quote.'));
        }

        $lockedCurrency = $state->getLockedCurrency($quote);

        $paypalCurrency = strtoupper((string) ($unit['amount']['currency_code'] ?? ''));
        $quoteCurrency = strtoupper($this->_getQuoteCurrencyCode($quote));
        if (
            $paypalCurrency === ''
            || $lockedCurrency === ''
            || !hash_equals(strtoupper($lockedCurrency), $paypalCurrency)
            || !hash_equals($quoteCurrency, $paypalCurrency)
        ) {
            Mage::throwException(
                Mage::helper('paypal')->__('The PayPal order currency does not match the current store currency.'),
            );
        }

        return $details;
    }

    /**
     * Ensure the PayPal order can still be patched before capture/authorization.
     *
     * PAYER_ACTION_REQUIRED is kept open: a buyer who cancelled the re-approval comes back to review and must be
     * able to place the order again, which sends them back to PayPal.
     *
     * @param array<string, mixed> $details
     */
    private function _assertPatchablePaypalStatus(array $details): void
    {
        $status = strtoupper((string) ($details['status'] ?? ''));
        if (!in_array($status, ['CREATED', 'APPROVED', 'PAYER_ACTION_REQUIRED'], true)) {
            Mage::throwException(Mage::helper('paypal')->__('This PayPal order can no longer be updated. Please restart PayPal checkout.'));
        }
    }

    /**
     * Send the quote's current amounts to PayPal, unless PayPal already holds the current total: patching an
     * approved order costs the buyer's approval again.
     *
     * @param  array<string, mixed> $details
     * @return bool                 true when PayPal held another amount and was patched
     */
    private function _patchStalePaypalAmount(Mage_Paypal_Model_Api $api, string $orderId, Mage_Sales_Model_Quote $quote, array $details): bool
    {
        if ($this->_paypalAmountMatchesQuote($details, $quote)) {
            return false;
        }

        $patch = $this->_buildPatch($quote);
        if (Mage::getSingleton('paypal/config')->isDebugEnabled()) {
            Mage::log(['order_id' => $orderId, 'patch' => $patch], null, 'paypal_patch.log', true);
        }

        $patchResponse = $api->patchOrder($orderId, $patch);
        if ($patchResponse instanceof ApiResponse && $patchResponse->isError()) {
            Mage::getSingleton('paypal/helper')->handleApiError($patchResponse, 'Unable to update PayPal order.');
        }

        return true;
    }

    /**
     * Is PayPal already holding the amount we are about to charge?
     *
     * @param array<string, mixed> $details
     */
    private function _paypalAmountMatchesQuote(array $details, Mage_Sales_Model_Quote $quote): bool
    {
        $unit = is_array($details['purchase_units'][0] ?? null) ? $details['purchase_units'][0] : [];
        $paypalAmount = (string) ($unit['amount']['value'] ?? '');
        if ($paypalAmount === '') {
            return false;
        }

        return hash_equals($this->_formatQuoteGrandTotal($quote), $paypalAmount);
    }

    /**
     * Ensure the buyer actually approved the PayPal order before it is charged.
     *
     * A CREATED order is patchable but not payable: capturing it makes PayPal reject the call with
     * PAYER_ACTION_REQUIRED, which surfaces to the shopper as an opaque "semantically incorrect"
     * error. Fail early with something they can act on instead. PAYER_ACTION_REQUIRED passes: the buyer approved
     * once and Placement sends them back to PayPal to approve the new total.
     *
     * @param array<string, mixed> $details
     */
    private function _assertApprovedForCapture(array $details): void
    {
        $status = strtoupper((string) ($details['status'] ?? ''));
        if (!in_array($status, ['APPROVED', 'PAYER_ACTION_REQUIRED'], true)) {
            Mage::throwException(
                Mage::helper('paypal')->__('Your PayPal payment was not approved. Please complete the PayPal checkout and try again.'),
            );
        }
    }

    /**
     * PayPal Smart Buttons do not return a shipping-method hint (the buyer selects shipping on the store-side review
     * page, not in PayPal's UI), so auto-selection falls back to the cheapest valid rate when no valid method is
     * pre-selected.
     */
    private function _prepareShippingRates(Mage_Sales_Model_Quote $quote): void
    {
        if ($quote->isVirtual()) {
            return;
        }

        $address = $quote->getShippingAddress();

        // First pass: collect totals so the shipping collector sees real items, weight and subtotal when it computes rates.
        $address->setCollectShippingRates(true);

        $quote->collectTotals();

        $validRates = $this->_getValidShippingRates($address);
        if ($validRates === []) {
            $address->setShippingMethod(null);
            $this->_getCheckoutSession()->addError(
                Mage::helper('paypal')->__('Sorry, no shipping quotes are available for this order at this time.'),
            );
            return;
        }

        $currentMethod = (string) $address->getShippingMethod();
        $needsAutoSelect = true;
        if ($currentMethod !== '') {
            $currentRate = $address->getShippingRateByCode($currentMethod);
            if ($currentRate instanceof Mage_Sales_Model_Quote_Address_Rate
                && in_array($currentRate->getErrorMessage(), [null, false, ''], true)
            ) {
                $needsAutoSelect = false;
            }
        }

        if ($needsAutoSelect) {
            usort($validRates, static function (
                Mage_Sales_Model_Quote_Address_Rate $left,
                Mage_Sales_Model_Quote_Address_Rate $right
            ): int {
                $leftPrice = (float) $left->getPrice();
                $rightPrice = (float) $right->getPrice();

                if ($leftPrice < $rightPrice) {
                    return -1;
                }

                if ($leftPrice > $rightPrice) {
                    return 1;
                }

                return strcmp((string) $left->getCode(), (string) $right->getCode());
            });

            $address->setShippingMethod($validRates[0]->getCode());
        }

        // Flag the next collectTotals() to re-run the shipping collector so it actually prices the selected method.
        // The collectTotals() above set the quote's totals-collected flag, which would short-circuit the caller's
        // final collectTotals() and leave shipping unpriced (method selected but total excludes it until the
        // shopper re-picks a rate) — clear it so the selected method is actually charged on first render.
        $address->setCollectShippingRates(true);
        $quote->setTotalsCollectedFlag(false);
    }

    /**
     * @return Mage_Sales_Model_Quote_Address_Rate[]
     */
    private function _getValidShippingRates(Mage_Sales_Model_Quote_Address $address): array
    {
        $validRates = [];
        foreach ($address->getGroupedAllShippingRates() as $rates) {
            foreach ($rates as $rate) {
                $rateErrorMessage = $rate->getErrorMessage();
                if (in_array($rateErrorMessage, [null, false, ''], true)) {
                    $validRates[] = $rate;
                }
            }
        }

        return $validRates;
    }

    /**
     * Check basic quote, item, stock, and zero-total state before charging.
     */
    private function _validateQuoteUsable(Mage_Sales_Model_Quote $quote): void
    {
        if ($quote->hasItems() === false) {
            Mage::throwException(Mage::helper('paypal')->__('Your shopping cart is empty.'));
        }

        foreach ($quote->getAllItems() as $item) {
            $hasError = $item->getHasError();
            if (!in_array($hasError, [null, false, 0, '0'], true)) {
                /** @var string $message */
                $message = $item->getMessage();
                Mage::throwException($message);
            }
        }

        $quoteHasError = $quote->getHasError();
        if (!in_array($quoteHasError, [null, false, 0, '0'], true)) {
            Mage::throwException(Mage::helper('paypal')->__('Unable to initialize Express Checkout.'));
        }

        Mage::getSingleton('paypal/helper')->validateQuoteForPayment($quote);
    }

    /**
     * Enforce the store minimum-order amount.
     */
    private function _validateMinimumAmount(Mage_Sales_Model_Quote $quote): void
    {
        if ($quote->validateMinimumAmount() === true) {
            return;
        }

        $configuredMessage = Mage::getStoreConfig('sales/minimum_order/error_message');
        $message = ($configuredMessage !== null && $configuredMessage !== '')
            ? (string) $configuredMessage
            : Mage::helper('checkout')->__('Subtotal must exceed minimum order amount');
        Mage::throwException((string) $message);
    }

    /**
     * Ensure physical quotes have a valid selected shipping method.
     */
    private function _validateShippingMethod(Mage_Sales_Model_Quote $quote): void
    {
        Mage::getSingleton('paypal/helper')->validateShippingMethodForQuote($quote);
    }

    /**
     * Build the PayPal PATCH operations for the final quote amount and items.
     *
     * @return array<int, array<string, mixed>>
     */
    private function _buildPatch(Mage_Sales_Model_Quote $quote): array
    {
        $referenceId = $this->_getShortcutState()->getReservedOrderId($quote);
        $purchaseUnit = Mage::getModel('paypal/order')->buildPurchaseUnit($quote, $referenceId);
        assert($purchaseUnit instanceof PurchaseUnitRequest);
        $pathPrefix = "/purchase_units/@reference_id=='" . str_replace("'", "\\'", $referenceId) . "'";

        $patch = [
            [
                'op' => 'replace',
                'path' => $pathPrefix . '/amount',
                'value' => $purchaseUnit->getAmount(),
            ],
        ];

        $items = $purchaseUnit->getItems();
        if (is_array($items) && $items !== []) {
            $patch[] = [
                'op' => 'replace',
                'path' => $pathPrefix . '/items',
                'value' => $items,
            ];
        }

        return $patch;
    }

    /**
     * Check whether the total submitted from the rendered review page is current.
     */
    private function _isPostedGrandTotalCurrent(Mage_Sales_Model_Quote $quote): bool
    {
        $postedTotal = trim((string) $this->getRequest()->getPost('quote_grand_total'));
        if ($postedTotal === '') {
            return false;
        }

        return hash_equals($this->_formatQuoteGrandTotal($quote), $postedTotal);
    }

    /**
     * Render the current totals block for AJAX updates.
     */
    private function _renderTotalsHtml(Mage_Sales_Model_Quote $quote): string
    {
        $this->loadLayout(false);
        $block = $this->getLayout()
            ->createBlock('checkout/cart_totals', 'paypal.express.review.totals.ajax');
        if (!$block instanceof Mage_Checkout_Block_Cart_Totals) {
            return '';
        }

        $block->setTemplate('checkout/cart/totals.phtml')
            ->setCustomQuote($quote);

        return $block->toHtml();
    }

    /**
     * Format the quote grand total in the PayPal currency precision.
     */
    private function _formatQuoteGrandTotal(Mage_Sales_Model_Quote $quote): string
    {
        return Mage::helper('paypal')->formatPrice((float) $quote->getGrandTotal(), $this->_getQuoteCurrencyCode($quote));
    }

    /**
     * Resolve quote currency.
     */
    private function _getQuoteCurrencyCode(Mage_Sales_Model_Quote $quote): string
    {
        $currency = $quote->getOrderCurrencyCode();
        if ($currency === null || $currency === '') {
            $currency = $quote->getQuoteCurrencyCode();
        }

        return (string) $currency;
    }

    /**
     * Validate checkout agreements submitted from the review form.
     */
    private function _validateCheckoutAgreements(): void
    {
        $requiredAgreements = Mage::helper('checkout')->getRequiredAgreementIds();
        if ($requiredAgreements === null || $requiredAgreements === []) {
            return;
        }

        $postedAgreementData = $this->getRequest()->getPost('agreement', []);
        $postedAgreements = is_array($postedAgreementData) ? array_keys($postedAgreementData) : [];
        if (array_diff($requiredAgreements, $postedAgreements) !== []) {
            Mage::throwException(
                Mage::helper('paypal')->__('Please agree to all the terms and conditions before placing the order.'),
            );
        }
    }

    /**
     * Return checkout quote object.
     */
    private function _getQuote(): Mage_Sales_Model_Quote
    {
        if ($this->_quote instanceof Mage_Sales_Model_Quote) {
            return $this->_quote;
        }

        $expressQuoteId = (int) $this->_getCheckoutSession()->getData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
        if ($expressQuoteId > 0) {
            /** @var Mage_Sales_Model_Quote $quote */
            $quote = Mage::getModel('sales/quote')->loadByIdWithoutStore($expressQuoteId);
            if ((int) $quote->getId() === $expressQuoteId) {
                $this->_quote = $quote;
                return $quote;
            }

            $this->_getCheckoutSession()->unsetData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
        }

        $this->_quote = $this->_getCheckoutSession()->getQuote();
        return $this->_quote;
    }

    /**
     * Retrieves the checkout session model.
     */
    private function _getCheckoutSession(): Mage_Checkout_Model_Session
    {
        return Mage::getSingleton('checkout/session');
    }

    private function _getShortcutState(): Mage_Paypal_Model_Express_ShortcutState
    {
        /** @var Mage_Paypal_Model_Express_ShortcutState $state */
        $state = Mage::getSingleton('paypal/express_shortcutState');
        return $state;
    }

    private function _getCurrencyLock(): Mage_Paypal_Model_Express_CurrencyLock
    {
        /** @var Mage_Paypal_Model_Express_CurrencyLock $lock */
        $lock = Mage::getSingleton('paypal/express_currencyLock');
        return $lock;
    }

    /**
     * Retrieves the PayPal model instance.
     */
    private function _getPaypal(): Mage_Paypal_Model_Paypal
    {
        if (!$this->_paypal instanceof Mage_Paypal_Model_Paypal) {
            $this->_paypal = Mage::getModel('paypal/paypal');
        }

        return $this->_paypal;
    }

    /**
     * Resolve the shortcut context.
     */
    private function _getShortcutContext(): string
    {
        $context = (string) $this->getRequest()->getParam('shortcut_context', self::SHORTCUT_CONTEXT_CART);

        return $context === self::SHORTCUT_CONTEXT_PRODUCT ? self::SHORTCUT_CONTEXT_PRODUCT : self::SHORTCUT_CONTEXT_CART;
    }

    /**
     * Redirect back to the current PayPal review page.
     */
    private function _redirectReview(string $orderId): void
    {
        $this->_redirect('paypal/express/review', ['token' => $orderId]);
    }

    /**
     * Send the buyer to PayPal's re-approval page for the updated total.
     *
     * Returns false when no payer-action link can be resolved so the caller can
     * fall back to the normal error path.
     */
    private function _redirectToPayerAction(string $orderId, ?Mage_Paypal_Model_Exception $captureException = null): bool
    {
        // The failed capture response itself carries the payer-action link — prefer it. Re-reading
        // the order right after the failure is racy: PayPal may not have flipped the order status
        // (and published the link) yet.
        $payerActionUrl = $this->_extractPayerActionUrl(
            $captureException instanceof Mage_Paypal_Model_Exception ? $captureException->getDebugData() : [],
        );

        if ($payerActionUrl === '') {
            try {
                $api = Mage::getSingleton('paypal/helper')->getApi()->setStore($this->_getQuote()->getStore());
                $response = $api->getOrderDetails($orderId);
                if (!$response->isError()) {
                    $details = json_decode((string) $response->getBody(), true);
                    $payerActionUrl = $this->_extractPayerActionUrl(is_array($details) ? $details : []);
                }
            } catch (Exception $exception) {
                Mage::logException($exception);
            }
        }

        if ($payerActionUrl === '') {
            return false;
        }

        // No session message here: the browser leaves for paypal.com immediately, so anything
        // added now would only surface after the buyer returns — out of context and misleading.
        // PayPal's own page presents the new total for confirmation; returnAction adds the
        // right-context message when the buyer lands back on review.
        $this->_redirectUrl($payerActionUrl);
        return true;
    }

    /**
     * Pull the payer-action link out of a PayPal response payload (error body or order details).
     *
     * @param array<string, mixed> $payload
     */
    private function _extractPayerActionUrl(array $payload): string
    {
        foreach ((array) ($payload['links'] ?? []) as $link) {
            if (!is_array($link) || ($link['rel'] ?? '') !== 'payer-action') {
                continue;
            }

            $href = $link['href'] ?? null;
            if (is_string($href) && Mage::getSingleton('paypal/config')->isPaypalCheckoutUrl($href)) {
                return $href;
            }
        }

        return '';
    }

    /**
     * Landing point for the buyer coming back from PayPal's re-approval page.
     * PayPal appends the order token; hand the buyer back to the review page.
     */
    public function returnAction(): void
    {
        $token = trim((string) $this->getRequest()->getParam('token'));
        $storedOrderId = $this->_getShortcutState()->getOrderId($this->_getQuote());
        if ($token === '' || $storedOrderId === '' || !hash_equals($storedOrderId, $token)) {
            $this->_getCheckoutSession()->addError(
                Mage::helper('paypal')->__('The PayPal order does not match this checkout session.'),
            );
            $this->_redirect('checkout/cart');
            return;
        }

        try {
            // The buyer may have changed the shipping address on PayPal's re-approval page.
            $totalChanged = $this->_importApprovedPaypalOrder($token);
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_getCheckoutSession()->addError(Mage::helper('paypal')->getBuyerErrorMessage($exception));
            $this->_redirect('checkout/cart');
            return;
        }

        if ($totalChanged) {
            // PayPal's page showed the amount it held before the import, so the buyer has not seen this total yet.
            $quote = $this->_getQuote();
            $this->_getCheckoutSession()->addNotice(
                Mage::helper('paypal')->__(
                    'The shipping address you chose on PayPal changed your order total to %s. Please review your order before you place it.',
                    Mage::getModel('directory/currency')->load($this->_getQuoteCurrencyCode($quote))->formatTxt((float) $quote->getGrandTotal()),
                ),
            );
        } else {
            $this->_getCheckoutSession()->addSuccess(
                Mage::helper('paypal')->__('Thank you — PayPal has confirmed your updated total. Review your order and click Place Order to finish.'),
            );
        }

        $this->_redirectReview($token);
    }

    /**
     * Landing point when the buyer cancels on PayPal's re-approval page.
     */
    public function cancelReturnAction(): void
    {
        $token = trim((string) $this->getRequest()->getParam('token'));
        $storedOrderId = $this->_getShortcutState()->getOrderId($this->_getQuote());
        if ($token === '' || $storedOrderId === '' || !hash_equals($storedOrderId, $token)) {
            $this->_redirect('checkout/cart');
            return;
        }

        $this->_getCheckoutSession()->addNotice(
            Mage::helper('paypal')->__('The PayPal confirmation was cancelled. You can review your order and try again.'),
        );
        $this->_redirectReview($token);
    }

    /**
     * Send JSON response.
     *
     * @param array<string, mixed> $data
     */
    private function _jsonResponse(array $data, int $statusCode = 200): void
    {
        $this->getResponse()
            ->setHttpResponseCode($statusCode)
            ->setHeader('Content-Type', self::CONTENT_TYPE_JSON)
            ->setBody(Mage::helper('core')->jsonEncode($data));
    }
}
