<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */
/**
 * Quote model
 *
 * Supported events:
 *  sales_quote_load_after
 *  sales_quote_save_before
 *  sales_quote_save_after
 *  sales_quote_delete_before
 *  sales_quote_delete_after
 *
 * @package    Mage_Sales
 *
 * @method Mage_Sales_Model_Resource_Quote            _getResource()
 * @method Mage_Sales_Model_Resource_Quote_Collection getCollection()
 * @method Mage_Sales_Model_Resource_Quote            getResource()
 * @method Mage_Sales_Model_Resource_Quote_Collection getResourceCollection()
 * @method bool                                       hasCanApplyMsrp()
 * @method bool                                       hasChangedFlag()
 * @method bool                                       hasForcedCurrency()
 * @method bool                                       hasItemsCollection()
 * @method bool                                       hasStoreId()
 * @method $this                                      setAppliedRuleIds(array|string $value)
 * @method $this                                      setBaseCurrencyCode(string $value)
 * @method $this                                      setBaseGrandTotal(float $value)
 * @method $this                                      setBaseSubtotal(float $value)
 * @method $this                                      setBaseSubtotalWithDiscount(float $value)
 * @method $this                                      setBaseToGlobalRate(float $value)
 * @method $this                                      setBaseToQuoteRate(float $value)
 * @method $this                                      setCheckoutMethod(string $value)
 * @method $this                                      setConvertedAt(string $value)
 * @method $this                                      setCustomerDob(string $value)
 * @method $this                                      setCustomerEmail(string $value)
 * @method $this                                      setCustomerFirstname(string $value)
 * @method $this                                      setCustomerGender(string $value)
 * @method $this                                      setCustomerGroupId(int $value)
 * @method $this                                      setCustomerId(null|int $value)
 * @method $this                                      setCustomerIsGuest(int $value)
 * @method $this                                      setCustomerLastname(string $value)
 * @method $this                                      setCustomerMiddlename(string $value)
 * @method $this                                      setCustomerNote(string $value)
 * @method $this                                      setCustomerNoteNotify(int $value)
 * @method $this                                      setCustomerPrefix(string $value)
 * @method $this                                      setCustomerSuffix(string $value)
 * @method $this                                      setCustomerTaxClassId(int $value)
 * @method $this                                      setCustomerTaxvat(string $value)
 * @method $this                                      setExtShippingInfo(string $value)
 * @method $this                                      setGiftMessage(string $value)
 * @method $this                                      setGiftMessageId(int $value)
 * @method $this                                      setGlobalCurrencyCode(string $value)
 * @method $this                                      setGrandTotal(float $value)
 * @method $this                                      setIgnoreOldQty(bool $value)
 * @method $this                                      setInventoryProcessed(bool $value)
 * @method $this                                      setIsActive(int $value)
 * @method $this                                      setIsChanged(int $value)
 * @method $this                                      setIsCheckoutCart(bool $value)
 * @method $this                                      setIsMultiShipping(int $value)
 * @method $this                                      setIsPersistent(bool $value)
 * @method $this                                      setIsSuperMode(bool $value)
 * @method $this                                      setIsVirtual(int $value)
 * @method $this                                      setItemsCount(int $value)
 * @method $this                                      setItemsQty(float $value)
 * @method $this                                      setOrderId(int $value)
 * @method $this                                      setOrigOrderId(int $value)
 * @method $this                                      setPasswordHash(string $value)
 * @method $this                                      setQuoteCurrencyCode(string $value)
 * @method $this                                      setRemoteIp(string $value)
 * @method $this                                      setReservedOrderId(string $value)
 * @method $this                                      setSharedStoreIds(array $value)
 * @method $this                                      setStoreCurrencyCode(string $value)
 * @method $this                                      setStoreId(int $value)
 * @method $this                                      setStoreToBaseRate(float $value)
 * @method $this                                      setStoreToQuoteRate(float $value)
 * @method $this                                      setSubtotal(float $value)
 * @method $this                                      setSubtotalWithDiscount(float $value)
 * @method $this                                      setTaxesForItems(array $itemTaxGroups)
 * @method $this                                      setTotalsCollectedFlag(bool $value)
 * @method $this                                      setTriggerRecollect(int $value)
 * @method $this                                      setUseCustomerBalance(bool $value)
 * @method $this                                      setUseRewardPoints(bool $value)
 * @method $this                                      setVirtualItemsQty(float $value)
 * @method $this                                      setWebsite(Mage_Core_Model_Website $value)
 * @method $this                                      setXForwardedFor(string $value)
 */
class Mage_Sales_Model_Quote extends Mage_Core_Model_Abstract
{
    use Mage_Sales_Model_Quote_RowBindingTrait;

    protected $_eventPrefix = 'sales_quote';

    protected $_eventObject = 'quote';

    /**
     * Model cache tag for clear cache in after save and after delete
     *
     * When you use true - all cache will be clean
     *
     * @inheritDoc
     */
    protected $_cacheTag = 'quote';

    /**
     * Quote customer model object
     *
     * @var null|Mage_Customer_Model_Customer
     */
    protected $_customer;

    /**
     * Quote addresses collection
     *
     * @var null|Mage_Sales_Model_Resource_Quote_Address_Collection
     */
    protected $_addresses = null;

    /**
     * Quote items collection
     *
     * @var null|Mage_Sales_Model_Resource_Quote_Item_Collection
     */
    protected $_items = null;

    /**
     * Quote payments
     *
     * @var null|Mage_Sales_Model_Resource_Quote_Payment_Collection
     */
    protected $_payments = null;

    /**
     * Different groups of error infos
     *
     * @var array
     */
    protected $_errorInfoGroups = [];

    /**
     * Whether quote should not be saved
     *
     * @var bool
     */
    protected $_preventSaving = false;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('sales/quote');
    }

    /**
     * Init mapping array of short fields to
     * its full names
     *
     * @return $this
     */
    protected function _initOldFieldsMap()
    {
        return $this;
    }

    /**
     * Get quote store identifier
     *
     * @return int
     */
    public function getStoreId()
    {
        if (!$this->hasStoreId()) {
            return Mage::app()->getStore()->getId();
        }

        return (int) $this->_getData('store_id');
    }

    /**
     * Get quote store model object
     *
     * @return Mage_Core_Model_Store
     */
    public function getStore()
    {
        return Mage::app()->getStore($this->getStoreId());
    }

    /**
     * Declare quote store model
     *
     * @return $this
     */
    public function setStore(Mage_Core_Model_Store $store)
    {
        if ($this->getStoreId() != $store->getId()) {
            $this->setStoreId($store->getId());
        }

        return $this;
    }

    /**
     * Get all available store ids for quote
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getSharedStoreIds()
    {
        $ids = $this->_getData('shared_store_ids');
        if (!is_array($ids)) {
            if ($website = $this->getWebsite()) {
                return $website->getStoreIds();
            }

            return $this->getStore()->getWebsite()->getStoreIds();
        }

        return $ids;
    }

    /**
     * @inheritDoc
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        $this->validateIdUnchanged();

        /**
         * Currency logic
         *
         * global - currency which is set for default in backend
         * base - currency which is set for current website. all attributes that
         *      have 'base_' prefix saved in this currency
         * store - all the time it was currency of website and all attributes
         *      with 'base_' were saved in this currency. From now on it is
         *      deprecated and will be duplication of base currency code.
         * quote/order - currency which was selected by customer or configured by
         *      admin for current store. currency in which customer sees
         *      price thought all checkout.
         *
         * Rates:
         *      store_to_base & store_to_quote/store_to_order - are deprecated
         *      base_to_global & base_to_quote/base_to_order - must be used instead
         */

        $globalCurrencyCode  = Mage::app()->getBaseCurrencyCode();
        $baseCurrency = $this->getStore()->getBaseCurrency();

        $quoteCurrency = $this->hasForcedCurrency() ? $this->getForcedCurrency() : $this->getStore()->getCurrentCurrency();

        $this->setGlobalCurrencyCode($globalCurrencyCode);
        $this->setBaseCurrencyCode($baseCurrency->getCode());
        $this->setStoreCurrencyCode($baseCurrency->getCode());
        $this->setQuoteCurrencyCode($quoteCurrency->getCode());

        //deprecated, read above
        $this->setStoreToBaseRate($baseCurrency->getRate($globalCurrencyCode));
        $this->setStoreToQuoteRate($baseCurrency->getRate($quoteCurrency));

        $this->setBaseToGlobalRate($baseCurrency->getRate($globalCurrencyCode));
        $this->setBaseToQuoteRate($baseCurrency->getRate($quoteCurrency));

        if (!$this->hasChangedFlag() || $this->getChangedFlag() == true) {
            $this->setIsChanged(1);
        } else {
            $this->setIsChanged(0);
        }

        if ($this->_customer) {
            $this->setCustomerId($this->_customer->getId());
        }

        return parent::_beforeSave();
    }

    /**
     * @inheritDoc
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeDelete()
    {
        $this->validateIdUnchanged();
        return parent::_beforeDelete();
    }

    /**
     * @see Mage_Sales_Model_Quote_RowBindingTrait::validateIdUnchanged()
     */
    protected function getIdChangedMessage(): string
    {
        return Mage::helper('sales')->__('The quote cannot be saved or deleted under the ID of another quote.');
    }

    /**
     * Save related items
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _afterSave()
    {
        parent::_afterSave();
        // A new quote is bound to its row from now on as well
        $this->bindToCurrentRow();

        if ($this->_addresses !== null) {
            $this->getAddressesCollection()->save();
        }

        if ($this->_items !== null) {
            $this->getItemsCollection()->save();
        }

        if ($this->_payments !== null) {
            $this->getPaymentsCollection()->save();
        }

        return $this;
    }

    /**
     * Loading quote data by customer
     *
     * @param  int|Mage_Customer_Model_Customer $customer
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function loadByCustomer($customer)
    {
        $customerId = $customer instanceof Mage_Customer_Model_Customer ? $customer->getId() : (int) $customer;

        $this->_getResource()->loadByCustomerId($this, $customerId);
        $this->_afterLoad();
        $this->setOrigData();
        $this->setDataChanges(false);
        return $this;
    }

    /**
     * Loading only active quote
     *
     * @param  int                 $quoteId
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function loadActive($quoteId)
    {
        $this->_getResource()->loadActive($this, $quoteId);
        $this->_afterLoad();
        $this->setOrigData();
        $this->setDataChanges(false);
        return $this;
    }

    /**
     * Loading quote by identifier
     *
     * @param  int                 $quoteId
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function loadByIdWithoutStore($quoteId)
    {
        $this->_getResource()->loadByIdWithoutStore($this, $quoteId);
        $this->_afterLoad();
        $this->setOrigData();
        $this->setDataChanges(false);
        return $this;
    }

    /**
     * Assign customer model object data to quote
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function assignCustomer(Mage_Customer_Model_Customer $customer)
    {
        return $this->assignCustomerWithAddressChange($customer);
    }

    /**
     * Assign customer model to quote with billing and shipping address change
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function assignCustomerWithAddressChange(
        Mage_Customer_Model_Customer    $customer,
        ?Mage_Sales_Model_Quote_Address  $billingAddress = null,
        ?Mage_Sales_Model_Quote_Address  $shippingAddress = null
    ) {
        if ($customer->getId()) {
            $this->setCustomer($customer);

            if (!is_null($billingAddress)) {
                $this->setBillingAddress($billingAddress);
            } else {
                $defaultBillingAddress = $customer->getDefaultBillingAddress();
                if ($defaultBillingAddress && $defaultBillingAddress->getId()) {
                    $billingAddress = Mage::getModel('sales/quote_address')
                        ->importCustomerAddress($defaultBillingAddress);
                    $this->setBillingAddress($billingAddress);
                }
            }

            if (is_null($shippingAddress)) {
                $defaultShippingAddress = $customer->getDefaultShippingAddress();
                if ($defaultShippingAddress && $defaultShippingAddress->getId()) {
                    $shippingAddress = Mage::getModel('sales/quote_address')
                        ->importCustomerAddress($defaultShippingAddress);
                } else {
                    $shippingAddress = Mage::getModel('sales/quote_address');
                }
            }

            $this->setShippingAddress($shippingAddress);
        }

        return $this;
    }

    /**
     * Define customer object
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function setCustomer(Mage_Customer_Model_Customer $customer)
    {
        $this->_customer = $customer;
        $this->setCustomerId($customer->getId());
        Mage::helper('core')->copyFieldset('customer_account', 'to_quote', $customer, $this);
        return $this;
    }

    /**
     * Retrieve customer model object
     *
     * @return Mage_Customer_Model_Customer
     * @throws Mage_Core_Exception
     */
    public function getCustomer()
    {
        if (is_null($this->_customer)) {
            $this->_customer = Mage::getModel('customer/customer');
            if ($customerId = $this->getCustomerId()) {
                $this->_customer->load($customerId);
                if (!$this->_customer->getId()) {
                    $this->_customer->setCustomerId(null);
                }
            }
        }

        return $this->_customer;
    }

    /**
     * Retrieve customer group id
     *
     * @return int
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getCustomerGroupId()
    {
        if ($this->hasData('customer_group_id')) {
            return $this->getDataByKey('customer_group_id');
        }

        if ($this->getCustomerId()) {
            return $this->getCustomer()->getGroupId();
        }

        return Mage_Customer_Model_Group::NOT_LOGGED_IN_ID;
    }

    /**
     * @return mixed
     */
    public function getCustomerTaxClassId()
    {
        /*
        * tax class can vary at any time. so instead of using the value from session,
        * we need to retrieve from db every time to get the correct tax class
        */
        //if (!$this->getDataByKey('customer_group_id') && !$this->getDataByKey('customer_tax_class_id')) {
        $classId = Mage::getModel('customer/group')->getTaxClassId($this->getCustomerGroupId());
        $this->setCustomerTaxClassId($classId);
        //}

        return $this->getDataByKey('customer_tax_class_id');
    }

    /**
     * Retrieve quote address collection
     *
     * @return Mage_Sales_Model_Resource_Quote_Address_Collection
     * @throws Mage_Core_Exception
     */
    public function getAddressesCollection()
    {
        if (is_null($this->_addresses)) {
            $this->_addresses = Mage::getModel('sales/quote_address')->getCollection()
                ->setQuoteFilter($this->getId());

            if ($this->getId()) {
                foreach ($this->_addresses as $address) {
                    $address->setQuote($this);
                }
            }
        }

        return $this->_addresses;
    }

    /**
     * Retrieve quote address by type
     *
     * @param  string                         $type
     * @return Mage_Sales_Model_Quote_Address
     * @throws Mage_Core_Exception
     */
    protected function _getAddressByType($type)
    {
        foreach ($this->getAddressesCollection() as $address) {
            if ($address->getAddressType() == $type && !$address->isDeleted()) {
                return $address;
            }
        }

        $address = Mage::getModel('sales/quote_address')->setAddressType($type);
        $this->addAddress($address);
        return $address;
    }

    /**
     * Retrieve quote billing address
     *
     * @return Mage_Sales_Model_Quote_Address
     * @throws Mage_Core_Exception
     */
    public function getBillingAddress()
    {
        return $this->_getAddressByType(Mage_Sales_Model_Quote_Address::TYPE_BILLING);
    }

    /**
     * Retrieve quote shipping address
     *
     * @return Mage_Sales_Model_Quote_Address
     * @throws Mage_Core_Exception
     */
    public function getShippingAddress()
    {
        return $this->_getAddressByType(Mage_Sales_Model_Quote_Address::TYPE_SHIPPING);
    }

    /**
     * @return Mage_Sales_Model_Quote_Address[]
     * @throws Mage_Core_Exception
     */
    public function getAllShippingAddresses()
    {
        $addresses = [];
        foreach ($this->getAddressesCollection() as $address) {
            if ($address->getAddressType() == Mage_Sales_Model_Quote_Address::TYPE_SHIPPING
                && !$address->isDeleted()
            ) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }

    /**
     * @return Mage_Sales_Model_Quote_Address[]
     * @throws Mage_Core_Exception
     */
    public function getAllAddresses()
    {
        $addresses = [];
        foreach ($this->getAddressesCollection() as $address) {
            if (!$address->isDeleted()) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }

    /**
     * @param  int                                  $addressId
     * @return false|Mage_Sales_Model_Quote_Address
     * @throws Mage_Core_Exception
     */
    public function getAddressById($addressId)
    {
        foreach ($this->getAddressesCollection() as $address) {
            if ($address->getId() == $addressId) {
                return $address;
            }
        }

        return false;
    }

    /**
     * @param  int                                  $addressId
     * @return false|Mage_Sales_Model_Quote_Address
     * @throws Mage_Core_Exception
     */
    public function getAddressByCustomerAddressId($addressId)
    {
        foreach ($this->getAddressesCollection() as $address) {
            if (!$address->isDeleted() && $address->getCustomerAddressId() == $addressId) {
                return $address;
            }
        }

        return false;
    }

    /**
     * @param  int                                  $addressId
     * @return false|Mage_Sales_Model_Quote_Address
     * @throws Mage_Core_Exception
     */
    public function getShippingAddressByCustomerAddressId($addressId)
    {
        foreach ($this->getAddressesCollection() as $address) {
            if (!$address->isDeleted() && $address->getAddressType() == Mage_Sales_Model_Quote_Address::TYPE_SHIPPING
                && $address->getCustomerAddressId() == $addressId
            ) {
                return $address;
            }
        }

        return false;
    }

    /**
     * @param  int                 $addressId
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function removeAddress($addressId)
    {
        foreach ($this->getAddressesCollection() as $address) {
            if ($address->getId() == $addressId) {
                $address->isDeleted(true);
                break;
            }
        }

        return $this;
    }

    /**
     * Leave no more than one billing and one shipping address, fill them with default data
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function removeAllAddresses()
    {
        $addressByType = [];
        $addressesCollection = $this->getAddressesCollection();

        // mark all addresses as deleted
        foreach ($addressesCollection as $address) {
            $type = $address->getAddressType();
            if (!isset($addressByType[$type]) || $addressByType[$type]->getId() > $address->getId()) {
                $addressByType[$type] = $address;
            }

            $address->isDeleted(true);
        }

        // create new billing and shipping addresses filled with default values, set this data to existing records
        foreach ($addressByType as $type => $address) {
            $addressId = $address->getId();
            $emptyAddress = $this->_getAddressByType($type);
            $address->setData($emptyAddress->getData())->setId($addressId)->isDeleted(false);
            $emptyAddress->setDeleteImmediately(true);
        }

        // remove newly created billing and shipping addresses from collection to avoid senseless delete queries
        foreach ($addressesCollection as $key => $item) {
            if ($item->getDeleteImmediately()) {
                $addressesCollection->removeItemByKey($key);
            }
        }

        return $this;
    }

    /**
     * @return $this
     * @throws Exception
     * @throws Mage_Core_Exception
     */
    public function addAddress(Mage_Sales_Model_Quote_Address $address)
    {
        $address->setQuote($this);
        if (!$address->getId()) {
            $this->getAddressesCollection()->addItem($address);
        }

        return $this;
    }

    /**
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function setBillingAddress(Mage_Sales_Model_Quote_Address $address)
    {
        $old = $this->getBillingAddress();

        if (!empty($old)) {
            $old->addData($this->getAddressDataToCopy($address));
        } else {
            $this->addAddress($address->setAddressType(Mage_Sales_Model_Quote_Address::TYPE_BILLING));
        }

        return $this;
    }

    /**
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function setShippingAddress(Mage_Sales_Model_Quote_Address $address)
    {
        if ($this->getIsMultiShipping()) {
            $this->addAddress($address->setAddressType(Mage_Sales_Model_Quote_Address::TYPE_SHIPPING));
        } else {
            $old = $this->getShippingAddress();

            if (!empty($old)) {
                $old->addData($this->getAddressDataToCopy($address));
            } else {
                $this->addAddress($address->setAddressType(Mage_Sales_Model_Quote_Address::TYPE_SHIPPING));
            }
        }

        return $this;
    }

    /**
     * Data of an address that is copied onto this quote's address: everything but the record ids
     *
     * @return array<string, mixed>
     * @throws Mage_Core_Exception
     */
    protected function getAddressDataToCopy(Mage_Sales_Model_Quote_Address $address): array
    {
        return array_diff_key($address->getData(), array_flip([$address->getIdFieldName(), 'quote_id']));
    }

    /**
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addShippingAddress(Mage_Sales_Model_Quote_Address $address)
    {
        $this->setShippingAddress($address);
        return $this;
    }

    /**
     * Retrieve quote items collection
     *
     * @param  bool                                            $useCache
     * @return Mage_Sales_Model_Resource_Quote_Item_Collection
     * @throws Mage_Core_Exception
     */
    public function getItemsCollection($useCache = true)
    {
        if ($this->hasItemsCollection()) {
            return $this->getDataByKey('items_collection');
        }

        if (is_null($this->_items)) {
            $this->_items = Mage::getModel('sales/quote_item')->getCollection();
            $this->_items->setQuote($this);
        }

        return $this->_items;
    }

    /**
     * Retrieve quote items array
     *
     * @return Mage_Sales_Model_Quote_Item[]
     * @throws Mage_Core_Exception
     */
    public function getAllItems()
    {
        $items = [];
        foreach ($this->getItemsCollection() as $item) {
            if (!$item->isDeleted()) {
                $items[] =  $item;
            }
        }

        return $items;
    }

    /**
     * Get array of all items what can be display directly
     *
     * @return Mage_Sales_Model_Quote_Item[]
     * @throws Mage_Core_Exception
     */
    public function getAllVisibleItems()
    {
        $items = [];
        foreach ($this->getItemsCollection() as $item) {
            if (!$item->isDeleted() && !$item->getParentItemId()) {
                $items[] =  $item;
            }
        }

        return $items;
    }

    /**
     * Checking items availability
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function hasItems()
    {
        return count($this->getAllItems()) > 0;
    }

    /**
     * Checking availability of items with decimal qty
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function hasItemsWithDecimalQty()
    {
        foreach ($this->getAllItems() as $item) {
            if ($item->getProduct()->getStockItem()
                && $item->getProduct()->getStockItem()->getIsQtyDecimal()
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checking product exist in Quote
     *
     * @param  int                 $productId
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function hasProductId($productId)
    {
        foreach ($this->getAllItems() as $item) {
            if ($item->getProductId() == $productId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retrieve item model object by item identifier
     *
     * @param  int                              $itemId
     * @return null|Mage_Sales_Model_Quote_Item
     * @throws Mage_Core_Exception
     */
    public function getItemById($itemId)
    {
        if ($quoteItem = $this->getItemsCollection()->getItemById($itemId)) {
            return $quoteItem;
        }

        foreach ($this->getItemsCollection() as $item) {
            if ($item->getId() == $itemId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Delete quote item. If it does not have identifier then it will be only removed from collection
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function deleteItem(Mage_Sales_Model_Quote_Item $item)
    {
        if ($item->getId()) {
            $this->removeItem($item->getId());
        } else {
            $quoteItems = $this->getItemsCollection();
            $items = [$item];
            if ($item->getHasChildren()) {
                foreach ($item->getChildren() as $child) {
                    $items[] = $child;
                }
            }

            foreach ($quoteItems as $key => $quoteItem) {
                foreach ($items as $item) {
                    if ($quoteItem->compare($item)) {
                        $quoteItems->removeItemByKey($key);
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Remove quote item by item identifier
     *
     * @param  int                 $itemId
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function removeItem($itemId)
    {
        $item = $this->getItemById($itemId);

        if ($item) {
            $item->setQuote($this);
            /**
             * If we remove item from quote - we can't use multishipping mode
             */
            $this->setIsMultiShipping(false);
            $item->isDeleted(true);
            if ($item->getHasChildren()) {
                foreach ($item->getChildren() as $child) {
                    $child->isDeleted(true);
                }
            }

            $parent = $item->getParentItem();
            if ($parent) {
                $parent->isDeleted(true);
            }

            Mage::dispatchEvent('sales_quote_remove_item', ['quote_item' => $item]);
        }

        return $this;
    }

    /**
     * Mark all quote items as deleted (empty quote)
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function removeAllItems()
    {
        foreach ($this->getItemsCollection() as $itemId => $item) {
            if (is_null($item->getId())) {
                $this->getItemsCollection()->removeItemByKey($itemId);
            } else {
                $item->isDeleted(true);
            }
        }

        return $this;
    }

    /**
     * Adding new item to quote
     *
     * @return $this
     * @throws Exception
     * @throws Mage_Core_Exception
     */
    public function addItem(Mage_Sales_Model_Quote_Item $item)
    {
        /**
         * Temporary workaround for purchase process: it is too dangerous to purchase more than one nominal item
         * or a mixture of nominal and non-nominal items, although technically possible.
         *
         * The problem is that currently it is implemented as sequential submission of nominal items and order, by one click.
         * It makes logically impossible to make the process of the purchase failsafe.
         * Proper solution is to submit items one by one with customer confirmation each time.
         */
        if ($item->isNominal() && $this->hasItems() || $this->hasNominalItems()) {
            Mage::throwException(
                Mage::helper('sales')->__('Nominal item can be purchased standalone only. To proceed please remove other items from the quote.'),
            );
        }

        $item->setQuote($this);
        if (!$item->getId()) {
            $this->getItemsCollection()->addItem($item);
            Mage::dispatchEvent('sales_quote_add_item', ['quote_item' => $item]);
        }

        return $this;
    }

    /**
     * Advanced func to add product to quote - processing mode can be specified there.
     * Returns error message if product type instance can't prepare product.
     *
     * @param  null|float|Varien_Object           $request
     * @param  null|string                        $processMode
     * @return Mage_Sales_Model_Quote_Item|string
     * @throws Mage_Core_Exception
     */
    public function addProductAdvanced(Mage_Catalog_Model_Product $product, $request = null, $processMode = null)
    {
        $request ??= 1;

        if (is_numeric($request)) {
            $request = new Varien_Object(['qty' => $request]);
        }

        if (!($request instanceof Varien_Object)) {
            Mage::throwException(Mage::helper('sales')->__('Invalid request for adding product to quote.'));
        }

        $cartCandidates = $product->getTypeInstance(true)
            ->prepareForCartAdvanced($request, $product, $processMode);

        /**
         * Error message
         */
        if (is_string($cartCandidates)) {
            return $cartCandidates;
        }

        /**
         * If prepare process return one object
         */
        if (!is_array($cartCandidates)) {
            $cartCandidates = [$cartCandidates];
        }

        $parentItem = null;
        $errors = [];
        $items = [];
        foreach ($cartCandidates as $candidate) {
            // Child items can be sticked together only within their parent
            $stickWithinParent = $candidate->getParentProductId() ? $parentItem : null;
            $candidate->setStickWithinParent($stickWithinParent);
            $item = $this->_addCatalogProduct($candidate, $candidate->getCartQty());
            if ($request->getResetCount() && !$stickWithinParent && $item->getId() === $request->getId()) {
                $item->setData('qty', 0);
            }

            $items[] = $item;

            /**
             * As parent item we should always use the item of first added product
             */
            if (!$parentItem) {
                $parentItem = $item;
            }

            if ($parentItem && $candidate->getParentProductId()) {
                $item->setParentItem($parentItem);
            }

            /**
             * We specify qty after we know about parent (for stock)
             */
            $item->addQty($candidate->getCartQty());

            // collect errors instead of throwing first one
            if ($item->getHasError()) {
                $message = $item->getMessage();
                /** @var string $message */
                if (!in_array($message, $errors)) { // filter duplicate messages
                    $errors[] = $message;
                }
            }
        }

        if ($errors !== []) {
            Mage::throwException(implode("\n", $errors));
        }

        Mage::dispatchEvent('sales_quote_product_add_after', ['items' => $items]);

        return $parentItem;
    }

    /**
     * Add product to quote
     *
     * return error message if product type instance can't prepare product
     *
     * @param  null|float|Varien_Object           $request
     * @return Mage_Sales_Model_Quote_Item|string
     * @throws Mage_Core_Exception
     */
    public function addProduct(Mage_Catalog_Model_Product $product, $request = null)
    {
        return $this->addProductAdvanced(
            $product,
            $request,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );
    }

    /**
     * Adding catalog product object data to quote
     *
     * @param  int                             $qty
     * @return Mage_Sales_Model_Quote_Item
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    protected function _addCatalogProduct(Mage_Catalog_Model_Product $product, $qty = 1)
    {
        $newItem = false;
        $item = $this->getItemByProduct($product);
        if (!$item) {
            $item = Mage::getModel('sales/quote_item');
            $item->setQuote($this);
            if (Mage::app()->getStore()->isAdmin()) {
                $item->setStoreId($this->getStore()->getId());
            } else {
                $item->setStoreId(Mage::app()->getStore()->getId());
            }

            $newItem = true;
        }

        /**
         * We can't modify existing child items
         */
        if ($item->getId() && $product->getParentProductId()) {
            return $item;
        }

        $item->setOptions($product->getCustomOptions())
            ->setProduct($product);

        // Add only item that is not in quote already (there can be other new or already saved item
        if ($newItem) {
            $this->addItem($item);
        }

        return $item;
    }

    /**
     * Updates quote item with new configuration
     *
     * $params sets how current item configuration must be taken into account and additional options.
     * It's passed to Mage_Catalog_Helper_Product->addParamsToBuyRequest() to compose resulting buyRequest.
     *
     * Basically it can hold
     * - 'current_config', Varien_Object or array - current buyRequest that configures product in this item,
     *   used to restore currently attached files
     * - 'files_prefix': string[a-z0-9_] - prefix that was added at frontend to names of file options (file inputs), so they won't
     *   intersect with other submitted options
     *
     * For more options see Mage_Catalog_Helper_Product->addParamsToBuyRequest()
     *
     * @param  int                                  $itemId
     * @param  Varien_Object                        $buyRequest
     * @param  null|array|Varien_Object             $params
     * @return Mage_Sales_Model_Quote_Item_Abstract
     * @throws Mage_Core_Exception
     * @see Mage_Catalog_Helper_Product::addParamsToBuyRequest()
     */
    public function updateItem($itemId, $buyRequest, $params = null)
    {
        $item = $this->getItemById($itemId);
        if (!$item) {
            Mage::throwException(Mage::helper('sales')->__('Wrong quote item id to update configuration.'));
        }

        $productId = $item->getProduct()->getId();

        //We need to create new clear product instance with same $productId
        //to set new option values from $buyRequest
        $product = Mage::getModel('catalog/product')
            ->setStoreId($this->getStore()->getId())
            ->load($productId);

        if (!$params) {
            $params = new Varien_Object();
        } elseif (is_array($params)) {
            $params = new Varien_Object($params);
        }

        $params->setCurrentConfig($item->getBuyRequest());
        $buyRequest = Mage::helper('catalog/product')->addParamsToBuyRequest($buyRequest, $params);

        $buyRequest->setResetCount(true);

        $resultItem = $this->addProduct($product, $buyRequest);

        if (is_string($resultItem)) {
            Mage::throwException($resultItem);
        }

        if ($resultItem->getParentItem()) {
            $resultItem = $resultItem->getParentItem();
        }

        if ($resultItem->getId() != $itemId) {
            /*
             * Product configuration didn't stick to original quote item
             * It either has same configuration as some other quote item's product or completely new configuration
             */
            $this->removeItem($itemId);

            $items = $this->getAllItems();
            foreach ($items as $item) {
                if ($item->getProductId() == $productId
                    && $item->getId() != $resultItem->getId()
                    && $resultItem->compare($item)
                ) {
                    // Product configuration is same as in other quote item
                    $resultItem->setQty($resultItem->getQty() + $item->getQty());
                    $this->removeItem($item->getId());
                    break;
                }
            }
        } else {
            $resultItem->setQty($buyRequest->getQty());
        }

        return $resultItem;
    }

    /**
     * Retrieve quote item by product id
     *
     * @param  Mage_Catalog_Model_Product        $product
     * @return false|Mage_Sales_Model_Quote_Item
     * @throws Mage_Core_Exception
     */
    public function getItemByProduct($product)
    {
        foreach ($this->getAllItems() as $item) {
            if ($item->representProduct($product)) {
                return $item;
            }
        }

        return false;
    }

    /**
     * @return float|int|mixed
     * @throws Mage_Core_Exception
     */
    public function getItemsSummaryQty()
    {
        $qty = $this->getDataByKey('all_items_qty');
        if (is_null($qty)) {
            $qty = 0;
            foreach ($this->getAllItems() as $item) {
                if ($item->getParentItem()) {
                    continue;
                }

                if (($children = $item->getChildren()) && $item->isShipSeparately()) {
                    foreach ($children as $child) {
                        $qty += $child->getQty() * $item->getQty();
                    }
                } else {
                    $qty += $item->getQty();
                }
            }

            $this->setData('all_items_qty', $qty);
        }

        return $qty;
    }

    /**
     * @return int|mixed
     * @throws Mage_Core_Exception
     */
    public function getItemVirtualQty()
    {
        $qty = $this->getDataByKey('virtual_items_qty');
        if (is_null($qty)) {
            $qty = 0;
            foreach ($this->getAllItems() as $item) {
                if ($item->getParentItem()) {
                    continue;
                }

                if (($children = $item->getChildren()) && $item->isShipSeparately()) {
                    foreach ($children as $child) {
                        if ($child->getProduct()->getIsVirtual()) {
                            $qty += $child->getQty();
                        }
                    }
                } elseif ($item->getProduct()->getIsVirtual()) {
                    $qty += $item->getQty();
                }
            }

            $this->setData('virtual_items_qty', $qty);
        }

        return $qty;
    }

    /*********************** PAYMENTS ***************************/

    /**
     * @return Mage_Sales_Model_Resource_Quote_Payment_Collection
     * @throws Mage_Core_Exception
     */
    public function getPaymentsCollection()
    {
        if (is_null($this->_payments)) {
            $this->_payments = Mage::getModel('sales/quote_payment')->getCollection()
                ->setQuoteFilter($this->getId());

            if ($this->getId()) {
                foreach ($this->_payments as $payment) {
                    $payment->setQuote($this);
                }
            }
        }

        return $this->_payments;
    }

    /**
     * @return Mage_Sales_Model_Quote_Payment
     * @throws Mage_Core_Exception
     */
    public function getPayment()
    {
        foreach ($this->getPaymentsCollection() as $payment) {
            if (!$payment->isDeleted()) {
                return $payment;
            }
        }

        $payment = Mage::getModel('sales/quote_payment');
        $this->addPayment($payment);
        return $payment;
    }

    /**
     * @param  int                                  $paymentId
     * @return false|Mage_Sales_Model_Quote_Payment
     * @throws Mage_Core_Exception
     */
    public function getPaymentById($paymentId)
    {
        foreach ($this->getPaymentsCollection() as $payment) {
            if ($payment->getId() == $paymentId) {
                return $payment;
            }
        }

        return false;
    }

    /**
     * @return $this
     * @throws Exception
     * @throws Mage_Core_Exception
     */
    public function addPayment(Mage_Sales_Model_Quote_Payment $payment)
    {
        $payment->setQuote($this);
        if (!$payment->getId()) {
            $this->getPaymentsCollection()->addItem($payment);
        }

        return $this;
    }

    /**
     * @return Mage_Sales_Model_Quote_Payment
     * @throws Mage_Core_Exception
     */
    public function setPayment(Mage_Sales_Model_Quote_Payment $payment)
    {
        if (!$this->getIsMultiPayment() && ($old = $this->getPayment())) {
            $payment->setId($old->getId());
        }

        $this->addPayment($payment);

        return $payment;
    }

    /**
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function removePayment()
    {
        $this->getPayment()->isDeleted(true);
        return $this;
    }

    /**
     * Collect totals
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function collectTotals()
    {
        /**
         * Protect double totals collection
         */
        if ($this->getTotalsCollectedFlag()) {
            return $this;
        }

        Mage::dispatchEvent($this->_eventPrefix . '_collect_totals_before', [$this->_eventObject => $this]);

        $this->setSubtotal(0);
        $this->setBaseSubtotal(0);

        $this->setSubtotalWithDiscount(0);
        $this->setBaseSubtotalWithDiscount(0);

        $this->setGrandTotal(0);
        $this->setBaseGrandTotal(0);

        foreach ($this->getAllAddresses() as $address) {
            $address->setSubtotal(0);
            $address->setBaseSubtotal(0);

            $address->setGrandTotal(0);
            $address->setBaseGrandTotal(0);

            $address->collectTotals();

            $this->setSubtotal((float) $this->getSubtotal() + $address->getSubtotal());
            $this->setBaseSubtotal((float) $this->getBaseSubtotal() + $address->getBaseSubtotal());

            $this->setSubtotalWithDiscount(
                (float) $this->getSubtotalWithDiscount() + $address->getSubtotalWithDiscount(),
            );
            $this->setBaseSubtotalWithDiscount(
                (float) $this->getBaseSubtotalWithDiscount() + $address->getBaseSubtotalWithDiscount(),
            );

            $this->setGrandTotal((float) $this->getGrandTotal() + $address->getGrandTotal());
            $this->setBaseGrandTotal((float) $this->getBaseGrandTotal() + $address->getBaseGrandTotal());
        }

        Mage::helper('sales')->checkQuoteAmount($this, $this->getGrandTotal());
        Mage::helper('sales')->checkQuoteAmount($this, $this->getBaseGrandTotal());

        $this->setItemsCount(0);
        $this->setItemsQty(0);
        $this->setVirtualItemsQty(0);

        foreach ($this->getAllVisibleItems() as $item) {
            if ($item->getParentItem()) {
                continue;
            }

            $children = $item->getChildren();
            if ($children && $item->isShipSeparately()) {
                foreach ($children as $child) {
                    if ($child->getProduct()->getIsVirtual()) {
                        $this->setVirtualItemsQty($this->getVirtualItemsQty() + $child->getQty() * $item->getQty());
                    }
                }
            }

            if ($item->getProduct()->getIsVirtual()) {
                $this->setVirtualItemsQty($this->getVirtualItemsQty() + $item->getQty());
            }

            $this->setItemsCount($this->getItemsCount() + 1);
            $this->setItemsQty((float) $this->getItemsQty() + $item->getQty());
        }

        $this->setData('trigger_recollect', 0);
        $this->_validateCouponCode();

        Mage::dispatchEvent($this->_eventPrefix . '_collect_totals_after', [$this->_eventObject => $this]);

        $this->setTotalsCollectedFlag(true);
        return $this;
    }

    /**
     * Get all quote totals (sorted by priority)
     * Method process quote states isVirtual and isMultiShipping
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getTotals()
    {
        /**
         * If quote is virtual we are using totals of billing address because
         * all items assigned to it
         */
        if ($this->isVirtual()) {
            return $this->getBillingAddress()->getTotals();
        }

        $shippingAddress = $this->getShippingAddress();
        $totals = $shippingAddress->getTotals();
        // Going through all quote addresses and merge their totals
        foreach ($this->getAddressesCollection() as $address) {
            if ($address->isDeleted()) {
                continue;
            }

            if ($address === $shippingAddress) {
                continue;
            }

            foreach ($address->getTotals() as $code => $total) {
                if (isset($totals[$code])) {
                    $totals[$code]->merge($total);
                } else {
                    $totals[$code] = $total;
                }
            }
        }

        $sortedTotals = [];
        foreach ($this->getBillingAddress()->getTotalCollector()->getRetrievers() as $total) {
            /** @var Mage_Sales_Model_Quote_Address_Total_Abstract $total */
            if (isset($totals[$total->getCode()])) {
                $sortedTotals[$total->getCode()] = $totals[$total->getCode()];
            }
        }

        return $sortedTotals;
    }

    /**
     * @param  string $message
     * @param  string $index
     * @return $this
     */
    public function addMessage($message, $index = 'error')
    {
        $messages = $this->getDataByKey('messages');
        $messages ??= [];

        if (isset($messages[$index])) {
            return $this;
        }

        if (is_string($message)) {
            $message = Mage::getSingleton('core/message')->error($message);
        }

        $messages[$index] = $message;
        $this->setData('messages', $messages);
        return $this;
    }

    /**
     * Retrieve current quote messages
     *
     * @return Mage_Core_Model_Message_Abstract[]
     */
    public function getMessages()
    {
        $messages = $this->getDataByKey('messages');
        if (is_null($messages)) {
            $messages = [];
            $this->setData('messages', $messages);
        }

        return $messages;
    }

    /**
     * Retrieve current quote errors
     *
     * @return Mage_Core_Model_Message_Abstract[]
     */
    public function getErrors()
    {
        $errors = [];
        foreach ($this->getMessages() as $message) {
            if ($message->getType() == Mage_Core_Model_Message::ERROR) {
                $errors[] = $message;
            }
        }

        return $errors;
    }

    /**
     * Sets flag, whether this quote has some error associated with it.
     *
     * @param  bool  $flag
     * @return $this
     */
    protected function _setHasError($flag)
    {
        return $this->setData('has_error', $flag);
    }

    /**
     * Sets flag, whether this quote has some error associated with it.
     * When TRUE - also adds 'unknown' error information to list of quote errors.
     * When FALSE - clears whole list of quote errors.
     * It's recommended to use addErrorInfo() instead - to be able to remove error statuses later.
     *
     * @param  bool  $flag
     * @return $this
     * @see addErrorInfo()
     */
    public function setHasError($flag)
    {
        if ($flag) {
            $this->addErrorInfo();
        } else {
            $this->_clearErrorInfo();
        }

        return $this;
    }

    /**
     * Clears list of errors, associated with this quote.
     * Also automatically removes error-flag from oneself.
     *
     * @return $this
     */
    protected function _clearErrorInfo()
    {
        $this->_errorInfoGroups = [];
        $this->_setHasError(false);
        return $this;
    }

    /**
     * Adds error information to the quote.
     * Automatically sets error flag.
     *
     * @param  string             $type           An internal error type ('error', 'qty', etc.), passed then to adding messages routine
     * @param  null|string        $origin         Usually a name of module, that embeds error
     * @param  null|int           $code           Error code, unique for origin, that sets it
     * @param  null|string        $message        Error message
     * @param  null|Varien_Object $additionalData Any additional data, that caller would like to store
     * @return $this
     */
    public function addErrorInfo($type = 'error', $origin = null, $code = null, $message = null, $additionalData = null)
    {
        $this->_errorInfoGroups[$type] ??= Mage::getModel('sales/status_list');

        $this->_errorInfoGroups[$type]->addItem($origin, $code, $message, $additionalData);

        if ($message !== null) {
            $this->addMessage($message, $type);
        }

        $this->_setHasError(true);

        return $this;
    }

    /**
     * Removes error infos, that have parameters equal to passed in $params.
     * $params can have the following keys (if not set - then any item is good for this key):
     *   'origin', 'code', 'message'
     *
     * @param  null|string $type   An internal error type ('error', 'qty', etc.), passed then to adding messages routine
     * @param  array       $params
     * @return $this
     */
    public function removeErrorInfosByParams($type, $params)
    {
        if ($type && !isset($this->_errorInfoGroups[$type])) {
            return $this;
        }

        $errorLists = [];
        if ($type) {
            $errorLists[] = $this->_errorInfoGroups[$type];
        } else {
            $errorLists = $this->_errorInfoGroups;
        }

        foreach ($errorLists as $type => $errorList) {
            $removedItems = $errorList->removeItemsByParams($params);
            foreach ($removedItems as $item) {
                if ($item['message'] !== null) {
                    $this->removeMessageByText($type, $item['message']);
                }
            }
        }

        $errorsExist = false;
        foreach ($this->_errorInfoGroups as $errorListCheck) {
            if ($errorListCheck->getItems()) {
                $errorsExist = true;
                break;
            }
        }

        if (!$errorsExist) {
            $this->_setHasError(false);
        }

        return $this;
    }

    /**
     * Removes message by text
     *
     * @param  string $type
     * @param  string $text
     * @return $this
     */
    public function removeMessageByText($type, $text)
    {
        $messages = $this->getDataByKey('messages');
        $messages ??= [];

        if (!isset($messages[$type])) {
            return $this;
        }

        $message = $messages[$type];
        if ($message instanceof Mage_Core_Model_Message_Abstract) {
            $message = $message->getText();
        } elseif (!is_string($message)) {
            return $this;
        }

        if ($message == $text) {
            unset($messages[$type]);
            $this->setData('messages', $messages);
        }

        return $this;
    }

    /**
     * Generate new increment order id and associate it with current quote
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function reserveOrderId()
    {
        if (!$this->getReservedOrderId()) {
            $this->setReservedOrderId($this->_getResource()->getReservedOrderId($this));
        } elseif ($this->_getResource()->isOrderIncrementIdUsed($this->getReservedOrderId())) {
            //checking if reserved order id was already used for some order
            //if yes reserving new one if not using old one
            $this->setReservedOrderId($this->_getResource()->getReservedOrderId($this));
        }

        return $this;
    }

    /**
     * @param  bool                $multishipping
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function validateMinimumAmount($multishipping = false)
    {
        $storeId = $this->getStoreId();
        $minOrderActive = Mage::getStoreConfigFlag('sales/minimum_order/active', $storeId);
        $minOrderMulti  = Mage::getStoreConfigFlag('sales/minimum_order/multi_address', $storeId);
        $minAmount      = Mage::getStoreConfig('sales/minimum_order/amount', $storeId);

        if (!$minOrderActive) {
            return true;
        }

        $addresses = $this->getAllAddresses();

        if ($multishipping) {
            if ($minOrderMulti) {
                foreach ($addresses as $address) {
                    foreach ($address->getQuote()->getItemsCollection() as $item) {
                        $amount = $item->getBaseRowTotal() - $item->getBaseDiscountAmount();
                        if ($amount < $minAmount) {
                            return false;
                        }
                    }
                }
            } else {
                $baseTotal = 0;
                foreach ($addresses as $address) {
                    $baseTotal += $address->getBaseSubtotalWithDiscount();
                }

                if ($baseTotal < $minAmount) {
                    return false;
                }
            }
        } else {
            foreach ($addresses as $address) {
                if (!$address->validateMinimumAmount()) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Check quote for virtual product only
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function isVirtual()
    {
        $isVirtual = true;
        $countItems = 0;
        /** @var Mage_Sales_Model_Quote_Item $item */
        foreach ($this->getItemsCollection() as $item) {
            if ($item->isDeleted()) {
                continue;
            }

            if ($item->getParentItemId()) {
                continue;
            }

            $countItems++;
            if (!$item->getProduct()->getIsVirtual()) {
                $isVirtual = false;
                break;
            }
        }

        return $countItems === 0 ? false : $isVirtual;
    }

    /**
     * Check quote for virtual product only
     *
     * @return int
     * @throws Mage_Core_Exception
     */
    public function getIsVirtual()
    {
        return (int) $this->isVirtual();
    }

    /**
     * Has a virtual products on quote
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function hasVirtualItems()
    {
        $hasVirtual = false;
        foreach ($this->getItemsCollection() as $quoteItem) {
            if ($quoteItem->getParentItemId()) {
                continue;
            }

            if ($quoteItem->getProduct()->isVirtual()) {
                $hasVirtual = true;
            }
        }

        return $hasVirtual;
    }

    /**
     * Merge quotes
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function merge(Mage_Sales_Model_Quote $quote)
    {
        Mage::dispatchEvent(
            $this->_eventPrefix . '_merge_before',
            [
                $this->_eventObject => $this,
                'source' => $quote,
            ],
        );

        foreach ($quote->getAllVisibleItems() as $item) {
            $found = false;
            foreach ($this->getAllItems() as $quoteItem) {
                if ($quoteItem->compare($item)) {
                    $quoteItem->setQty($quoteItem->getQty() + $item->getQty());
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $newItem = clone $item;
                $this->addItem($newItem);
                if ($item->getHasChildren()) {
                    /** @var Mage_Sales_Model_Quote_Item $child */
                    foreach ($item->getChildren() as $child) {
                        $newChild = clone $child;
                        $newChild->setParentItem($newItem);
                        $this->addItem($newChild);
                    }
                }
            }
        }

        /**
         * Init shipping and billing address if quote is new
         */
        if (!$this->getId()) {
            $this->getShippingAddress();
            $this->getBillingAddress();
        }

        if ($quote->getCouponCode()) {
            $this->setCouponCode($quote->getCouponCode());
        }

        Mage::dispatchEvent(
            $this->_eventPrefix . '_merge_after',
            [
                $this->_eventObject => $this,
                'source' => $quote,
            ],
        );

        return $this;
    }

    /**
     * Whether there are recurring items
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function hasRecurringItems()
    {
        foreach ($this->getAllVisibleItems() as $item) {
            if ($item->getProduct() && $item->getProduct()->isRecurring()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Getter whether quote has nominal items
     * Can bypass treating virtual items as nominal
     *
     * @param  bool                $countVirtual
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function hasNominalItems($countVirtual = true)
    {
        foreach ($this->getAllVisibleItems() as $item) {
            if ($item->isNominal()) {
                if ((!$countVirtual) && $item->getProduct()->isVirtual()) {
                    continue;
                }

                return true;
            }
        }

        return false;
    }

    /**
     * Whether quote has nominal items only
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function isNominal()
    {
        foreach ($this->getAllVisibleItems() as $item) {
            if (!$item->isNominal()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Create recurring payment profiles basing on the current items
     *
     * @return Mage_Payment_Model_Recurring_Profile[]
     * @throws Exception
     */
    public function prepareRecurringPaymentProfiles()
    {
        if (!$this->getTotalsCollectedFlag()) {
            // Whoops! Make sure nominal totals must be calculated here.
            throw new Exception('Quote totals must be collected before this operation.');
        }

        $result = [];
        foreach ($this->getAllVisibleItems() as $item) {
            $product = $item->getProduct();
            if (is_object($product) && ($product->isRecurring())
                && $profile = Mage::getModel('sales/recurring_profile')->importProduct($product)
            ) {
                $profile->importQuote($this);
                $profile->importQuoteItem($item);
                $result[] = $profile;
            }
        }

        return $result;
    }

    /**
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _validateCouponCode()
    {
        $code = $this->getCouponCode();
        if (strlen($code)) {
            $addressHasCoupon = false;
            $addresses = $this->getAllAddresses();
            if (count($addresses) > 0) {
                foreach ($addresses as $address) {
                    if ($address->hasCouponCode()) {
                        $addressHasCoupon = true;
                    }
                }

                if (!$addressHasCoupon) {
                    $this->setCouponCode('');
                }
            }
        }

        return $this;
    }

    /**
     * Trigger collect totals after loading, if required
     *
     * @inheritDoc
     * @throws Mage_Core_Exception
     * @throws Throwable
     * @throws Zend_Db_Adapter_Exception
     */
    #[Override]
    protected function _afterLoad()
    {
        // The loaded row is the row of this instance now, also for the save below and for saves by load observers
        $this->bindToCurrentRow();

        // collect totals and save me, if required
        if ($this->getDataByKey('trigger_recollect') == 1) {
            $this->setTriggerRecollect(0)->getResource()->save($this);
            $this->collectTotals()->save();
        }

        return parent::_afterLoad();
    }

    #[Deprecated(message: 'after 1.4 beta1 - one page checkout responsibility')]
    public const CHECKOUT_METHOD_REGISTER  = 'register';

    public const CHECKOUT_METHOD_GUEST     = 'guest';

    public const CHECKOUT_METHOD_LOGIN_IN  = 'login_in';

    /**
     * Return quote checkout method code
     *
     * @param  bool   $originalMethod if true return defined method from beginning
     * @return string
     */
    #[Deprecated(message: 'after 1.4 beta1 it is checkout module responsibility')]
    public function getCheckoutMethod($originalMethod = false)
    {
        if ($this->getCustomerId() && !$originalMethod) {
            return self::CHECKOUT_METHOD_LOGIN_IN;
        }

        return $this->_getData('checkout_method');
    }

    /**
     * Check is allow Guest Checkout
     *
     * @return bool
     */
    #[Deprecated(message: 'after 1.4 beta1 it is checkout module responsibility')]
    public function isAllowedGuestCheckout()
    {
        return Mage::helper('checkout')->isAllowedGuestCheckout($this, $this->getStoreId());
    }

    /**
     * Prevent quote from saving
     *
     * @return $this
     */
    public function preventSaving()
    {
        $this->_preventSaving = true;
        return $this;
    }

    /**
     * Save quote with prevention checking
     *
     * @inheritDoc
     */
    #[Override]
    public function save()
    {
        if ($this->_preventSaving) {
            return $this;
        }

        return parent::save();
    }

    public function getCouponCode(): string
    {
        return (string) $this->_getData('coupon_code');
    }

    /**
     * @return $this
     */
    public function setCouponCode(?string $couponCode)
    {
        return $this->setData('coupon_code', $couponCode);
    }
    /**
     * @return null|(array | string)
     */
    public function getAppliedRuleIds()
    {
        return $this->getDataByKey('applied_rule_ids');
    }
    /**
     * @return null|string
     */
    public function getBaseCurrencyCode()
    {
        return $this->getDataByKey('base_currency_code');
    }
    /**
     * @return null|float
     */
    public function getBaseGrandTotal()
    {
        return $this->getDataByKey('base_grand_total');
    }
    /**
     * @return null|float
     */
    public function getBaseSubtotal()
    {
        return $this->getDataByKey('base_subtotal');
    }
    /**
     * @return null|float
     */
    public function getBaseSubtotalWithDiscount()
    {
        return $this->getDataByKey('base_subtotal_with_discount');
    }
    /**
     * @return null|float
     */
    public function getBaseToGlobalRate()
    {
        return $this->getDataByKey('base_to_global_rate');
    }
    /**
     * @return null|float
     */
    public function getBaseToQuoteRate()
    {
        return $this->getDataByKey('base_to_quote_rate');
    }
    /**
     * @return null|bool
     */
    public function getCanApplyMsrp()
    {
        return $this->getDataByKey('can_apply_msrp');
    }
    /**
     * @return null|bool
     */
    public function getChangedFlag()
    {
        return $this->getDataByKey('changed_flag');
    }
    /**
     * @return null|string
     */
    public function getConvertedAt()
    {
        return $this->getDataByKey('converted_at');
    }
    /**
     * @return null|string
     */
    public function getCustomerDob()
    {
        return $this->getDataByKey('customer_dob');
    }
    /**
     * @return null|string
     */
    public function getCustomerEmail()
    {
        return $this->getDataByKey('customer_email');
    }
    /**
     * @return null|string
     */
    public function getCustomerFirstname()
    {
        return $this->getDataByKey('customer_firstname');
    }
    /**
     * @return null|string
     */
    public function getCustomerGender()
    {
        return $this->getDataByKey('customer_gender');
    }
    /**
     * @return null|(null | int)
     */
    public function getCustomerId()
    {
        return $this->getDataByKey('customer_id');
    }
    /**
     * @return null|int
     */
    public function getCustomerIsGuest()
    {
        return $this->getDataByKey('customer_is_guest');
    }
    /**
     * @return null|string
     */
    public function getCustomerLastname()
    {
        return $this->getDataByKey('customer_lastname');
    }
    /**
     * @return null|string
     */
    public function getCustomerMiddlename()
    {
        return $this->getDataByKey('customer_middlename');
    }
    /**
     * @return null|string
     */
    public function getCustomerNote()
    {
        return $this->getDataByKey('customer_note');
    }
    /**
     * @return null|int
     */
    public function getCustomerNoteNotify()
    {
        return $this->getDataByKey('customer_note_notify');
    }
    /**
     * @return null|string
     */
    public function getCustomerPrefix()
    {
        return $this->getDataByKey('customer_prefix');
    }
    /**
     * @return null|string
     */
    public function getCustomerSuffix()
    {
        return $this->getDataByKey('customer_suffix');
    }
    /**
     * @return null|string
     */
    public function getCustomerTaxvat()
    {
        return $this->getDataByKey('customer_taxvat');
    }
    /**
     * @return null|string
     */
    public function getExtShippingInfo()
    {
        return $this->getDataByKey('ext_shipping_info');
    }
    /**
     * @return null|string
     */
    public function getForcedCurrency()
    {
        return $this->getDataByKey('forced_currency');
    }
    /**
     * @return null|int
     */
    public function getGiftMessageId()
    {
        return $this->getDataByKey('gift_message_id');
    }
    /**
     * @return null|string
     */
    public function getGlobalCurrencyCode()
    {
        return $this->getDataByKey('global_currency_code');
    }
    /**
     * @return null|float
     */
    public function getGrandTotal()
    {
        return $this->getDataByKey('grand_total');
    }
    /**
     * @return null|bool
     */
    public function getHasError()
    {
        return $this->getDataByKey('has_error');
    }
    /**
     * @return null|bool
     */
    public function getIgnoreOldQty()
    {
        return $this->getDataByKey('ignore_old_qty');
    }
    /**
     * @return null|bool
     */
    public function getInventoryProcessed()
    {
        return $this->getDataByKey('inventory_processed');
    }
    /**
     * @return null|int
     */
    public function getIsActive()
    {
        return $this->getDataByKey('is_active');
    }
    /**
     * @return null|int
     */
    public function getIsChanged()
    {
        return $this->getDataByKey('is_changed');
    }
    /**
     * @return null|bool
     */
    public function getIsCheckoutCart()
    {
        return $this->getDataByKey('is_checkout_cart');
    }
    /**
     * @return null|bool
     */
    public function getIsMultiPayment()
    {
        return $this->getDataByKey('is_multi_payment');
    }
    /**
     * @return null|int
     */
    public function getIsMultiShipping()
    {
        return $this->getDataByKey('is_multi_shipping');
    }
    /**
     * @return null|bool
     */
    public function getIsPersistent()
    {
        return $this->getDataByKey('is_persistent');
    }
    /**
     * @return null|bool
     */
    public function getIsSuperMode()
    {
        return $this->getDataByKey('is_super_mode');
    }
    /**
     * @return null|int
     */
    public function getItemsCount()
    {
        return $this->getDataByKey('items_count');
    }
    /**
     * @return null|float
     */
    public function getItemsQty()
    {
        return $this->getDataByKey('items_qty');
    }
    /**
     * @return null|string
     */
    public function getMethod()
    {
        return $this->getDataByKey('method');
    }
    /**
     * @return null|int
     */
    public function getOrigOrderId()
    {
        return $this->getDataByKey('orig_order_id');
    }
    /**
     * @return null|string
     */
    public function getPasswordHash()
    {
        return $this->getDataByKey('password_hash');
    }
    /**
     * @return null|string
     */
    public function getQuoteCurrencyCode()
    {
        return $this->getDataByKey('quote_currency_code');
    }
    /**
     * @return null|string
     */
    public function getRemoteIp()
    {
        return $this->getDataByKey('remote_ip');
    }
    /**
     * @return null|string
     */
    public function getReservedOrderId()
    {
        return $this->getDataByKey('reserved_order_id');
    }
    /**
     * @return null|string
     */
    public function getStoreCurrencyCode()
    {
        return $this->getDataByKey('store_currency_code');
    }
    /**
     * @return null|float
     */
    public function getStoreToBaseRate()
    {
        return $this->getDataByKey('store_to_base_rate');
    }
    /**
     * @return null|float
     */
    public function getStoreToQuoteRate()
    {
        return $this->getDataByKey('store_to_quote_rate');
    }
    /**
     * @return null|float
     */
    public function getSubtotal()
    {
        return $this->getDataByKey('subtotal');
    }
    /**
     * @return null|float
     */
    public function getSubtotalWithDiscount()
    {
        return $this->getDataByKey('subtotal_with_discount');
    }
    /**
     * @return null|array
     */
    public function getTaxesForItems()
    {
        return $this->getDataByKey('taxes_for_items');
    }
    /**
     * @return null|bool
     */
    public function getTotalsCollectedFlag()
    {
        return $this->getDataByKey('totals_collected_flag');
    }
    /**
     * @return null|int
     */
    public function getTriggerRecollect()
    {
        return $this->getDataByKey('trigger_recollect');
    }
    /**
     * @return null|bool
     */
    public function getUseCustomerBalance()
    {
        return $this->getDataByKey('use_customer_balance');
    }
    /**
     * @return null|bool
     */
    public function getUseRewardPoints()
    {
        return $this->getDataByKey('use_reward_points');
    }
    /**
     * @return null|float
     */
    public function getVirtualItemsQty()
    {
        return $this->getDataByKey('virtual_items_qty');
    }
    /**
     * @return null|Mage_Core_Model_Website
     */
    public function getWebsite()
    {
        return $this->getDataByKey('website');
    }
}
