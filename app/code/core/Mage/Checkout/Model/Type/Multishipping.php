<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Checkout
 */
/**
 * Multishipping checkout model
 *
 * @package    Mage_Checkout
 *
 * @method $this setCollectRatesFlag(bool $value)
 * @method $this setCustomerAddressId(int $getCustomerAddressId)
 * @method $this setProductOptions(array $getOrderOptions)
 */
class Mage_Checkout_Model_Type_Multishipping extends Mage_Checkout_Model_Type_Abstract
{
    /**
     * Quote shipping addresses items cache
     *
     * @var array
     */
    protected $_quoteShippingAddressesItems;

    public function __construct()
    {
        parent::__construct();
        $this->_init();
    }

    /**
     * Initialize multishipping checkout.
     * Split virtual/not virtual items between default billing/shipping addresses
     *
     * @return $this
     */
    protected function _init()
    {
        /**
         * reset quote shipping addresses and items
         */
        $quote = $this->getQuote();
        if (!$this->getCustomer()->getId()) {
            return $this;
        }

        if ($this->getCheckoutSession()->getCheckoutState() === Mage_Checkout_Model_Session::CHECKOUT_STATE_BEGIN) {
            $this->getCheckoutSession()->setCheckoutState(true);
            /**
             * Remove all addresses
             */
            $addresses  = $quote->getAllAddresses();
            foreach ($addresses as $address) {
                $quote->removeAddress($address->getId());
            }

            if ($defaultShipping = $this->getCustomerDefaultShippingAddress()) {
                $quote->getShippingAddress()->importCustomerAddress($defaultShipping);

                foreach ($this->getQuoteItems() as $item) {
                    /**
                     * Items with parent id we add in importQuoteItem method.
                     * Skip virtual items
                     */
                    if ($item->getParentItemId()) {
                        continue;
                    }

                    if ($item->getProduct()->getIsVirtual()) {
                        continue;
                    }

                    $quote->getShippingAddress()->addItem($item);
                }
            }

            if ($this->getCustomerDefaultBillingAddress()) {
                $quote->getBillingAddress()
                    ->importCustomerAddress($this->getCustomerDefaultBillingAddress());
                foreach ($this->getQuoteItems() as $item) {
                    if ($item->getParentItemId()) {
                        continue;
                    }

                    if ($item->getProduct()->getIsVirtual()) {
                        $quote->getBillingAddress()->addItem($item);
                    }
                }
            }

            $this->save();
        }

        return $this;
    }

    /**
     * Get quote items assigned to different quote addresses populated per item qty.
     * Based on result array we can display each item separately
     *
     * @return array
     */
    public function getQuoteShippingAddressesItems()
    {
        if ($this->_quoteShippingAddressesItems !== null) {
            return $this->_quoteShippingAddressesItems;
        }

        $items = [];
        $addresses  = $this->getQuote()->getAllAddresses();
        foreach ($addresses as $address) {
            foreach ($address->getAllItems() as $item) {
                if ($item->getParentItemId()) {
                    continue;
                }

                if ($item->getProduct()->getIsVirtual()) {
                    $items[] = $item;
                    continue;
                }

                if ($item->getQty() > 1) {
                    for ($i = 0, $n = $item->getQty(); $i < $n; $i++) {
                        $addressItem = $i === 0 ? $item : clone $item;

                        $addressItem->setQty(1)
                            ->setCustomerAddressId($address->getCustomerAddressId())
                            // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                            ->save();
                        $items[] = $addressItem;
                    }
                } else {
                    $item->setCustomerAddressId($address->getCustomerAddressId());
                    $items[] = $item;
                }
            }
        }

        $this->_quoteShippingAddressesItems = $items;
        return $items;
    }

    /**
     * Remove item from address
     *
     * @param  int   $addressId
     * @param  int   $itemId
     * @return $this
     */
    public function removeAddressItem($addressId, $itemId)
    {
        $address = $this->getQuote()->getAddressById($addressId);
        /** @var Mage_Sales_Model_Quote_Address $address */
        if ($address) {
            $item = $address->getValidItemById($itemId);
            if ($item) {
                if ($item->getQty() > 1 && !$item->getProduct()->getIsVirtual()) {
                    $item->setQty($item->getQty() - 1);
                } else {
                    $address->removeItem($item->getId());
                }

                /**
                 * Require shipping rate recollect
                 */
                $address->setCollectShippingRates((bool) $this->getCollectRatesFlag());

                if (count($address->getAllItems()) === 0) {
                    $address->isDeleted(true);
                }

                if ($quoteItem = $this->getQuote()->getItemById($item->getQuoteItemId())) {
                    $newItemQty = $quoteItem->getQty() - 1;
                    if ($newItemQty > 0 && !$item->getProduct()->getIsVirtual()) {
                        $quoteItem->setQty($quoteItem->getQty() - 1);
                    } else {
                        $this->getQuote()->removeItem($quoteItem->getId());
                    }
                }

                $this->save();
            }
        }

        return $this;
    }

    /**
     * Assign quote items to addresses and specify items qty
     *
     * array structure:
     * array(
     *      $quoteItemId => array(
     *          'qty'       => $qty,
     *          'address'   => $customerAddressId
     *      )
     * )
     *
     * Every row is validated before the quote is changed, so a refused request leaves the quote as it was.
     *
     * @param  array               $info
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function setShippingItemsInformation($info)
    {
        if (is_array($info)) {
            $rows = $this->_prepareShippingItemsInformation($info);
            $allQty = 0;
            $itemsInfo = [];
            foreach ($rows as [$quoteItemId, $data]) {
                $allQty += $data['qty'];
                $itemsInfo[$quoteItemId] = $data;
            }

            $maxQty = Mage::getStoreConfigAsInt('shipping/option/checkout_multiple_maximum_qty');
            if ($allQty > $maxQty) {
                Mage::throwException(Mage::helper('checkout')->__('Maximum qty allowed for Shipping to multiple addresses is %s', $maxQty));
            }

            $quote = $this->getQuote();
            $addresses  = $quote->getAllShippingAddresses();
            foreach ($addresses as $address) {
                $quote->removeAddress($address->getId());
            }

            foreach ($rows as [$quoteItemId, $data]) {
                $this->_addShippingItem($quoteItemId, $data);
            }

            /**
             * Delete all not virtual quote items which are not added to shipping address
             * MultishippingQty should be defined for each quote item when it processed with _addShippingItem
             */
            foreach ($quote->getAllItems() as $item) {
                if (!$item->getProduct()->getIsVirtual()
                    && !$item->getParentItem()
                    && !$item->getMultishippingQty()
                ) {
                    $quote->removeItem($item->getId());
                }
            }

            if ($billingAddress = $quote->getBillingAddress()) {
                $quote->removeAddress($billingAddress->getId());
            }

            if ($customerDefaultBilling = $this->getCustomerDefaultBillingAddress()) {
                $quote->getBillingAddress()->importCustomerAddress($customerDefaultBilling);
            }

            foreach ($quote->getAllItems() as $item) {
                if (!$item->getProduct()->getIsVirtual()) {
                    continue;
                }

                if (isset($itemsInfo[$item->getId()]['qty'])) {
                    if ($qty = (int) $itemsInfo[$item->getId()]['qty']) {
                        $item->setQty($qty);
                        $quote->getBillingAddress()->addItem($item);
                    } else {
                        $item->setQty(0);
                        $quote->removeItem($item->getId());
                    }
                }
            }

            // nothing has been saved yet: a mismatch leaves the stored quote unchanged
            $this->_validateShippingItemsQty(false);
            $this->save();
            Mage::dispatchEvent('checkout_type_multishipping_set_shipping_items', ['quote' => $quote]);
        }

        return $this;
    }

    /**
     * Validate the posted rows of setShippingItemsInformation() before any of them changes the quote
     *
     * Each row must have a whole, non-negative quantity. A shipped (not virtual) item with a quantity must name
     * one of the customer's own addresses. Rows can name only the cart lines the customer sees: the items of a
     * bundle or configurable product follow their parent. Rows of items no longer in the cart are skipped.
     *
     * @param  array<int|string, mixed>                                   $info
     * @return list<array{0: int, 1: array{qty: int, address: null|int}}>
     * @throws Mage_Core_Exception
     */
    protected function _prepareShippingItemsInformation($info)
    {
        $rows = [];
        $addressIds = [];
        foreach ($info as $itemData) {
            if (!is_array($itemData)) {
                Mage::throwException(Mage::helper('checkout')->__('Please check shipping address information.'));
            }

            foreach ($itemData as $quoteItemId => $data) {
                if (!is_array($data)) {
                    Mage::throwException(Mage::helper('checkout')->__('Please check shipping address information.'));
                }

                $qty = $this->_getShippingItemQty($data);
                $quoteItem = $this->getQuote()->getItemById($quoteItemId);
                if ($quoteItem === null || $quoteItem->isDeleted()) {
                    continue;
                }

                if ($this->_isChildItem($quoteItem)) {
                    Mage::throwException(Mage::helper('checkout')->__('Please check shipping address information.'));
                }

                $addressId = null;
                if (!$quoteItem->getProduct()->getIsVirtual() && $qty > 0) {
                    $addressId = $this->_getShippingItemAddressId($data);
                    if ($addressId === null) {
                        Mage::throwException(Mage::helper('checkout')->__('Please check shipping address information.'));
                    }

                    $addressIds[$addressId] = true;
                }

                $rows[] = [(int) $quoteItemId, ['qty' => $qty, 'address' => $addressId]];
            }
        }

        foreach (array_keys($addressIds) as $addressId) {
            if ($this->getCustomer()->getAddressById($addressId)->getId() === null) {
                Mage::throwException(Mage::helper('checkout')->__('Please check shipping address information.'));
            }
        }

        return $rows;
    }

    /**
     * Get the quantity of a posted shipping row: a whole number of at least 0, or 1 when none is posted
     *
     * @param  array<string, mixed> $data array('qty'=>$qty, 'address'=>$customerAddressId)
     * @throws Mage_Core_Exception
     */
    protected function _getShippingItemQty($data): int
    {
        if (!isset($data['qty'])) {
            return 1;
        }

        $qty = $data['qty'];
        if (is_string($qty)) {
            $qty = trim($qty);
            // an emptied quantity field removes the item, as before
            if ($qty === '') {
                return 0;
            }
        }

        if ((!is_int($qty) && !is_string($qty)) || !is_numeric($qty)) {
            Mage::throwException(Mage::helper('checkout')->__('Please specify a valid quantity for each item.'));
        }

        // stored quantities have four decimals ("2.0000")
        $value = (float) $qty;
        if ($value < 0 || $value > PHP_INT_MAX || floor($value) !== $value) {
            Mage::throwException(Mage::helper('checkout')->__('Please specify a valid quantity for each item.'));
        }

        return (int) $value;
    }

    /**
     * Get the customer address id of a posted shipping row, or null if it does not name one
     *
     * @param array<string, mixed> $data array('qty'=>$qty, 'address'=>$customerAddressId)
     */
    protected function _getShippingItemAddressId($data): ?int
    {
        $addressId = $data['address'] ?? null;
        if (is_int($addressId) && $addressId > 0) {
            return $addressId;
        }

        if (is_string($addressId) && ctype_digit($addressId) && (int) $addressId > 0) {
            return (int) $addressId;
        }

        return null;
    }

    /**
     * Check that the quantity of every shipped cart line equals the quantity assigned to shipping addresses
     *
     * Items are priced, and stock is reduced, by the cart line quantity, while the orders contain the quantities
     * of the address items.
     *
     * @param  bool                                        $beforeOrder whether the orders are about to be created
     * @return $this
     * @throws Mage_Checkout_Exception|Mage_Core_Exception
     */
    protected function _validateShippingItemsQty($beforeOrder = true)
    {
        $quote = $this->getQuote();
        $assignedQty = [];
        foreach ($quote->getAllShippingAddresses() as $address) {
            // the address items themselves: getAllItems() is cached, and falls back to the quote items
            foreach ($address->getItemsCollection() as $addressItem) {
                if ($addressItem->isDeleted() || $this->_isChildItem($addressItem)) {
                    continue;
                }

                $quoteItemId = (int) $addressItem->getQuoteItemId();
                $assignedQty[$quoteItemId] = ($assignedQty[$quoteItemId] ?? 0) + (float) $addressItem->getQty();
            }
        }

        foreach ($quote->getAllVisibleItems() as $item) {
            // a child added in this request has its parent, but no parent id yet
            if ($this->_isChildItem($item) || $item->getProduct()->getIsVirtual()) {
                continue;
            }

            if (abs((float) $item->getQty() - ($assignedQty[(int) $item->getId()] ?? 0)) > 0.0001) {
                $message = Mage::helper('checkout')->__('The quantities assigned to shipping addresses do not match the quantities in your cart. Please check them and try again.');
                if ($beforeOrder) {
                    // restart the checkout from the cart
                    throw new Mage_Checkout_Exception($message);
                }

                Mage::throwException($message);
            }
        }

        return $this;
    }

    /**
     * Check whether a quote or address item belongs to a parent item (bundle, configurable product)
     */
    protected function _isChildItem(Mage_Sales_Model_Quote_Item_Abstract $item): bool
    {
        return $item->getParentItem() instanceof Mage_Sales_Model_Quote_Item_Abstract || (int) $item->getParentItemId() > 0;
    }

    /**
     * Add quote item to specific shipping address based on customer address id
     *
     * @param  int                 $quoteItemId
     * @param  array               $data        array('qty'=>$qty, 'address'=>$customerAddressId)
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _addShippingItem($quoteItemId, $data)
    {
        $qty       = $this->_getShippingItemQty($data);
        $addressId = $data['address'] ?? false;
        $quoteItem = $this->getQuote()->getItemById($quoteItemId);

        if ($addressId && $quoteItem) {
            /**
             * Skip item processing if qty 0
             */
            if ($qty === 0) {
                return $this;
            }

            // a bundle or configurable item follows its parent
            if ($this->_isChildItem($quoteItem)) {
                Mage::throwException(Mage::helper('checkout')->__('Please check shipping address information.'));
            }

            // the quantity counts only once the address is known to be the customer's
            $address = $this->getCustomer()->getAddressById($addressId);
            if ($address->getId() === null) {
                Mage::throwException(Mage::helper('checkout')->__('Please check shipping address information.'));
            }

            $customerAddressId = (int) $address->getId();
            $quoteItem->setMultishippingQty((int) $quoteItem->getMultishippingQty() + $qty);
            $quoteItem->setQty($quoteItem->getMultishippingQty());
            if (!$this->getQuote()->getShippingAddressByCustomerAddressId($customerAddressId)) {
                $quoteAddress = Mage::getModel('sales/quote_address')->importCustomerAddress($address);
                $this->getQuote()->addShippingAddress($quoteAddress);
                if ($couponCode = $this->getCheckoutSession()->getCartCouponCode()) {
                    $this->getQuote()->setCouponCode($couponCode);
                }
            }

            $quoteAddress = $this->getQuote()->getShippingAddressByCustomerAddressId($customerAddressId);
            if ($quoteAddressItem = $quoteAddress->getItemByQuoteItemId($quoteItemId)) {
                $quoteAddressItem->setQty((int) ($quoteAddressItem->getQty() + $qty));
            } else {
                $quoteAddress->addItem($quoteItem, $qty);
            }

            /**
             * Require shipping rate recollect
             */
            $quoteAddress->setCollectShippingRates((bool) $this->getCollectRatesFlag());
        }

        return $this;
    }

    /**
     * Reimport customer address info to quote shipping address
     *
     * @param  int   $addressId customer address id
     * @return $this
     */
    public function updateQuoteCustomerShippingAddress($addressId)
    {
        if ($address = $this->getCustomer()->getAddressById($addressId)) {
            $this->getQuote()->getShippingAddressByCustomerAddressId($addressId)
                ->setCollectShippingRates(true)
                ->importCustomerAddress($address)
                ->collectTotals();
            $this->getQuote()->save();
        }

        return $this;
    }

    /**
     * Reimport customer billing address to quote
     *
     * @param  int   $addressId customer address id
     * @return $this
     */
    public function setQuoteCustomerBillingAddress($addressId)
    {
        if ($address = $this->getCustomer()->getAddressById($addressId)) {
            $this->getQuote()->getBillingAddress($addressId)
                ->importCustomerAddress($address)
                ->collectTotals();
            $this->getQuote()->collectTotals()->save();
        }

        return $this;
    }

    /**
     * Assign shipping methods to addresses
     *
     * @param  array $methods
     * @return $this
     */
    public function setShippingMethods($methods)
    {
        if (!is_array($methods)) {
            $methods = [];
        }

        $addresses = $this->getQuote()->getAllShippingAddresses();
        foreach ($addresses as $address) {
            if (isset($methods[$address->getId()])) {
                $method = $methods[$address->getId()];
                // only a method offered for this address; a carrier error row is listed but not offered
                if ($address->getSelectableShippingRateByCode($method) === false) {
                    Mage::throwException(Mage::helper('checkout')->__('Invalid shipping method.'));
                }

                $address->setShippingMethod($method);
            } elseif (!$address->getShippingMethod()) {
                Mage::throwException(Mage::helper('checkout')->__('Please select shipping methods for all addresses'));
            }
        }

        $this->save();
        return $this;
    }

    /**
     * Set payment method info to quote payment
     *
     * @param  array $payment
     * @return $this
     */
    public function setPaymentMethod($payment)
    {
        if (!isset($payment['method'])) {
            Mage::throwException(Mage::helper('checkout')->__('Payment method is not defined'));
        }

        $quote = $this->getQuote();
        $quote->getPayment()->importData($payment);
        // shipping totals may be affected by payment method
        if (!$quote->isVirtual() && $quote->getShippingAddress()) {
            $quote->getShippingAddress()->setCollectShippingRates(true);
            $quote->setTotalsCollectedFlag(false)->collectTotals();
        }

        $quote->save();
        return $this;
    }

    /**
     * Prepare order based on quote address
     *
     * @return Mage_Sales_Model_Order
     * @throws Mage_Checkout_Exception
     */
    protected function _prepareOrder(Mage_Sales_Model_Quote_Address $address)
    {
        $quote = $this->getQuote();
        $quote->unsReservedOrderId();
        $quote->reserveOrderId();
        $quote->collectTotals();

        $convertQuote = Mage::getSingleton('sales/convert_quote');
        $order = $convertQuote->addressToOrder($address);
        $order->setQuote($quote);
        $order->setBillingAddress(
            $convertQuote->addressToOrderAddress($quote->getBillingAddress()),
        );

        if ($address->getAddressType() == 'billing') {
            $order->setIsVirtual(1);
        } else {
            $order->setShippingAddress($convertQuote->addressToOrderAddress($address));
        }

        $order->setPayment($convertQuote->paymentToOrderPayment($quote->getPayment()));
        if (Mage::app()->getStore()->roundPrice($address->getGrandTotal()) == 0) {
            $order->getPayment()->setMethod('free');
        }

        // The quote's items_qty, copied to total_qty_ordered above, counts every address of the quote
        $totalQtyOrdered = 0.0;
        foreach ($address->getAllItems() as $item) {
            $_quoteItem = $item->getQuoteItem();
            if (!$_quoteItem) {
                throw new Mage_Checkout_Exception(Mage::helper('checkout')->__('Item not found or already ordered'));
            }

            $item->setProductType($_quoteItem->getProductType())
                ->setProductOptions(
                    $_quoteItem->getProduct()->getTypeInstance(true)->getOrderOptions($_quoteItem->getProduct()),
                );
            $orderItem = $convertQuote->itemToOrderItem($item);
            if ($item->getParentItem()) {
                $orderItem->setParentItem($order->getItemByQuoteItemId($item->getParentItem()->getId()));
            } else {
                $totalQtyOrdered += (float) $orderItem->getQtyOrdered();
            }

            $order->addItem($orderItem);
        }

        $order->setTotalQtyOrdered($totalQtyOrdered);

        return $order;
    }

    /**
     * Validate quote data
     *
     * @return $this
     */
    protected function _validate()
    {
        $quote = $this->getQuote();
        if (!$quote->getIsMultiShipping()) {
            Mage::throwException(Mage::helper('checkout')->__('Invalid checkout type.'));
        }

        $this->_validateShippingItemsQty();

        $paymentMethod = $quote->getPayment()->getMethodInstance();
        if (!empty($paymentMethod) && !$paymentMethod->isAvailable($quote)) {
            Mage::throwException(Mage::helper('checkout')->__('Please specify payment method.'));
        }

        // checked when the payment method is chosen, but the cart can change afterwards
        Mage::getModel('sales/service_quote', $quote)->validatePaymentMethodTotal();

        $addresses = $quote->getAllShippingAddresses();
        foreach ($addresses as $address) {
            $addressValidation = $address->validate();
            if ($addressValidation !== true) {
                Mage::throwException(Mage::helper('checkout')->__('Please check shipping addresses information.'));
            }

            $method = $address->getShippingMethod();
            $rate  = $address->getSelectableShippingRateByCode($method);
            if (!$method || !$rate) {
                Mage::throwException(Mage::helper('checkout')->__('Please specify shipping methods for all addresses.'));
            }
        }

        $addressValidation = $quote->getBillingAddress()->validate();
        if ($addressValidation !== true) {
            Mage::throwException(Mage::helper('checkout')->__('Please check billing address information.'));
        }

        return $this;
    }

    /**
     * Create orders per each quote address
     *
     * @return $this
     */
    public function createOrders()
    {
        $orderIds = [];
        // request the shipping rates again: refuse the orders if a method is no longer offered or its price changed
        Mage::getModel('sales/service_quote', $this->getQuote())->revalidateShippingRates();
        $this->_validate();
        $shippingAddresses = $this->getQuote()->getAllShippingAddresses();
        $orders = [];

        if ($this->getQuote()->hasVirtualItems()) {
            $shippingAddresses[] = $this->getQuote()->getBillingAddress();
        }

        try {
            foreach ($shippingAddresses as $address) {
                $order = $this->_prepareOrder($address);

                $orders[] = $order;
                Mage::dispatchEvent(
                    'checkout_type_multishipping_create_orders_single',
                    ['order' => $order, 'address' => $address],
                );
            }

            foreach ($orders as $order) {
                $order->place();
                // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                $order->save();
                if ($order->getCanSendNewEmailFlag()) {
                    $order->queueNewOrderEmail();
                }

                $orderIds[$order->getId()] = $order->getIncrementId();
            }

            Mage::getSingleton('core/session')->setOrderIds($orderIds);
            Mage::getSingleton('checkout/session')->setLastQuoteId($this->getQuote()->getId());

            $this->getQuote()
                ->setIsActive(false)
                ->save();

            Mage::dispatchEvent('checkout_submit_all_after', ['orders' => $orders, 'quote' => $this->getQuote()]);

            return $this;
        } catch (Exception $exception) {
            Mage::dispatchEvent('checkout_multishipping_refund_all', ['orders' => $orders]);
            throw $exception;
        }
    }

    /**
     * Collect quote totals and save quote object
     *
     * @return $this
     */
    public function save()
    {
        $this->getQuote()->collectTotals()
            ->save();
        return $this;
    }

    /**
     * Specify BEGIN state in checkout session whot allow reinit multishipping checkout
     *
     * @return $this
     */
    public function reset()
    {
        $this->getCheckoutSession()->setCheckoutState(Mage_Checkout_Model_Session::CHECKOUT_STATE_BEGIN);
        return $this;
    }

    /**
     * Check if quote amount is allowed for multishipping checkout
     *
     * @return bool
     */
    public function validateMinimumAmount()
    {
        return !(Mage::getStoreConfigFlag('sales/minimum_order/active')
            && Mage::getStoreConfigFlag('sales/minimum_order/multi_address')
            && !$this->getQuote()->validateMinimumAmount());
    }

    /**
     * Get notification message for case when multishipping checkout is not allowed
     *
     * @return string
     */
    public function getMinimumAmountDescription()
    {
        $descr = Mage::getStoreConfig('sales/minimum_order/multi_address_description');
        if (empty($descr)) {
            return Mage::getStoreConfig('sales/minimum_order/description');
        }

        return $descr;
    }

    /**
     * Error message for a cart below the Minimum Order Amount in the multishipping checkout
     *
     * The multishipping error message, or else the one of the Minimum Order Amount, or a default one.
     *
     * @return string
     */
    public function getMinimumAmountError()
    {
        $error = (string) Mage::getStoreConfig('sales/minimum_order/multi_address_error_message');
        if ($error === '') {
            return Mage::helper('checkout')->getMinimumAmountError();
        }

        return $error;
    }

    /**
     * Function is deprecated. Moved into helper.
     *
     * Check if multishipping checkout is available.
     * There should be a valid quote in checkout session. If not, only the config value will be returned.
     *
     * @return bool
     */
    public function isCheckoutAvailable()
    {
        return Mage::helper('checkout')->isMultishippingCheckoutAvailable();
    }

    /**
     * Get order IDs created during checkout
     *
     * @param  bool  $asAssoc
     * @return array
     */
    public function getOrderIds($asAssoc = false)
    {
        $idsAssoc = Mage::getSingleton('core/session')->getOrderIds();
        return $asAssoc ? $idsAssoc : array_keys($idsAssoc);
    }
    /**
     * @return bool|null
     */
    public function getCollectRatesFlag()
    {
        return $this->getDataByKey('collect_rates_flag');
    }
}
