<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

use Monolog\Level;

/**
 * Order create model
 *
 * @package    Mage_Adminhtml
 *
 * @method int getSendConfirmation()
 */
class Mage_Adminhtml_Model_Sales_Order_Create extends Varien_Object implements Mage_Checkout_Model_Cart_Interface
{
    /**
     * Config path of the posted keys that extensions add to the lists below, one child node per key, e.g.
     * <adminhtml><sales><order><create><post_data><comment><my_field/></comment></post_data></create></order></sales></adminhtml>
     *
     * @see self::getPostDataKeys()
     */
    public const XML_PATH_POST_DATA_KEYS = 'adminhtml/sales/order/create/post_data';

    /**
     * Keys of the posted order data that importPostData() accepts: the fields of the order create form
     */
    public const POST_DATA_ORDER_KEYS = [
        'account', 'comment', 'billing_address', 'shipping_address', 'shipping_method', 'payment_method',
        'coupon', 'send_confirmation', 'currency', 'has_shipping',
    ];

    /**
     * Keys of the posted order comment that importPostData() copies onto the quote
     */
    public const POST_DATA_COMMENT_KEYS = ['customer_note', 'customer_note_notify'];

    /**
     * Keys of a posted address that are not customer address form attributes
     *
     * The attributes of the adminhtml_customer_address form are accepted as well.
     */
    public const POST_DATA_ADDRESS_KEYS = ['customer_address_id', 'save_in_address_book'];

    /**
     * Payment method checks that a method used for an admin order must pass
     *
     * The posted payment data is imported with these checks, and the method the order is placed with is checked
     * with them again before the order is created.
     */
    public const PAYMENT_METHOD_CHECKS = Mage_Payment_Model_Method_Abstract::CHECK_USE_INTERNAL
        | Mage_Payment_Model_Method_Abstract::CHECK_USE_FOR_COUNTRY
        | Mage_Payment_Model_Method_Abstract::CHECK_USE_FOR_CURRENCY
        | Mage_Payment_Model_Method_Abstract::CHECK_ORDER_TOTAL_MIN_MAX
        | Mage_Payment_Model_Method_Abstract::CHECK_ZERO_TOTAL;

    /**
     * Quote session object
     *
     * @var Mage_Adminhtml_Model_Session_Quote
     */
    protected $_session;

    /**
     * Quote customer wishlist model object
     *
     * @var null|false|Mage_Wishlist_Model_Wishlist
     */
    protected $_wishlist;

    /**
     * Sales Quote instance
     *
     * @var null|Mage_Sales_Model_Quote
     */
    protected $_cart;

    /**
     * Catalog Compare List instance
     *
     * @var null|false|Mage_Catalog_Model_Product_Compare_List
     */
    protected $_compareList;

    /**
     * Re-collect quote flag
     *
     * @var bool
     */
    protected $_needCollect;

    /**
     * Re-collect cart flag
     *
     * @var bool
     */
    protected $_needCollectCart = false;

    /**
     * Collect (import) data and validate it flag
     *
     * @var bool
     */
    protected $_isValidate              = false;

    /**
     * Customer instance
     *
     * @var Mage_Customer_Model_Customer
     */
    protected $_customer;

    /**
     * Customer Address Form instance
     *
     * @var null|Mage_Customer_Model_Form
     */
    protected $_customerAddressForm;

    /**
     * Customer Form instance
     *
     * @var null|Mage_Customer_Model_Form
     */
    protected $_customerForm;

    /**
     * Array of validate errors
     *
     * @var array
     */
    protected $_errors = [];

    /**
     * Quote associated with the model
     *
     * @var Mage_Sales_Model_Quote
     */
    protected $_quote;

    public function __construct()
    {
        $this->_session = Mage::getSingleton('adminhtml/session_quote');
    }

    /**
     * Set validate data in import data flag
     *
     * @param  bool  $flag
     * @return $this
     */
    public function setIsValidate($flag)
    {
        $this->_isValidate = (bool) $flag;
        return $this;
    }

    /**
     * Return is validate data in import flag
     *
     * @return bool
     */
    public function getIsValidate()
    {
        return $this->_isValidate;
    }

    /**
     * Retrieve quote item
     *
     * @param  int|Mage_Sales_Model_Quote_Item   $item
     * @return false|Mage_Sales_Model_Quote_Item
     */
    protected function _getQuoteItem($item)
    {
        if ($item instanceof Mage_Sales_Model_Quote_Item) {
            return $item;
        }

        if (is_numeric($item)) {
            return $this->getSession()->getQuote()->getItemById($item);
        }

        return false;
    }

    /**
     * Initialize data for price rules
     *
     * @return $this
     */
    public function initRuleData()
    {
        Mage::register('rule_data', new Varien_Object([
            'store_id'  => $this->_session->getStore()->getId(),
            'website_id'  => $this->_session->getStore()->getWebsiteId(),
            'customer_group_id' => $this->getCustomerGroupId(),
        ]));
        return $this;
    }

    /**
     * Set collect totals flag for quote
     *
     * @param  bool  $flag
     * @return $this
     */
    public function setRecollect($flag)
    {
        $this->_needCollect = $flag;
        return $this;
    }

    /**
     * Recollect totals for customer cart.
     * Set recollect totals flag for quote
     *
     * @return $this
     */
    public function recollectCart()
    {
        if ($this->_needCollectCart === true) {
            $this->getCustomerCart()
                ->collectTotals()
                ->save();
        }

        $this->setRecollect(true);
        return $this;
    }

    /**
     * Quote saving
     *
     * @return $this
     */
    public function saveQuote()
    {
        if (!$this->getQuote()->getId()) {
            return $this;
        }

        if ($this->_needCollect) {
            $this->getQuote()->collectTotals();
        }

        $this->getQuote()->save();
        return $this;
    }

    /**
     * Retrieve session model object of quote
     *
     * @return Mage_Adminhtml_Model_Session_Quote
     */
    public function getSession()
    {
        return $this->_session;
    }

    /**
     * Retrieve quote object model
     *
     * @return Mage_Sales_Model_Quote
     */
    public function getQuote()
    {
        if (!$this->_quote) {
            $this->_quote = $this->getSession()->getQuote();
        }

        return $this->_quote;
    }

    /**
     * Set quote object
     *
     * @return $this
     */
    public function setQuote(Mage_Sales_Model_Quote $quote)
    {
        $this->_quote = $quote;
        return $this;
    }

    /**
     * Initialize creation data from existing order
     *
     * @return $this
     */
    public function initFromOrder(Mage_Sales_Model_Order $order)
    {
        $session = $this->getSession();
        if (!$order->getReordered()) {
            $session->setOrderId($order->getId());
        } else {
            $session->setReordered($order->getId());
        }

        /**
         * Check if we edit guest order
         */
        $session->setCurrencyId($order->getOrderCurrencyCode());
        if ($order->getCustomerId()) {
            $session->setCustomerId($order->getCustomerId());
        } else {
            $session->setCustomerId(false);
            $session->setCustomerGroupId(Mage_Customer_Model_Group::NOT_LOGGED_IN_ID);
            $session->setCustomerIsGuest(true);
        }

        $session->setStoreId($order->getStoreId());

        //Notify other modules about the session quote
        Mage::dispatchEvent(
            'init_from_order_session_quote_initialized',
            ['session_quote' => $session],
        );

        /**
         * Initialize catalog rule data with new session values
         */
        $this->initRuleData();

        $itemsCollection = $order->getItemsCollection(
            array_keys(Mage::getConfig()->getNode('adminhtml/sales/order/create/available_product_types')->asArray()),
            true,
        );

        foreach ($itemsCollection as $orderItem) {
            /** @var Mage_Sales_Model_Order_Item $orderItem */
            if (!$orderItem->getParentItem()) {
                if ($order->getReordered()) {
                    $qty = $orderItem->getQtyOrdered();
                } else {
                    $qty = $orderItem->getQtyOrdered() - $orderItem->getQtyShipped() - $orderItem->getQtyInvoiced();
                }

                if ($qty > 0) {
                    $item = $this->initFromOrderItem($orderItem, $qty);
                    if (is_string($item)) {
                        Mage::throwException($item);
                    }
                }
            }
        }

        $orderShippingAddress = $order->getShippingAddress();
        if ($orderShippingAddress) {
            $addressDiff = array_diff_assoc($orderShippingAddress->getData(), $order->getBillingAddress()->getData());
            unset($addressDiff['address_type'], $addressDiff['entity_id']);
            $orderShippingAddress->setSameAsBilling($addressDiff === []);
        }

        $this->_initBillingAddressFromOrder($order);
        $this->_initShippingAddressFromOrder($order);

        $quote = $this->getQuote();
        if (!$quote->isVirtual() && $this->getShippingAddress()->getSameAsBilling()) {
            $this->setShippingAsBilling(1);
        }

        $this->setShippingMethod($order->getShippingMethod());
        $quote->getShippingAddress()->setShippingDescription($order->getShippingDescription());

        // The quote payment creates its own method instance, the order payment's instance works on the order payment
        $quote->getPayment()->addData(array_diff_key($order->getPayment()->getData(), ['method_instance' => true]));

        $orderCouponCode = $order->getCouponCode();
        if ($orderCouponCode) {
            $quote->setCouponCode($orderCouponCode);
        }

        if ($quote->getCouponCode()) {
            $quote->collectTotals();
        }

        Mage::helper('core')->copyFieldset(
            'sales_copy_order',
            'to_edit',
            $order,
            $quote,
        );

        Mage::dispatchEvent('sales_convert_order_to_quote', [
            'order' => $order,
            'quote' => $quote,
        ]);

        if (!$order->getCustomerId()) {
            $quote->setCustomerIsGuest(true);
        }

        if ($session->getUseOldShippingMethod(true)) {
            /*
             * if we are making reorder or editing old order
             * we need to show old shipping as preselected
             * so for this we need to collect shipping rates
             */
            $this->collectShippingRates();
        } else {
            /*
             * if we are creating new order then we don't need to collect
             * shipping rates before customer hit appropriate button
             */
            $this->collectRates();
        }

        // Make collect rates when user click "Get shipping methods and rates" in order creating
        // $this->getQuote()->getShippingAddress()->setCollectShippingRates(true);
        // $this->getQuote()->getShippingAddress()->collectShippingRates();

        $quote->save();

        return $this;
    }

    protected function _initBillingAddressFromOrder(Mage_Sales_Model_Order $order)
    {
        $this->getQuote()->getBillingAddress()->setCustomerAddressId('');
        Mage::helper('core')->copyFieldset(
            'sales_copy_order_billing_address',
            'to_order',
            $order->getBillingAddress(),
            $this->getQuote()->getBillingAddress(),
        );
    }

    protected function _initShippingAddressFromOrder(Mage_Sales_Model_Order $order)
    {
        $orderShippingAddress = $order->getShippingAddress();
        $quoteShippingAddress = $this->getQuote()->getShippingAddress()
            ->setCustomerAddressId('')
            ->setSameAsBilling($orderShippingAddress && $orderShippingAddress->getSameAsBilling());
        Mage::helper('core')->copyFieldset(
            'sales_copy_order_shipping_address',
            'to_order',
            $orderShippingAddress,
            $quoteShippingAddress,
        );
    }

    /**
     * Initialize creation data from existing order Item
     *
     * @param  int                                      $qty
     * @return $this|Mage_Sales_Model_Quote_Item|string
     */
    public function initFromOrderItem(Mage_Sales_Model_Order_Item $orderItem, $qty = null)
    {
        if (!$orderItem->getId()) {
            return $this;
        }

        $product = Mage::getModel('catalog/product')
            ->setStoreId($this->getSession()->getStoreId())
            ->load($orderItem->getProductId());

        if ($product->getId()) {
            $product->setSkipCheckRequiredOption(true);
            $buyRequest = $orderItem->getBuyRequest();
            if (is_numeric($qty)) {
                $buyRequest->setQty($qty);
            }

            $item = $this->getQuote()->addProduct($product, $buyRequest);
            if (is_string($item)) {
                return $item;
            }

            if ($additionalOptions = $orderItem->getProductOptionByCode('additional_options')) {
                $item->addOption(new Varien_Object(
                    [
                        'product' => $item->getProduct(),
                        'code' => 'additional_options',
                        'value' => serialize($additionalOptions),
                    ],
                ));
            }

            Mage::dispatchEvent('sales_convert_order_item_to_quote_item', [
                'order_item' => $orderItem,
                'quote_item' => $item,
            ]);
            return $item;
        }

        return $this;
    }

    /**
     * Retrieve customer wishlist model object
     *
     * @params bool $cacheReload pass cached wishlist object and get new one
     * @return Mage_Wishlist_Model_Wishlist
     */
    public function getCustomerWishlist($cacheReload = false)
    {
        if (!is_null($this->_wishlist) && !$cacheReload) {
            return $this->_wishlist;
        }

        if ($this->getSession()->getCustomer()->getId()) {
            $this->_wishlist = Mage::getModel('wishlist/wishlist')->loadByCustomer(
                $this->getSession()->getCustomer(),
                true,
            );
            $this->_wishlist->setStore($this->getSession()->getStore())
                ->setSharedStoreIds($this->getSession()->getStore()->getWebsite()->getStoreIds());
        } else {
            $this->_wishlist = false;
        }

        return $this->_wishlist;
    }

    /**
     * Retrieve customer cart quote object model
     *
     * @return Mage_Sales_Model_Quote
     */
    public function getCustomerCart()
    {
        if (!is_null($this->_cart)) {
            return $this->_cart;
        }

        $this->_cart = Mage::getModel('sales/quote');

        if ($this->getSession()->getCustomer()->getId()) {
            $this->_cart->setStore($this->getSession()->getStore())
                ->loadByCustomer($this->getSession()->getCustomer()->getId());
            if (!$this->_cart->getId()) {
                $this->_cart->assignCustomer($this->getSession()->getCustomer());
                $this->_cart->save();
            }
        }

        return $this->_cart;
    }

    /**
     * Retrieve customer compare list model object
     *
     * @return Mage_Catalog_Model_Product_Compare_List
     */
    public function getCustomerCompareList()
    {
        if (!is_null($this->_compareList)) {
            return $this->_compareList;
        }

        if ($this->getSession()->getCustomer()->getId()) {
            $this->_compareList = Mage::getModel('catalog/product_compare_list');
        } else {
            $this->_compareList = false;
        }

        return $this->_compareList;
    }

    public function getCustomerGroupId()
    {
        $groupId = $this->getQuote()->getCustomerGroupId();
        if (!$groupId) {
            return $this->getSession()->getCustomerGroupId();
        }

        return $groupId;
    }

    /**
     * Move quote item to another items list
     *
     * @param  int|Mage_Sales_Model_Quote_Item_Abstract $item
     * @param  string                                   $moveTo
     * @param  int                                      $qty
     * @return $this
     */
    public function moveQuoteItem($item, $moveTo, $qty)
    {
        $item = $this->_getQuoteItem($item);
        if ($item) {
            $removeItem = false;
            $moveTo = explode('_', $moveTo);
            switch ($moveTo[0]) {
                case 'order':
                    $info = $item->getBuyRequest();
                    $info->setOptions($this->_prepareOptionsForRequest($item))
                        ->setQty($qty);

                    $product = Mage::getModel('catalog/product')
                        ->setStoreId($this->getQuote()->getStoreId())
                        ->load($item->getProduct()->getId());

                    $product->setSkipCheckRequiredOption(true);
                    $newItem = $this->getQuote()->addProduct($product, $info);

                    if (is_string($newItem)) {
                        Mage::throwException($newItem);
                    }

                    $product->unsSkipCheckRequiredOption();
                    $newItem->checkData();
                    $this->_needCollectCart = true;
                    break;
                case 'cart':
                    $cart = $this->getCustomerCart();
                    if ($cart && is_null($item->getOptionByCode('additional_options'))) {
                        //options and info buy request
                        $product = Mage::getModel('catalog/product')
                            ->setStoreId($this->getQuote()->getStoreId())
                            ->load($item->getProduct()->getId());

                        $info = $item->getOptionByCode('info_buyRequest');
                        if ($info) {
                            $info = new Varien_Object(
                                unserialize($info->getValue(), ['allowed_classes' => false]),
                            );
                            $info->setQty($qty);
                            $info->setOptions($this->_prepareOptionsForRequest($item));
                        } else {
                            $info = new Varien_Object([
                                'product_id' => $product->getId(),
                                'qty' => $qty,
                                'options' => $this->_prepareOptionsForRequest($item),
                            ]);
                        }

                        $cartItem = $cart->addProduct($product, $info);
                        if (is_string($cartItem)) {
                            Mage::throwException($cartItem);
                        }

                        if ($cartItem->getParentItem()) {
                            $cartItem = $cartItem->getParentItem();
                        }

                        $cartItem->setPrice($item->getProduct()->getPrice());
                        $this->_needCollectCart = true;
                        $removeItem = true;
                    }

                    break;
                case 'wishlist':
                    $wishlist = null;
                    if (!isset($moveTo[1])) {
                        $wishlist = Mage::getModel('wishlist/wishlist')->loadByCustomer(
                            $this->getSession()->getCustomer(),
                            true,
                        );
                    } else {
                        $wishlist = Mage::getModel('wishlist/wishlist')->load($moveTo[1]);
                        if (!$wishlist->getId()
                            || $wishlist->getCustomerId() != $this->getSession()->getCustomerId()
                        ) {
                            $wishlist = null;
                        }
                    }

                    if (!$wishlist) {
                        Mage::throwException(Mage::helper('wishlist')->__('Could not find wishlist'));
                    }

                    $wishlist->setStore($this->getSession()->getStore())
                        ->setSharedStoreIds($this->getSession()->getStore()->getWebsite()->getStoreIds());

                    if ($wishlist->getId() && $item->getProduct()->isVisibleInSiteVisibility()) {
                        $info = $item->getBuyRequest();
                        $info->setOptions($this->_prepareOptionsForRequest($item))
                            ->setQty($qty)
                            ->setStoreId($this->getSession()->getStoreId());
                        $wishlist->addNewItem($item->getProduct(), $info);
                        $removeItem = true;
                    }

                    break;
                case 'remove':
                    $removeItem = true;
                    break;
                default:
                    break;
            }

            if ($removeItem) {
                $this->getQuote()->deleteItem($item);
            }

            $this->setRecollect(true);
        }

        return $this;
    }

    /**
     * Handle data sent from sidebar
     *
     * @param  array $data
     * @return $this
     */
    public function applySidebarData($data)
    {
        if (isset($data['add_order_item']) && is_array($data['add_order_item'])) {
            foreach (array_keys($data['add_order_item']) as $orderItemId) {
                $orderItem = $this->loadOrderItem((int) $orderItemId);
                // The id comes from the request: only an item of the customer's orders or of the edited order
                if (!$this->isSessionOrderItem($orderItem)) {
                    continue;
                }

                $item = $this->initFromOrderItem($orderItem);
                if (is_string($item)) {
                    Mage::throwException($item);
                }
            }
        }

        if (isset($data['add_cart_item'])) {
            foreach ($data['add_cart_item'] as $itemId => $qty) {
                $item = $this->getCustomerCart()->getItemById($itemId);
                if ($item) {
                    $this->moveQuoteItem($item, 'order', $qty);
                    $this->removeItem($itemId, 'cart');
                }
            }
        }

        if (isset($data['add_wishlist_item']) && is_array($data['add_wishlist_item'])) {
            foreach (array_keys($data['add_wishlist_item']) as $itemId) {
                $item = $this->loadWishlistItem((int) $itemId);
                if ($this->isSessionCustomerWishlistItem($item)) {
                    $this->addProduct($item->getProduct(), $item->getBuyRequest()->toArray());
                }
            }
        }

        if (isset($data['add'])) {
            foreach ($data['add'] as $productId => $qty) {
                $this->addProduct($productId, ['qty' => $qty]);
            }
        }

        if (isset($data['remove'])) {
            foreach ($data['remove'] as $itemId => $from) {
                $this->removeItem($itemId, $from);
            }
        }

        if (isset($data['empty_customer_cart']) && (int) $data['empty_customer_cart'] == 1) {
            $this->getCustomerCart()->removeAllItems()->collectTotals()->save();
        }

        return $this;
    }

    /**
     * Remove item from some of customer items storage (shopping cart, wishlist etc.)
     *
     * @param  int    $itemId
     * @param  string $from
     * @return $this
     */
    public function removeItem($itemId, $from)
    {
        switch ($from) {
            case 'quote':
                $this->removeQuoteItem($itemId);
                break;
            case 'cart':
                $cart = $this->getCustomerCart();
                if ($cart) {
                    $cart->removeItem($itemId);
                    $cart->collectTotals()
                        ->save();
                }

                break;
            case 'wishlist':
                // The id comes from the request: only an item of the customer's wishlist
                $item = $this->loadWishlistItem((int) $itemId);
                if ($this->isSessionCustomerWishlistItem($item)) {
                    $item->delete();
                }

                break;
            case 'compared':
                // The id comes from the request: only an item of the customer's comparison list
                $item = $this->loadCompareItem((int) $itemId);
                if ($this->isSessionCustomerCompareItem($item)) {
                    $item->delete();
                }

                break;
        }

        return $this;
    }

    /**
     * Whether an order item may be added to the order being built
     *
     * Accepted are the items of the customer's own orders, which the sidebar offers, and of the order being edited
     * or reordered.
     */
    protected function isSessionOrderItem(Mage_Sales_Model_Order_Item $orderItem): bool
    {
        $orderId = (int) $orderItem->getOrderId();
        if ((int) $orderItem->getId() === 0 || $orderId === 0) {
            return false;
        }

        $session = $this->getSession();
        if ($orderId === (int) $session->getOrderId() || $orderId === (int) $session->getReordered()) {
            return true;
        }

        $customerId = (int) $session->getCustomerId();
        return $customerId > 0 && (int) $orderItem->getOrder()->getCustomerId() === $customerId;
    }

    /**
     * Whether a wishlist item is an item of the wishlist of the customer the order is created for
     */
    protected function isSessionCustomerWishlistItem(Mage_Wishlist_Model_Item $item): bool
    {
        if ((int) $item->getId() === 0 || (int) $this->getSession()->getCustomerId() === 0) {
            return false;
        }

        $wishlist = $this->getCustomerWishlist();
        return $wishlist instanceof Mage_Wishlist_Model_Wishlist
            && (int) $wishlist->getId() > 0
            && (int) $item->getWishlistId() === (int) $wishlist->getId();
    }

    /**
     * Whether a product comparison item is an item of the customer the order is created for
     */
    protected function isSessionCustomerCompareItem(Mage_Catalog_Model_Product_Compare_Item $item): bool
    {
        $customerId = (int) $this->getSession()->getCustomerId();

        // getData(): getCustomerId() falls back to the storefront session's customer for an item without one
        return $customerId > 0 && (int) $item->getId() > 0 && (int) $item->getData('customer_id') === $customerId;
    }

    /**
     * Load an order item by id
     */
    protected function loadOrderItem(int $itemId): Mage_Sales_Model_Order_Item
    {
        return Mage::getModel('sales/order_item')->load($itemId);
    }

    /**
     * Load a wishlist item by id, with the buy request it was added with
     */
    protected function loadWishlistItem(int $itemId): Mage_Wishlist_Model_Item
    {
        return Mage::getModel('wishlist/item')->loadWithOptions($itemId, 'info_buyRequest');
    }

    /**
     * Load a product comparison item by id
     */
    protected function loadCompareItem(int $itemId): Mage_Catalog_Model_Product_Compare_Item
    {
        return Mage::getModel('catalog/product_compare_item')->load($itemId);
    }

    /**
     * Remove quote item
     *
     * @param  int   $item
     * @return $this
     */
    public function removeQuoteItem($item)
    {
        $this->getQuote()->removeItem($item);
        $this->setRecollect(true);
        return $this;
    }

    /**
     * Add product to current order quote
     * $product can be either product id or product model
     * $config can be either buyRequest config, or just qty
     *
     * @param  int|Mage_Catalog_Model_Product $product
     * @param  array|float|Varien_Object      $config
     * @return $this
     */
    public function addProduct($product, $config = 1)
    {
        if (!is_array($config) && !($config instanceof Varien_Object)) {
            $config = ['qty' => $config];
        }

        $config = new Varien_Object($config);

        if (!($product instanceof Mage_Catalog_Model_Product)) {
            $productId = $product;
            $product = Mage::getModel('catalog/product')
                ->setStore($this->getSession()->getStore())
                ->setStoreId($this->getSession()->getStoreId())
                ->load($product);
            if (!$product->getId()) {
                Mage::throwException(
                    Mage::helper('adminhtml')->__('Failed to add a product to cart by id "%s".', $productId),
                );
            }
        }

        $stockItem = $product->getStockItem();
        if ($stockItem && $stockItem->getIsQtyDecimal()) {
            $product->setIsQtyDecimal(1);
        } else {
            $config->setQty((int) $config->getQty());
        }

        $product->setCartQty($config->getQty());
        $item = $this->getQuote()->addProductAdvanced(
            $product,
            $config,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );
        if (is_string($item)) {
            if ($product->getTypeId() != Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE) {
                $item = $this->getQuote()->addProductAdvanced(
                    $product,
                    $config,
                    Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_LITE,
                );
            }

            if (is_string($item)) {
                Mage::throwException($item);
            }
        }

        $item->checkData();

        $this->setRecollect(true);
        return $this;
    }

    /**
     * Add multiple products to current order quote
     *
     * @return Exception|Mage_Adminhtml_Model_Sales_Order_Create
     */
    public function addProducts(array $products)
    {
        foreach ($products as $productId => $config) {
            $config['qty'] = isset($config['qty']) ? (float) $config['qty'] : 1;
            try {
                $this->addProduct($productId, $config);
            } catch (Mage_Core_Exception $mageCoreException) {
                $this->getSession()->addError($mageCoreException->getMessage());
            } catch (Exception $exception) {
                return $exception;
            }
        }

        return $this;
    }

    /**
     * Update quantity of order quote items
     *
     * @param  array $data
     * @return $this
     */
    public function updateQuoteItems($data)
    {
        if (is_array($data)) {
            try {
                foreach ($data as $itemId => $info) {
                    if (!empty($info['configured'])) {
                        $item = $this->getQuote()->updateItem($itemId, new Varien_Object($info));
                        $itemQty = (float) $item->getQty();
                    } else {
                        $item       = $this->getQuote()->getItemById($itemId);
                        $itemQty    = (float) $info['qty'];
                    }

                    if ($item) {
                        if ($item->getProduct()->getStockItem()) {
                            if (!$item->getProduct()->getStockItem()->getIsQtyDecimal()) {
                                $itemQty = (int) $itemQty;
                            } else {
                                $item->setIsQtyDecimal(1);
                            }
                        }

                        $itemQty    = $itemQty > 0 ? $itemQty : 1;
                        $itemPrice  = isset($info['custom_price']) ? $this->_parseCustomPrice($info['custom_price']) : null;
                        $noDiscount = !isset($info['use_discount']);

                        if (empty($info['action']) || !empty($info['configured'])) {
                            $item->setQty($itemQty);
                            $item->setCustomPrice($itemPrice);
                            $item->setOriginalCustomPrice($itemPrice);
                            $item->setNoDiscount($noDiscount);
                            $item->getProduct()->setIsSuperMode(true);
                            $item->getProduct()->unsSkipCheckRequiredOption();
                            $item->checkData();
                        }

                        if (!empty($info['action'])) {
                            $this->moveQuoteItem($item, $info['action'], $itemQty);
                        }
                    }
                }
            } catch (Mage_Core_Exception $mageCoreException) {
                $this->recollectCart();
                throw $mageCoreException;
            } catch (Exception $exception) {
                Mage::logException($exception);
            }

            $this->recollectCart();
        }

        return $this;
    }

    /**
     * Parse additional options and sync them with product options
     *
     * @param  string                 $additionalOptions
     * @return array<string, mixed[]>
     */
    protected function _parseOptions(Mage_Sales_Model_Quote_Item $item, $additionalOptions)
    {
        $productOptions = Mage::getSingleton('catalog/product_option_type_default')
            ->setProduct($item->getProduct())
            ->getProductOptions();

        $newOptions = [];
        $newAdditionalOptions = [];

        foreach (explode("\n", $additionalOptions) as $additionalOption) {
            if (strlen(trim($additionalOption))) {
                try {
                    if (!str_contains($additionalOption, ':')) {
                        Mage::throwException(
                            Mage::helper('adminhtml')->__('There is an error in one of the option rows.'),
                        );
                    }

                    [$label, $value] = explode(':', $additionalOption, 2);
                } catch (Exception) {
                    Mage::throwException(Mage::helper('adminhtml')->__('There is an error in one of the option rows.'));
                }

                $label = trim($label);
                $value = trim($value);
                if (empty($value)) {
                    continue;
                }

                if (array_key_exists($label, $productOptions)) {
                    $optionId = $productOptions[$label]['option_id'];
                    $option = $item->getProduct()->getOptionById($optionId);

                    $group = Mage::getSingleton('catalog/product_option')->groupFactory($option->getType())
                        ->setOption($option)
                        ->setProduct($item->getProduct());

                    $parsedValue = $group->parseOptionValue($value, $productOptions[$label]['values']);

                    if ($parsedValue !== null) {
                        $newOptions[$optionId] = $parsedValue;
                    } else {
                        $newAdditionalOptions[] = [
                            'label' => $label,
                            'value' => $value,
                        ];
                    }
                } else {
                    $newAdditionalOptions[] = [
                        'label' => $label,
                        'value' => $value,
                    ];
                }
            }
        }

        return [
            'options' => $newOptions,
            'additional_options' => $newAdditionalOptions,
        ];
    }

    /**
     * Assign options to item
     *
     * @param  array $options
     * @return $this
     */
    protected function _assignOptionsToItem(Mage_Sales_Model_Quote_Item $item, $options)
    {
        if ($optionIds = $item->getOptionByCode('option_ids')) {
            foreach (explode(',', $optionIds->getValue()) as $optionId) {
                $item->removeOption('option_' . $optionId);
            }

            $item->removeOption('option_ids');
        }

        if ($item->getOptionByCode('additional_options')) {
            $item->removeOption('additional_options');
        }

        $item->save();
        if (!empty($options['options'])) {
            $item->addOption(new Varien_Object(
                [
                    'product' => $item->getProduct(),
                    'code' => 'option_ids',
                    'value' => implode(',', array_keys($options['options'])),
                ],
            ));

            foreach ($options['options'] as $optionId => $optionValue) {
                $item->addOption(new Varien_Object(
                    [
                        'product' => $item->getProduct(),
                        'code' => 'option_' . $optionId,
                        'value' => $optionValue,
                    ],
                ));
            }
        }

        if (!empty($options['additional_options'])) {
            $item->addOption(new Varien_Object(
                [
                    'product' => $item->getProduct(),
                    'code' => 'additional_options',
                    'value' => serialize($options['additional_options']),
                ],
            ));
        }

        return $this;
    }

    /**
     * Prepare options array for info buy request
     *
     * @param  Mage_Sales_Model_Quote_Item $item
     * @return array
     */
    protected function _prepareOptionsForRequest($item)
    {
        $newInfoOptions = [];
        if ($optionIds = $item->getOptionByCode('option_ids')) {
            foreach (explode(',', $optionIds->getValue()) as $optionId) {
                $option = $item->getProduct()->getOptionById($optionId);
                $optionValue = $item->getOptionByCode('option_' . $optionId)->getValue();

                $group = Mage::getSingleton('catalog/product_option')->groupFactory($option->getType())
                    ->setOption($option)
                    ->setQuoteItem($item);

                $newInfoOptions[$optionId] = $group->prepareOptionValueForRequest($optionValue);
            }
        }

        return $newInfoOptions;
    }

    protected function _parseCustomPrice($price)
    {
        $price = Mage::app()->getLocale()->getNumber($price);
        return $price > 0 ? $price : 0;
    }

    /**
     * Retrieve order quote shipping address
     *
     * @return Mage_Sales_Model_Quote_Address
     */
    public function getShippingAddress()
    {
        return $this->getQuote()->getShippingAddress();
    }

    /**
     * Return Customer (Checkout) Form instance
     *
     * @return Mage_Customer_Model_Form
     */
    protected function _getCustomerForm()
    {
        if (is_null($this->_customerForm)) {
            $this->_customerForm = Mage::getModel('customer/form')
                ->setFormCode('adminhtml_checkout')
                ->ignoreInvisible(false);
        }

        return $this->_customerForm;
    }

    /**
     * Return Customer Address Form instance
     *
     * @return Mage_Customer_Model_Form
     */
    protected function _getCustomerAddressForm()
    {
        if (is_null($this->_customerAddressForm)) {
            $this->_customerAddressForm = Mage::getModel('customer/form')
                ->setFormCode('adminhtml_customer_address')
                ->ignoreInvisible(false);
        }

        return $this->_customerAddressForm;
    }

    /**
     * Set and validate Quote address
     * All errors added to _errors
     *
     * @return $this
     */
    protected function _setQuoteAddress(Mage_Sales_Model_Quote_Address $address, array $data)
    {
        $addressForm    = $this->_getCustomerAddressForm()
            ->setEntity($address)
            ->setEntityType(Mage::getSingleton('eav/config')->getEntityType('customer_address'))
            ->setIsAjaxRequest(!$this->getIsValidate());

        // prepare request
        // save original request structure for files
        if ($address->getAddressType() == Mage_Sales_Model_Quote_Address::TYPE_SHIPPING) {
            $requestData  = ['order' => ['shipping_address' => $data]];
            $requestScope = 'order/shipping_address';
        } else {
            $requestData = ['order' => ['billing_address' => $data]];
            $requestScope = 'order/billing_address';
        }

        $request        = $addressForm->prepareRequest($requestData);
        $addressData    = $addressForm->extractData($request, $requestScope);
        if ($this->getIsValidate()) {
            $errors = $addressForm->validateData($addressData);
            if ($errors !== true) {
                if ($address->getAddressType() == Mage_Sales_Model_Quote_Address::TYPE_SHIPPING) {
                    $typeName = Mage::helper('adminhtml')->__('Shipping Address: ');
                } else {
                    $typeName = Mage::helper('adminhtml')->__('Billing Address: ');
                }

                foreach ($errors as $error) {
                    $this->_errors[] = $typeName . $error;
                }

                $addressForm->restoreData($addressData);
            } else {
                $addressForm->compactData($addressData);
            }
        } else {
            $addressForm->restoreData($addressData);
        }

        return $this;
    }

    /**
     * @param  array|Mage_Sales_Model_Quote_Address $address
     * @return $this
     */
    public function setShippingAddress($address)
    {
        if (is_array($address)) {
            $address = $this->filterAddressPostData($address);
            $address['save_in_address_book'] = isset($address['save_in_address_book'])
                && !empty($address['save_in_address_book']);
            $shippingAddress = Mage::getModel('sales/quote_address')
                ->setData($address)
                ->setAddressType(Mage_Sales_Model_Quote_Address::TYPE_SHIPPING);
            if (!$this->getQuote()->isVirtual()) {
                $this->_setQuoteAddress($shippingAddress, $address);
            }

            $shippingAddress->implodeStreetAddress();
        }

        if ($address instanceof Mage_Sales_Model_Quote_Address) {
            $shippingAddress = $address;
        }

        $this->setRecollect(true);
        $this->getQuote()->setShippingAddress($shippingAddress);
        return $this;
    }

    public function setShippingAsBilling($flag)
    {
        if ($flag) {
            $tmpAddress = clone $this->getBillingAddress();
            $tmpAddress->unsAddressId()
                ->unsAddressType();
            $data = $tmpAddress->getData();
            $data['save_in_address_book'] = 0; // Do not duplicate address (billing address will do saving too)
            unset($data['shipping_method']); // Do not reset shipping method to be able to recollect totals
            $this->getShippingAddress()->addData($data);
        }

        $this->getShippingAddress()->setSameAsBilling($flag);
        $this->setRecollect(true);
        return $this;
    }

    /**
     * Retrieve quote billing address
     *
     * @return Mage_Sales_Model_Quote_Address
     */
    public function getBillingAddress()
    {
        return $this->getQuote()->getBillingAddress();
    }

    /**
     * @param  array|Mage_Sales_Model_Quote_Address $address
     * @return $this
     */
    public function setBillingAddress($address)
    {
        if (is_array($address)) {
            $address = $this->filterAddressPostData($address);
            $address['save_in_address_book'] = isset($address['save_in_address_book']) ? 1 : 0;
            $billingAddress = Mage::getModel('sales/quote_address')
                ->setData($address)
                ->setAddressType(Mage_Sales_Model_Quote_Address::TYPE_BILLING);
            $this->_setQuoteAddress($billingAddress, $address);
            $billingAddress->implodeStreetAddress();
        } elseif ($address instanceof Mage_Sales_Model_Quote_Address) {
            $billingAddress = $address;
        }

        if ($this->getShippingAddress()->getSameAsBilling()) {
            $shippingAddress = clone $billingAddress;
            $shippingAddress->setSameAsBilling(true);
            $shippingAddress->setSaveInAddressBook(false);
            $address['save_in_address_book'] = 0;
            $this->setShippingAddress($address);
        }

        $this->getQuote()->setBillingAddress($billingAddress);
        return $this;
    }

    public function setShippingMethod($method)
    {
        $this->getShippingAddress()->setShippingMethod($method);
        $this->setRecollect(true);
        return $this;
    }

    public function resetShippingMethod()
    {
        $this->getShippingAddress()->setShippingMethod(false);
        $this->getShippingAddress()->removeAllShippingRates();
        return $this;
    }

    /**
     * Collect shipping data for quote shipping address
     */
    public function collectShippingRates()
    {
        $this->getQuote()->getShippingAddress()->setCollectShippingRates(true);
        $this->collectRates();
        return $this;
    }

    public function collectRates()
    {
        $this->getQuote()->collectTotals();
    }

    public function setPaymentMethod($method)
    {
        $payment = $this->getQuote()->getPayment();
        if ((string) $payment->getMethod() !== (string) $method) {
            // Totals collected for the previous method (cart rules with a Payment Method condition, the totals the
            // method checks) are collected again, by saveQuote() or before the order is created
            $this->getQuote()->setTotalsCollectedFlag(false);
            $this->setRecollect(true);
        }

        $payment->setMethod($method);
        return $this;
    }

    /**
     * Keep the payment form data posted while the order is being built
     *
     * The data goes through the payment method's assignData(), which takes only the fields the method accepts and
     * never the record ids or the state kept by the method (Mage_Payment_Model_Method_Abstract::INTERNAL_INFO_KEYS).
     * Whether the method may be used is checked when the order is placed (setPaymentData() and _validate()).
     *
     * @param array<string, mixed> $data
     */
    public function assignPaymentData(array $data): static
    {
        if (isset($data['method']) && is_string($data['method']) && $data['method'] !== '') {
            $this->setPaymentMethod($data['method']);
        }

        $payment = $this->getQuote()->getPayment();
        if (!$payment->getMethod()) {
            return $this;
        }

        try {
            $method = $payment->getMethodInstance();
        } catch (Mage_Core_Exception) {
            // Unknown method: there is nothing to assign the data to, and _validate() refuses the order
            return $this;
        }

        $method->assignData(new Varien_Object($data));
        return $this;
    }

    public function setPaymentData($data)
    {
        if (!isset($data['method'])) {
            $data['method'] = $this->getQuote()->getPayment()->getMethod();
        }

        $this->getQuote()->getPayment()->importData($data);
        return $this;
    }

    public function applyCoupon($code)
    {
        $code = trim((string) $code);
        $this->getQuote()->setCouponCode($code);
        $this->setRecollect(true);
        return $this;
    }

    public function setAccountData($accountData)
    {
        $customer   = $this->getQuote()->getCustomer();
        $form       = $this->_getCustomerForm();
        $form->setEntity($customer);

        // emulate request
        $request = $form->prepareRequest($accountData);
        $data    = $form->extractData($request);
        $form->restoreData($data);

        $data = [];
        foreach ($form->getAttributes() as $attribute) {
            $code = sprintf('customer_%s', $attribute->getAttributeCode());
            $data[$code] = $customer->getData($attribute->getAttributeCode());
        }

        if ($this->getQuote()->getCustomerIsGuest()) {
            $data['customer_group_id'] = Mage_Customer_Model_Group::NOT_LOGGED_IN_ID;
        }

        if (isset($data['customer_group_id'])) {
            $groupModel = Mage::getModel('customer/group')->load($data['customer_group_id']);
            $data['customer_tax_class_id'] = $groupModel->getTaxClassId();
            $this->setRecollect(true);
        }

        $this->getQuote()->addData($data);
        return $this;
    }

    /**
     * Parse data retrieved from request
     *
     * @param  array $data
     * @return $this
     */
    public function importPostData($data)
    {
        if (!is_array($data)) {
            return $this;
        }

        // Only the fields of the order create form: the quote, its addresses and this model must not take
        // record ids, totals or other state from the request
        $data = $this->filterPostData($data, 'order');
        if (isset($data['comment']) && is_array($data['comment'])) {
            $data['comment'] = $this->filterPostData($data['comment'], 'comment');
        }

        $this->addData($data);

        if (isset($data['account'])) {
            $this->setAccountData($data['account']);
        }

        if (isset($data['comment']) && is_array($data['comment'])) {
            $this->getQuote()->addData($data['comment']);
            if (empty($data['comment']['customer_note_notify'])) {
                $this->getQuote()->setCustomerNoteNotify(false);
            } else {
                $this->getQuote()->setCustomerNoteNotify(true);
            }
        }

        if (isset($data['billing_address'])) {
            $this->setBillingAddress($data['billing_address']);
        }

        if (isset($data['shipping_address'])) {
            $this->setShippingAddress($data['shipping_address']);
        }

        if (isset($data['shipping_method'])) {
            $this->setShippingMethod($data['shipping_method']);
        }

        if (isset($data['payment_method'])) {
            $this->setPaymentMethod($data['payment_method']);
        }

        if (isset($data['coupon']['code'])) {
            $this->applyCoupon($data['coupon']['code']);
        }

        return $this;
    }

    /**
     * Keys of the posted data that importPostData() accepts for a group of fields
     *
     * @param  string   $group order (top level), comment or address
     * @return string[]
     */
    public function getPostDataKeys(string $group): array
    {
        $keys = match ($group) {
            'order' => self::POST_DATA_ORDER_KEYS,
            'comment' => self::POST_DATA_COMMENT_KEYS,
            'address' => array_merge(self::POST_DATA_ADDRESS_KEYS, $this->getAddressFormAttributeCodes()),
            default => [],
        };

        $node = Mage::app()->getConfig()->getNode(self::XML_PATH_POST_DATA_KEYS . '/' . $group);
        if ($node !== false) {
            foreach ($node->children() as $child) {
                $keys[] = $child->getName();
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Keep only the accepted keys of posted data
     *
     * @param  array<array-key, mixed> $data
     * @param  string                  $group see getPostDataKeys()
     * @return array<array-key, mixed>
     */
    protected function filterPostData(array $data, string $group): array
    {
        return array_intersect_key($data, array_flip($this->getPostDataKeys($group)));
    }

    /**
     * Keep only the accepted keys of a posted address, and its customer address only if it is the customer's
     *
     * @param  array<array-key, mixed> $address
     * @return array<array-key, mixed>
     */
    protected function filterAddressPostData(array $address): array
    {
        $address = $this->filterPostData($address, 'address');
        if (isset($address['customer_address_id'])
            && $address['customer_address_id'] !== ''
            && !$this->isSessionCustomerAddress($address['customer_address_id'])
        ) {
            unset($address['customer_address_id']);
        }

        return $address;
    }

    /**
     * Whether a customer address belongs to the customer the order is created for
     */
    protected function isSessionCustomerAddress(mixed $addressId): bool
    {
        if (!is_scalar($addressId) || !ctype_digit((string) $addressId)) {
            return false;
        }

        $customer = $this->getSession()->getCustomer();
        if ((int) $customer->getId() === 0) {
            return false;
        }

        // getAddressById() returns an empty address for an address of another customer
        return (int) $customer->getAddressById((int) $addressId)->getId() > 0;
    }

    /**
     * Codes of the attributes on the customer address form of the order create page
     *
     * @return string[]
     */
    protected function getAddressFormAttributeCodes(): array
    {
        $form = $this->_getCustomerAddressForm()
            ->setEntityType(Mage::getSingleton('eav/config')->getEntityType('customer_address'));

        return array_map(static fn($code): string => (string) $code, array_keys($form->getAttributes()));
    }

    /**
     * Check whether we need to create new customer (for another website) during order creation
     *
     * @param  Mage_Core_Model_Store $store
     * @return bool
     */
    protected function _customerIsInStore($store)
    {
        $customer = $this->getSession()->getCustomer();
        if ($customer->getWebsiteId() == $store->getWebsiteId()) {
            return true;
        }

        return $customer->isInStore($store);
    }

    /**
     * Set and validate Customer data
     *
     * @return $this
     */
    protected function _setCustomerData(Mage_Customer_Model_Customer $customer)
    {
        $form = $this->_getCustomerForm();
        $form->setEntity($customer);

        // emulate request
        $request = $form->prepareRequest(['order' => $this->getData()]);
        $data    = $form->extractData($request, 'order/account');
        if ($this->getIsValidate()) {
            $errors = $form->validateData($data);
            if ($errors !== true) {
                foreach ($errors as $error) {
                    $this->_errors[] = $error;
                }

                $form->restoreData($data);
            } else {
                $form->compactData($data);
            }
        } else {
            $form->restoreData($data);
        }

        return $this;
    }

    /**
     * Prepare quote customer
     *
     * @return $this
     */
    public function _prepareCustomer()
    {
        $quote = $this->getQuote();

        /** @var Mage_Customer_Model_Customer $customer */
        $customer = $this->getSession()->getCustomer();
        /** @var Mage_Core_Model_Store $store */
        $store = $this->getSession()->getStore();

        $customerIsInStore = $this->_customerIsInStore($store);
        $customerBillingAddress = null;
        $customerShippingAddress = null;

        if ($customer->getId()) {
            // Create new customer if customer is not registered in specified store
            if (!$customerIsInStore) {
                $customer->setId(null)
                    ->setStore($store)
                    ->setDefaultBilling(null)
                    ->setDefaultShipping(null)
                    ->setPassword($customer->generatePassword());
                $this->_setCustomerData($customer);
            }

            if ($this->getBillingAddress()->getSaveInAddressBook()) {
                $customerBillingAddress = $this->getBillingAddress()->exportCustomerAddress();
                $customerAddressId = $this->getBillingAddress()->getCustomerAddressId();
                if ($customerAddressId && $customer->getId()) {
                    $customer->getAddressItemById($customerAddressId)->addData($customerBillingAddress->getData());
                } else {
                    $customer->addAddress($customerBillingAddress);
                }
            }

            if (!$this->getQuote()->isVirtual() && $this->getShippingAddress()->getSaveInAddressBook()) {
                $customerShippingAddress = $this->getShippingAddress()->exportCustomerAddress();
                $customerAddressId = $this->getShippingAddress()->getCustomerAddressId();
                if ($customerAddressId && $customer->getId()) {
                    $customer->getAddressItemById($customerAddressId)->addData($customerShippingAddress->getData());
                } elseif (!empty($customerAddressId)
                    && $customerBillingAddress !== null
                    && $this->getBillingAddress()->getCustomerAddressId() == $customerAddressId
                ) {
                    $customerBillingAddress->setIsDefaultShipping(true);
                } else {
                    $customer->addAddress($customerShippingAddress);
                }
            }

            if (is_null($customer->getDefaultBilling()) && $customerBillingAddress) {
                $customerBillingAddress->setIsDefaultBilling(true);
            }

            if (is_null($customer->getDefaultShipping())) {
                if ($this->getShippingAddress()->getSameAsBilling() && $customerBillingAddress) {
                    $customerBillingAddress->setIsDefaultShipping(true);
                } elseif ($customerShippingAddress) {
                    $customerShippingAddress->setIsDefaultShipping(true);
                }
            }
        } else {
            // Prepare new customer
            $customerBillingAddress = $this->getBillingAddress()->exportCustomerAddress();
            $customer->addData($customerBillingAddress->getData())
                ->setPassword($customer->generatePassword())
                ->setStore($store);
            $customer->setEmail($this->_getNewCustomerEmail($customer));
            $this->_setCustomerData($customer);

            if ($this->getBillingAddress()->getSaveInAddressBook()) {
                $customerBillingAddress->setIsDefaultBilling(true);
                $customer->addAddress($customerBillingAddress);
            }

            $shippingAddress = $this->getShippingAddress();
            if (!$this->getQuote()->isVirtual()
                && !$shippingAddress->getSameAsBilling()
                && $shippingAddress->getSaveInAddressBook()
            ) {
                $customerShippingAddress = $shippingAddress->exportCustomerAddress();
                $customerShippingAddress->setIsDefaultShipping(true);
                $customer->addAddress($customerShippingAddress);
            } else {
                $customerBillingAddress->setIsDefaultShipping(true);
            }
        }

        // Set quote customer data to customer
        $this->_setCustomerData($customer);

        // Set customer to quote and convert customer data to quote
        $quote->setCustomer($customer);

        // Add user defined attributes to quote
        $form = $this->_getCustomerForm()->setEntity($customer);
        foreach ($form->getUserAttributes() as $attribute) {
            $quoteCode = sprintf('customer_%s', $attribute->getAttributeCode());
            $quote->setData($quoteCode, $customer->getData($attribute->getAttributeCode()));
        }

        if ($customer->getId()) {
            // Restore account data for existing customer
            $this->_getCustomerForm()
                ->setEntity($customer)
                ->resetEntityData();
        } elseif ($customer->getGroupId() !== Mage_Customer_Model_Group::NOT_LOGGED_IN_ID) {
            $quote->setCustomerId(true);
        }

        return $this;
    }

    /**
     * Prepare item options
     */
    protected function _prepareQuoteItems()
    {
        foreach ($this->getQuote()->getAllItems() as $item) {
            $options = [];
            $productOptions = $item->getProduct()->getTypeInstance(true)->getOrderOptions($item->getProduct());
            if ($productOptions) {
                $productOptions['info_buyRequest']['options'] = $this->_prepareOptionsForRequest($item);
                $options = $productOptions;
            }

            $addOptions = $item->getOptionByCode('additional_options');
            if ($addOptions) {
                $options['additional_options'] = unserialize($addOptions->getValue(), ['allowed_classes' => false]);
            }

            $item->setProductOrderOptions($options);
        }

        return $this;
    }

    /**
     * Create new order
     *
     * @return Mage_Sales_Model_Order
     */
    public function createOrder()
    {
        /** @var Mage_Sales_Model_Order $oldOrder */
        $oldOrder = $this->getSession()->getOrder();
        $isEdit = (bool) $oldOrder->getId();
        // see submitOrderEdit()
        if ($isEdit && $this->getTransactionLevel() !== 0) {
            Mage::throwException(Mage::helper('adminhtml')->__('An order cannot be edited inside another database transaction.'));
        }

        $this->_prepareCustomer();
        $this->collectPendingTotals();
        $this->_validate();
        $quote = $this->getQuote();
        $this->_prepareQuoteItems();

        $service = $this->createQuoteService($quote);
        if ($isEdit) {
            $originalId = $oldOrder->getOriginalIncrementId();
            if (!$originalId) {
                $originalId = $oldOrder->getIncrementId();
            }

            $orderData = [
                'original_increment_id'     => $originalId,
                'relation_parent_id'        => $oldOrder->getId(),
                'relation_parent_real_id'   => $oldOrder->getIncrementId(),
                'edit_increment'            => $oldOrder->getEditIncrement() + 1,
                'increment_id'              => $originalId . '-' . ($oldOrder->getEditIncrement() + 1),
            ];
            $quote->setReservedOrderId($orderData['increment_id']);
            $service->setOrderData($orderData);

            $order = $this->submitOrderEdit($service, $quote, $oldOrder);
        } else {
            $order = $service->submitOrder();
            if ($this->isNewAccount($quote)) {
                $customer = $quote->getCustomer();
                $customer->setCreatedAt($order->getCreatedAtStoreDate());
                $customer
                    ->save()
                    ->sendNewAccountEmail('registered', '', $quote->getStoreId());
            }
        }

        if ($this->getSendConfirmation()) {
            $order->queueNewOrderEmail();
        }

        Mage::dispatchEvent('checkout_submit_all_after', ['order' => $order, 'quote' => $quote]);

        return $order;
    }

    /**
     * The service that places the order of a quote
     */
    protected function createQuoteService(Mage_Sales_Model_Quote $quote): Mage_Sales_Model_Service_Quote
    {
        return Mage::getModel('sales/service_quote', $quote);
    }

    /**
     * Whether the order creates the customer's account, or adds the customer to the order's website
     */
    protected function isNewAccount(Mage_Sales_Model_Quote $quote): bool
    {
        $customer = $quote->getCustomer();
        return (!$customer->getId() || !$customer->isInStore($this->getSession()->getStore()))
            && !$quote->getCustomerIsGuest();
    }

    /**
     * Cancel the edited order and place the new order in one transaction, and return the new order
     *
     * The old order is cancelled before the new one is placed, so that the new order can take the stock the old one
     * held. The cancellation, the new order and the saves of both orders are one transaction: an edit that fails
     * leaves the old order, its stock and its payment as they were. The order, quote and stock tables share the write
     * connection.
     *
     * The payment gateway is not part of the transaction:
     * - The authorization of the old order is voided after the commit (voidEditedOrderPayment()).
     * - The new order's payment is authorized or captured in the transaction (Mage_Sales_Model_Order::place() runs
     *   while the order is saved). When the edit is rolled back after that, that payment is voided
     *   (voidRolledBackOrderPayment()).
     *
     * The edit must be its own transaction, and createOrder() refuses an edit inside another one: the payment
     * gateway is kept in step with the database only when the edit's commit or rollback is final. Inside a caller's
     * transaction, a rollback by the caller would leave the new order's payment open at the gateway.
     *
     * The stock rows of both orders stay locked until the commit, including while the payment gateway is called:
     * concurrent orders of the same products wait for the edit. Placing the payment outside the transaction would
     * need the stock to be taken and returned outside it as well, which is what let a failed edit change the stock.
     *
     * @throws Throwable the reason the edit failed, after the rollback
     */
    protected function submitOrderEdit(
        Mage_Sales_Model_Service_Quote $service,
        Mage_Sales_Model_Quote $quote,
        Mage_Sales_Model_Order $oldOrder
    ): Mage_Sales_Model_Order {
        $resource = $oldOrder->getResource();
        $order = null;
        $isNewAccount = false;
        $isCommitting = false;
        $resource->beginTransaction();
        try {
            $this->lockEditedStock($oldOrder, $quote);
            $this->cancelEditedOrder($oldOrder);

            $order = $service->submitOrder();
            $isNewAccount = $this->isNewAccount($quote);
            if ($isNewAccount) {
                $customer = $quote->getCustomer();
                $customer->setCreatedAt($order->getCreatedAtStoreDate());
                $customer->save();
            }

            $oldOrder->setRelationChildId($order->getId());
            $oldOrder->setRelationChildRealId($order->getIncrementId());

            Mage::dispatchEvent('adminhtml_sales_order_create_save_before', ['new_order' => $order, 'old_order' => $oldOrder]);

            $oldOrder->save();
            $order->save();

            $isCommitting = true;
            $resource->commit();
        } catch (Throwable $throwable) {
            // commit() runs the after-commit callbacks once the transaction is committed: their failure does not
            // undo the edit. A COMMIT that fails leaves the transaction open.
            if (!$isCommitting || $this->getTransactionLevel() !== 0) {
                try {
                    $resource->rollBack();
                } finally {
                    $this->voidRolledBackOrderPayment($order, $quote);
                }

                throw $throwable;
            }

            Mage::logException($throwable);
            $this->addAdminError(Mage::helper('adminhtml')->__(
                'Order #%s was saved, but processing after the save failed. Error: %s',
                $order->getIncrementId(),
                $throwable->getMessage(),
            ));
        }

        $this->voidEditedOrderPayment($oldOrder);
        if ($isNewAccount) {
            $quote->getCustomer()->sendNewAccountEmail('registered', '', $quote->getStoreId());
        }

        return $order;
    }

    /**
     * The transaction level of the sales connection (0: no transaction is open)
     */
    protected function getTransactionLevel(): int
    {
        $connection = Mage::getSingleton('core/resource')->getConnection('sales_write');
        return $connection instanceof Varien_Db_Adapter_Interface ? (int) $connection->getTransactionLevel() : 0;
    }

    /**
     * Lock the stock rows of the edited order's and the new order's products, inside the transaction of the edit
     *
     * One locking read, in the order of the stock table's index as when an order takes its stock: the edit does not
     * lock some rows while it waits for others that a concurrent order holds, which would deadlock.
     */
    protected function lockEditedStock(Mage_Sales_Model_Order $oldOrder, Mage_Sales_Model_Quote $quote): void
    {
        $productIds = [];
        foreach ([...$oldOrder->getAllItems(), ...$quote->getAllItems()] as $item) {
            $productId = (int) $item->getProductId();
            if ($productId > 0) {
                $productIds[$productId] = $productId;
            }
        }

        if ($productIds !== []) {
            ksort($productIds);
            Mage::getSingleton('cataloginventory/stock')->lockProductItems(array_values($productIds));
        }
    }

    /**
     * Cancel the order being edited, inside the transaction of the edit
     *
     * The cancellation returns the order's items to stock. The payment gateway is not called: an authorization is
     * voided once the edit is committed (voidEditedOrderPayment()).
     *
     * @throws Mage_Core_Exception
     */
    protected function cancelEditedOrder(Mage_Sales_Model_Order $oldOrder): void
    {
        $payment = $oldOrder->getPayment();
        if ($payment instanceof Mage_Sales_Model_Order_Payment) {
            $payment->deferCancellationVoid();
        }

        $oldOrder->cancel();

        if (!$oldOrder->isCanceled()) {
            Mage::throwException('Could not cancel the old order during order edit.');
        }
    }

    /**
     * Void the payment authorization of the edited order, after the edit is committed
     *
     * The edit is complete at this point: a failure is logged and shown to the admin. When the gateway refuses the
     * void, the order's comments say that the authorization is still open.
     */
    protected function voidEditedOrderPayment(Mage_Sales_Model_Order $oldOrder): void
    {
        $payment = $oldOrder->getPayment();
        if (!$payment instanceof Mage_Sales_Model_Order_Payment) {
            return;
        }

        $helper = Mage::helper('adminhtml');
        try {
            if (!$payment->voidDeferredCancellation()) {
                return;
            }
        } catch (Throwable $throwable) {
            Mage::logException($throwable);
            $this->addAdminError($helper->__(
                'Order #%s was canceled, but its payment authorization could not be voided. Void it at the payment gateway. Error: %s',
                $oldOrder->getIncrementId(),
                $throwable->getMessage(),
            ));
            try {
                $oldOrder->addStatusHistoryComment(
                    $helper->__('The payment authorization could not be voided when the order was edited. Void it at the payment gateway.'),
                );
                $oldOrder->save();
            } catch (Throwable $commentFailure) {
                Mage::logException($commentFailure);
            }

            return;
        }

        try {
            $oldOrder->save();
        } catch (Throwable $throwable) {
            Mage::logException($throwable);
            $this->addAdminError($helper->__(
                'The payment authorization of order #%s was voided, but the void could not be recorded on the order. Error: %s',
                $oldOrder->getIncrementId(),
                $throwable->getMessage(),
            ));
        }
    }

    /**
     * Void at the payment gateway the payment of a new order that a failed edit rolled back
     *
     * A failure is logged and shown to the admin, who voids or refunds the payment at the gateway.
     *
     * @param null|Mage_Sales_Model_Order $order the new order, when submitOrder() returned it
     */
    protected function voidRolledBackOrderPayment(?Mage_Sales_Model_Order $order, Mage_Sales_Model_Quote $quote): void
    {
        // submitOrder() registers the new order before saving and placing it
        if (!$order instanceof Mage_Sales_Model_Order) {
            $order = Mage::registry('current_order');
            if (!$order instanceof Mage_Sales_Model_Order || $order->getQuote() !== $quote) {
                return;
            }
        }

        $payment = $order->getPayment();
        if (!$payment instanceof Mage_Sales_Model_Order_Payment) {
            return;
        }

        $transactionId = (string) $payment->getLastTransId();
        $transaction = $payment->getCreatedTransaction();
        if ($transactionId === '' && $transaction instanceof Mage_Sales_Model_Order_Payment_Transaction) {
            $transactionId = (string) $transaction->getTxnId();
        }

        try {
            if ($payment->voidRolledBackPlacement()) {
                Mage::log(sprintf(
                    'Order edit: voided payment transaction "%s" of order #%s, which was rolled back.',
                    $transactionId,
                    $order->getIncrementId(),
                ), Level::Warning);
            }
        } catch (Throwable $throwable) {
            Mage::logException($throwable);
            $helper = Mage::helper('adminhtml');
            $this->addAdminError($transactionId === ''
                ? $helper->__(
                    'Order #%s was not saved, but its payment could not be voided at the payment gateway. Void or refund it at the payment gateway. Error: %s',
                    $order->getIncrementId(),
                    $throwable->getMessage(),
                )
                : $helper->__(
                    'Order #%s was not saved, but its payment transaction "%s" could not be voided at the payment gateway. Void or refund it at the payment gateway. Error: %s',
                    $order->getIncrementId(),
                    $transactionId,
                    $throwable->getMessage(),
                ));
        }
    }

    /**
     * Show an error message to the admin
     */
    protected function addAdminError(string $message): void
    {
        Mage::getSingleton('adminhtml/session')->addError(Mage::helper('adminhtml')->escapeHtml($message));
    }

    /**
     * Collect the quote totals if a change since the last collection asked for it
     *
     * The order is validated and created with the totals of the quote as it is now, for example after the payment
     * method was changed by the posted order data (setPaymentMethod()).
     */
    protected function collectPendingTotals(): void
    {
        if ($this->_needCollect && !$this->getQuote()->getTotalsCollectedFlag()) {
            $this->getQuote()->collectTotals();
        }
    }

    /**
     * Validate quote data before order creation
     *
     * @return $this
     */
    protected function _validate()
    {
        $customerId = $this->getSession()->getCustomerId();
        if (is_null($customerId)) {
            Mage::throwException(Mage::helper('adminhtml')->__('Please select a customer.'));
        }

        if (!$this->getSession()->getStore()->getId()) {
            Mage::throwException(Mage::helper('adminhtml')->__('Please select a store.'));
        }

        $items = $this->getQuote()->getAllItems();

        if (count($items) == 0) {
            $this->_errors[] = Mage::helper('adminhtml')->__('You need to specify order items.');
        }

        foreach ($items as $item) {
            $messages = $item->getMessage(false);
            if ($item->getHasError() && is_array($messages) && $messages !== []) {
                $this->_errors = array_merge($this->_errors, $messages);
            }
        }

        if (!$this->getQuote()->isVirtual() && !$this->getQuote()->getShippingAddress()->getShippingMethod()) {
            $this->_errors[] = Mage::helper('adminhtml')->__('Shipping method must be specified.');
        }

        $payment = $this->getQuote()->getPayment();
        if (!$payment->getMethod()) {
            $this->_errors[] = Mage::helper('adminhtml')->__('Payment method must be specified.');
        } else {
            // The instance of the method the order is placed with (getMethodInstance() drops one cached for another)
            $method = $payment->getMethodInstance();
            if (!$method) {
                $this->_errors[] = Mage::helper('adminhtml')->__('Payment method instance is not available.');
            } elseif (!$method->isAvailable($this->getQuote())
                || !$method->isApplicableToQuote($this->getQuote(), static::PAYMENT_METHOD_CHECKS)
            ) {
                $this->_errors[] = Mage::helper('adminhtml')->__('Payment method is not available.');
            } else {
                try {
                    $method->validate();
                } catch (Mage_Core_Exception $mageCoreException) {
                    $this->_errors[] = $mageCoreException->getMessage();
                }
            }
        }

        if (!empty($this->_errors)) {
            foreach ($this->_errors as $error) {
                $this->getSession()->addError($error);
            }

            Mage::throwException('');
        }

        return $this;
    }

    /**
     * Retrieve new customer email
     *
     * @param  Mage_Customer_Model_Customer $customer
     * @return string
     */
    protected function _getNewCustomerEmail($customer)
    {
        $email = $this->getData('account/email');
        if (empty($email)) {
            $host = $this->getSession()
                ->getStore()
                ->getConfig(Mage_Customer_Model_Customer::XML_PATH_DEFAULT_EMAIL_DOMAIN);
            $account = $customer->getIncrementId() ? $customer->getIncrementId() : $this->getClockHelper()->getTimestamp();
            $email = $account . '@' . $host;
            $account = $this->getDataByKey('account');
            $account['email'] = $email;
            $this->setData('account', $account);
        }

        return $email;
    }

    /**
     * Create customer model and assign it to quote
     * @deprecated after 1.4.0.0.
     */
    protected function _putCustomerIntoQuote()
    {
        if (!$this->getSession()->getCustomer()->getId()) {
            /** @var Mage_Customer_Model_Customer $customer */
            $customer = Mage::getModel('customer/customer');

            $customer->addData($this->getBillingAddress()->exportCustomerAddress()->getData())
                     ->addData($this->getDataByKey('account'))
                     ->setPassword($customer->generatePassword())
                     ->setWebsiteId($this->getSession()->getStore()->getWebsiteId())
                     ->setStoreId($this->getSession()->getStore()->getId())
                     ->setEmail($this->_getNewCustomerEmail($customer));
        } elseif (($customer = $this->getSession()->getCustomer())
                && $customer->getId()
                && !$this->getSession()->getCustomer(true, true)->getId()
        ) {
            $customer = clone $customer;
            $customer->setStore($this->getSession()->getStore())
                ->save();
            $this->getSession()->setCustomer($customer);
            $customer->addData($this->getDataByKey('account'));
        } else {
            $customer = $this->getSession()->getCustomer();
            $customer->addData($this->getDataByKey('account'));
        }

        $this->getQuote()->setCustomer($customer);
        $this->_customer = $customer;
    }

    /**
     * Save customer
     *
     * @param Mage_Customer_Model_Customer $order
     * @deprecated after 1.4.0.0.
     */
    protected function _saveCustomerAfterOrder($order)
    {
        if ($this->_customer) {
            if (!$this->_customer->getId()) {
                $billing          = $this->getBillingAddress();
                $customerBilling  = $billing->exportCustomerAddress();
                $shipping         = $this->getShippingAddress();
                $customerShipping = $shipping->exportCustomerAddress();

                $this->_customer->addAddress($customerBilling);

                if (!$shipping->getSameAsBilling()) {
                    $this->_customer->addAddress($customerShipping);
                }

                // preliminary save to find addresses id
                $this->_customer->save();
                // setting default addresses id
                $defShipping = $shipping->getSameAsBilling() ? $customerBilling->getId() : $customerShipping->getId();
                $this->_customer
                    ->setDefaultBilling($customerBilling->getId())
                    ->setDefaultShipping($defShipping)
                    ->save();

                $order->setCustomerId($this->_customer->getId());
                $billing->setCustomerId($this->_customer->getId());
                $shipping->setCustomerId($this->_customer->getId());
                $this->_customer->sendNewAccountEmail('registered', '', $order->getStoreId());
            } else {
                $saveCusstomerAddress = false;

                if ($this->getBillingAddress()->getSaveInAddressBook()) {
                    $billingAddress = $this->getBillingAddress()->exportCustomerAddress();
                    if ($this->getBillingAddress()->getCustomerAddressId()) {
                        $billingAddress->setId($this->getBillingAddress()->getCustomerAddressId());
                    }

                    $this->_customer->addAddress($billingAddress);
                    $saveCusstomerAddress = true;
                }

                if ($this->getShippingAddress()->getSaveInAddressBook()) {
                    $shippingAddress = $this->getShippingAddress()->exportCustomerAddress();
                    if ($this->getShippingAddress()->getCustomerAddressId()) {
                        $shippingAddress->setId($this->getShippingAddress()->getCustomerAddressId());
                    }

                    $this->_customer->addAddress($shippingAddress);
                    $saveCusstomerAddress = true;
                }

                if ($saveCusstomerAddress) {
                    $this->_customer->save();
                }
            }
        }
    }

    /**
     * @return $this
     * @deprecated after 1.1.7
     */
    protected function _saveCustomer()
    {
        if (!$this->getSession()->getCustomer()->getId()) {
            $customer = Mage::getModel('customer/customer');
            /** @var Mage_Customer_Model_Customer $customer */

            $billingAddress = $this->getBillingAddress()->exportCustomerAddress();

            $customer->addData($billingAddress->getData())
                ->addData($this->getDataByKey('account'))
                ->setPassword($customer->generatePassword())
                ->setWebsiteId($this->getSession()->getStore()->getWebsiteId())
                ->setStoreId($this->getSession()->getStore()->getId())
                ->addAddress($billingAddress);

            if (!$this->getShippingAddress()->getSameAsBilling()) {
                $shippingAddress = $this->getShippingAddress()->exportCustomerAddress();
                $customer->addAddress($shippingAddress);
            } else {
                $shippingAddress = $billingAddress;
            }

            $customer->save();

            $customer->setEmail($this->_getNewCustomerEmail($customer))
                ->setDefaultBilling($billingAddress->getId())
                ->setDefaultShipping($shippingAddress->getId())
                ->save();

            $this->getBillingAddress()->setCustomerId($customer->getId());
            $this->getShippingAddress()->setCustomerId($customer->getId());

            $customer->sendNewAccountEmail('registered', '', $customer->getStoreId());
        } else {
            $customer = $this->getSession()->getCustomer();

            $saveCusstomerAddress = false;

            if ($this->getBillingAddress()->getSaveInAddressBook()) {
                $billingAddress = $this->getBillingAddress()->exportCustomerAddress();
                if ($this->getBillingAddress()->getCustomerAddressId()) {
                    $billingAddress->setId($this->getBillingAddress()->getCustomerAddressId());
                }

                $customer->addAddress($billingAddress);
                $saveCusstomerAddress = true;
            }

            if ($this->getShippingAddress()->getSaveInAddressBook()) {
                $shippingAddress = $this->getShippingAddress()->exportCustomerAddress();
                if ($this->getShippingAddress()->getCustomerAddressId()) {
                    $shippingAddress->setId($this->getShippingAddress()->getCustomerAddressId());
                }

                $customer->addAddress($shippingAddress);
                $saveCusstomerAddress = true;
            }

            if ($saveCusstomerAddress) {
                $customer->save();
            }

            $customer->addData($this->getDataByKey('account'));
            /**
             * don't save account information, use it only for order creation
             */
            //$customer->save();
        }

        $this->getQuote()->setCustomer($customer);
        return $this;
    }
}
