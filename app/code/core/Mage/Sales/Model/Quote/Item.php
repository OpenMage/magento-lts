<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */
/**
 * Sales Quote Item Model
 *
 * @package    Mage_Sales
 *
 * @method Mage_Sales_Model_Resource_Quote_Item            _getResource()
 * @method float                                           getBaseDiscountAmount()
 * @method float                                           getBaseRowTotal()
 * @method float                                           getBaseRowTotalInclTax()
 * @method float                                           getBaseTaxBeforeDiscount()
 * @method float                                           getBaseWeeeTaxAppliedAmount()
 * @method float                                           getBaseWeeeTaxAppliedRowAmount()
 * @method float                                           getBaseWeeeTaxDisposition()
 * @method float                                           getBaseWeeeTaxRowDisposition()
 * @method Mage_Sales_Model_Resource_Quote_Item_Collection getCollection()
 * @method float                                           getCustomPrice()
 * @method float                                           getDiscountAmount()
 * @method float                                           getDiscountPercent()
 * @method int                                             getFreeShipping()
 * @method bool                                            getHasConfigurationUnavailableError()
 * @method string                                          getName()
 * @method int                                             getNoDiscount()
 * @method float                                           getOriginalCustomPrice()
 * @method int                                             getParentItemId()
 * @method int                                             getProductId()
 * @method Mage_Sales_Model_Resource_Quote_Item            getResource()
 * @method Mage_Sales_Model_Resource_Quote_Item_Collection getResourceCollection()
 * @method float                                           getRowTotal()
 * @method float                                           getRowTotalInclTax()
 * @method float                                           getRowTotalWithDiscount()
 * @method float                                           getRowWeight()
 * @method int                                             getStoreId()
 * @method float                                           getTaxBeforeDiscount()
 * @method float                                           getTaxPercent()
 * @method string                                          getWeeeTaxApplied()
 * @method float                                           getWeeeTaxAppliedAmount()
 * @method float                                           getWeeeTaxAppliedRowAmount()
 * @method float                                           getWeeeTaxDisposition()
 * @method float                                           getWeeeTaxRowDisposition()
 * @method $this                                           setAdditionalData(string $value)
 * @method $this                                           setAppliedRuleIds(string $value)
 * @method $this                                           setBackorders(float $value)
 * @method $this                                           setBaseCost(float $value)
 * @method $this                                           setBaseDiscountAmount(float $value)
 * @method $this                                           setBaseHiddenTaxAmount(float $value)
 * @method $this                                           setBasePrice(float $value)
 * @method $this                                           setBasePriceInclTax(float $value)
 * @method $this                                           setBaseRowTotal(float $value)
 * @method $this                                           setBaseRowTotalInclTax(float $value)
 * @method $this                                           setBaseRowTotalWithDiscount(float $value)
 * @method $this                                           setBaseTaxAmount(float $value)
 * @method $this                                           setBaseTaxBeforeDiscount(float $value)
 * @method $this                                           setBaseWeeeTaxAppliedAmount(float $value)
 * @method $this                                           setBaseWeeeTaxAppliedRowAmount(float $value)
 * @method $this                                           setBaseWeeeTaxDisposition(float $value)
 * @method $this                                           setBaseWeeeTaxRowDisposition(float $value)
 * @method $this                                           setDescription(string $value)
 * @method $this                                           setDiscountAmount(float $value)
 * @method $this                                           setDiscountPercent(float $value)
 * @method $this                                           setFreeShipping(int $value)
 * @method $this                                           setGiftMessage(string $value)
 * @method $this                                           setGiftMessageId(int $value)
 * @method $this                                           setHasConfigurationUnavailableError(bool $value)
 * @method $this                                           setHiddenTaxAmount(float $value)
 * @method $this                                           setIsQtyDecimal(int $value)
 * @method $this                                           setIsRecurring(int $value)
 * @method $this                                           setIsVirtual(int $value)
 * @method $this                                           setMultishippingQty(int $value)
 * @method $this                                           setName(string $value)
 * @method $this                                           setNoDiscount(int $value)
 * @method $this                                           setOriginalCustomPrice(float $value)
 * @method $this                                           setParentItemId(int $value)
 * @method $this                                           setParentProductId(int $value)
 * @method $this                                           setPriceInclTax(float $value)
 * @method $this                                           setProductId(int $value)
 * @method $this                                           setProductOrderOptions(array $value)
 * @method $this                                           setProductType(string $value)
 * @method $this                                           setQtyToAdd(float $value)
 * @method $this                                           setQuoteId(int $value)
 * @method $this                                           setQuoteItemId(int $value)
 * @method $this                                           setQuoteMessage(string $value)
 * @method $this                                           setQuoteMessageIndex(string $value)
 * @method $this                                           setRedirectUrl(string $value)
 * @method $this                                           setRowTotal(float $value)
 * @method $this                                           setRowTotalInclTax(float $value)
 * @method $this                                           setRowTotalWithDiscount(float $value)
 * @method $this                                           setRowWeight(float $value)
 * @method $this                                           setSku(string $value)
 * @method $this                                           setStoreId(int $value)
 * @method $this                                           setTaxAmount(float $value)
 * @method $this                                           setTaxBeforeDiscount(float $value)
 * @method $this                                           setTaxClassId(int $value)
 * @method $this                                           setTaxPercent(float $value)
 * @method $this                                           setWeeeTaxApplied(string $value)
 * @method $this                                           setWeeeTaxAppliedAmount(float $value)
 * @method $this                                           setWeeeTaxAppliedRowAmount(float $value)
 * @method $this                                           setWeeeTaxDisposition(float $value)
 * @method $this                                           setWeeeTaxRowDisposition(float $value)
 * @method $this                                           setWeight(float $value)
 * @method $this                                           unsHasConfigurationUnavailableError()
 */
class Mage_Sales_Model_Quote_Item extends Mage_Sales_Model_Quote_Item_Abstract
{
    /**
     * Prefix of model events names
     *
     * @var string
     */
    protected $_eventPrefix = 'sales_quote_item';

    /**
     * Parameter name in event
     *
     * In observe method you can use $observer->getEvent()->getObject() in this case
     *
     * @var string
     */
    protected $_eventObject = 'item';

    /**
     * Quote model object
     *
     * @var null|Mage_Sales_Model_Quote
     */
    protected $_quote;

    /**
     * Item options array
     *
     * @var array
     */
    protected $_options = [];

    /**
     * Item options by code cache
     *
     * @var array
     */
    protected $_optionsByCode = [];

    /**
     * Not Represent options
     *
     * @var array
     */
    protected $_notRepresentOptions = ['info_buyRequest'];

    /**
     * Flag stating that options were successfully saved
     */
    protected $_flagOptionsSaved = null;

    /**
     * Array of errors associated with this quote item
     *
     * @var Mage_Sales_Model_Status_List
     */
    protected $_errorInfos = null;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('sales/quote_item');
        $this->_errorInfos = Mage::getModel('sales/status_list');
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
     * Quote Item Before Save prepare data process
     *
     * @return $this
     */
    #[Override]
    protected function _beforeSave()
    {
        parent::_beforeSave();
        $this->setIsVirtual($this->getProduct()->getIsVirtual());
        if ($this->getQuote()) {
            $this->setQuoteId($this->getQuote()->getId());
        }

        return $this;
    }

    /**
     * Declare quote model object
     *
     * @return $this
     */
    public function setQuote(Mage_Sales_Model_Quote $quote)
    {
        $this->_quote = $quote;
        if ($this->getQuoteId() != $quote->getId()) {
            $this->setQuoteId($quote->getId());
        }

        return $this;
    }

    /**
     * Retrieve quote model object
     *
     * @return Mage_Sales_Model_Quote
     */
    public function getQuote()
    {
        $this->_quote ??= Mage::getModel('sales/quote')->load($this->getQuoteId());

        return $this->_quote;
    }

    /**
     * Prepare quantity
     *
     * @param  float|int $qty
     * @return float|int
     */
    protected function _prepareQty($qty)
    {
        $qty = Mage::app()->getLocale()->getNumber($qty);
        return ($qty > 0) ? $qty : 1;
    }

    /**
     * Get Magento App instance
     *
     * @return Mage_Core_Model_App
     */
    protected function _getApp()
    {
        return Mage::app();
    }

    /**
     * Adding quantity to quote item
     *
     * @param  float $qty
     * @return $this
     */
    public function addQty($qty)
    {
        $oldQty = $this->getQty();
        $qty = $this->_prepareQty($qty);

        /**
         * We can't modify quontity of existing items which have parent
         * This qty declared just once duering add process and is not editable
         */
        if (!$this->getParentItem() || !$this->getId()) {
            $this->setQtyToAdd($qty);
            $this->setQty($oldQty + $qty);
        }

        return $this;
    }

    /**
     * Declare quote item quantity
     *
     * @param  float $qty
     * @return $this
     */
    public function setQty($qty)
    {
        $qty = $this->_prepareQty($qty);
        // An item inside a bundle or configurable product always has the quantity its parent declares
        $declaredQty = $this->getDeclaredChildQty();
        if ($declaredQty !== null) {
            $qty = $declaredQty;
        }

        $oldQty = $this->_getData('qty');
        $this->setData('qty', $qty);

        Mage::dispatchEvent('sales_quote_item_qty_set_after', ['item' => $this]);

        if ($this->getQuote() && $this->getQuote()->getIgnoreOldQty()) {
            return $this;
        }

        if ($this->getUseOldQty()) {
            $this->setData('qty', $declaredQty ?? $oldQty);
        }

        return $this;
    }

    /**
     * Retrieve the quantity of this child item per unit of its parent, as declared when it was added
     *
     * A bundle declares it in the selection_qty_<selection id> option of the parent item, and a configurable
     * product in its product_qty_<child product id> option. The cart only lets the customer change the
     * quantity of the parent, and a fixed-price bundle is priced from the declared quantities, so the
     * child item must not differ from them.
     *
     * @return null|float null when the item has no parent, or the parent declares no quantity for it
     */
    public function getDeclaredChildQty()
    {
        $parentItem = $this->getParentItem();
        if (!$parentItem instanceof Mage_Sales_Model_Quote_Item) {
            return null;
        }

        $declaredOption = null;
        $selectionOption = $this->getOptionByCode('selection_id');
        if ($selectionOption !== null) {
            $declaredOption = $parentItem->getOptionByCode('selection_qty_' . $selectionOption->getValue());
        }

        $declaredOption ??= $parentItem->getOptionByCode('product_qty_' . $this->getProductId());
        if ($declaredOption === null) {
            return null;
        }

        $declaredQty = (float) $declaredOption->getValue();
        return $declaredQty > 0 ? $declaredQty : null;
    }

    /**
     * Retrieve option product with Qty
     *
     * Return array
     * 'qty'        => the qty
     * 'product'    => the product model
     *
     * @return array
     */
    public function getQtyOptions()
    {
        $qtyOptions = $this->getDataByKey('qty_options');
        if (is_null($qtyOptions)) {
            $productIds = [];
            $qtyOptions = [];
            foreach ($this->getOptions() as $option) {
                /** @var Mage_Sales_Model_Quote_Item_Option $option */
                if (is_object($option->getProduct())
                    && $option->getProduct()->getId() != $this->getProduct()->getId()
                ) {
                    $productIds[$option->getProduct()->getId()] = $option->getProduct()->getId();
                }
            }

            foreach ($productIds as $productId) {
                $option = $this->getOptionByCode('product_qty_' . $productId);
                if ($option) {
                    $qtyOptions[$productId] = $option;
                }
            }

            $this->setData('qty_options', $qtyOptions);
        }

        return $qtyOptions;
    }

    /**
     * Set option product with Qty
     *
     * @param  array $qtyOptions
     * @return $this
     */
    public function setQtyOptions($qtyOptions)
    {
        return $this->setData('qty_options', $qtyOptions);
    }

    /**
     * Setup product for quote item
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     */
    public function setProduct($product)
    {
        if ($this->getQuote()) {
            $product->setStoreId($this->getQuote()->getStoreId());
            $product->setCustomerGroupId($this->getQuote()->getCustomerGroupId());
        }

        $this->setData('product', $product)
            ->setProductId($product->getId())
            ->setProductType($product->getTypeId())
            ->setSku($this->getProduct()->getSku())
            ->setName($product->getName())
            ->setWeight($this->getProduct()->getWeight())
            ->setTaxClassId($product->getTaxClassId())
            ->setBaseCost($product->getCost())
            ->setIsRecurring($product->getIsRecurring());

        if ($product->getStockItem()) {
            $this->setIsQtyDecimal($product->getStockItem()->getIsQtyDecimal());
        }

        Mage::dispatchEvent('sales_quote_item_set_product', [
            'product' => $product,
            'quote_item' => $this,
        ]);

        return $this;
    }

    /**
     * Check product representation in item
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    public function representProduct($product)
    {
        $itemProduct = $this->getProduct();
        if (!$product || $itemProduct->getId() != $product->getId()) {
            return false;
        }

        /**
         * Check maybe product is planned to be a child of some quote item - in this case we limit search
         * only within same parent item
         */
        $stickWithinParent = $product->getStickWithinParent();
        if ($stickWithinParent && $this->getParentItem() !== $stickWithinParent) {
            return false;
        }

        // Check options
        $itemOptions = $this->getOptionsByCode();
        $productOptions = $product->getCustomOptions();

        if (!$this->compareOptions($itemOptions, $productOptions)) {
            return false;
        }

        return $this->compareOptions($productOptions, $itemOptions);
    }

    /**
     * Check if two options array are identical
     * First options array is prerogative
     * Second options array checked against first one
     *
     * @param  array $options1
     * @param  array $options2
     * @return bool
     */
    public function compareOptions($options1, $options2)
    {
        foreach ($options1 as $option) {
            $code = $option->getCode();
            if (in_array($code, $this->_notRepresentOptions)) {
                continue;
            }

            if (!isset($options2[$code])
                || ($options2[$code]->getValue() === null)
                || $options2[$code]->getValue() != $option->getValue()
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compare item
     *
     * @param  Mage_Sales_Model_Quote_Item_Abstract $item
     * @return bool
     */
    public function compare($item)
    {
        if ($this->getProductId() != $item->getProductId()) {
            return false;
        }

        foreach ($this->getOptions() as $option) {
            if (in_array($option->getCode(), $this->_notRepresentOptions)
                && !$item->getProduct()->hasCustomOptions()
            ) {
                continue;
            }

            if ($itemOption = $item->getOptionByCode($option->getCode())) {
                $itemOptionValue = $itemOption->getValue();
                $optionValue = $option->getValue();

                // dispose of some options params, that can cramp comparing of arrays
                if (is_string($itemOptionValue) && is_string($optionValue)) {
                    try {
                        /**
                         * @var Mage_Core_Helper_UnserializeArray $parser
                         * @var Mage_Core_Helper_String           $stringHelper
                         */
                        $parser = Mage::helper('core/unserializeArray');
                        $stringHelper = Mage::helper('core/string');

                        // only ever try to unserialize, if it looks like a serialized array
                        $_itemOptionValue = $stringHelper->isSerializedArrayOrObject($itemOptionValue) ? $parser->unserialize($itemOptionValue) : $itemOptionValue;
                        $_optionValue = $stringHelper->isSerializedArrayOrObject($optionValue) ? $parser->unserialize($optionValue) : $optionValue;

                        if (is_array($_itemOptionValue) && is_array($_optionValue)) {
                            $itemOptionValue = $_itemOptionValue;
                            $optionValue = $_optionValue;
                            // looks like it does not break bundle selection qty
                            foreach (['qty', 'uenc', 'form_key', 'item', 'original_qty'] as $key) {
                                unset($itemOptionValue[$key], $optionValue[$key]);
                            }
                        }
                    } catch (Exception $exception) {
                        Mage::logException($exception);
                    }
                }

                if ($itemOptionValue != $optionValue) {
                    return false;
                }
            } else {
                return false;
            }
        }

        return true;
    }

    /**
     * Get item product type
     *
     * @return string
     */
    public function getProductType()
    {
        if ($option = $this->getOptionByCode('product_type')) {
            return $option->getValue();
        }

        if ($product = $this->getProduct()) {
            return $product->getTypeId();
        }

        return $this->_getData('product_type');
    }

    /**
     * Return real product type of item
     *
     * @return string
     */
    public function getRealProductType()
    {
        return $this->_getData('product_type');
    }

    /**
     * Convert Quote Item to array
     *
     * @return array
     */
    #[Override]
    public function toArray(array $arrAttributes = [])
    {
        $data = parent::toArray($arrAttributes);

        if ($product = $this->getProduct()) {
            $data['product'] = $product->toArray();
        }

        return $data;
    }

    /**
     * Initialize quote item options
     *
     * @param  array $options
     * @return $this
     */
    public function setOptions($options)
    {
        foreach ($options as $option) {
            $this->addOption($option);
        }

        return $this;
    }

    /**
     * Get all item options
     *
     * @return array
     */
    public function getOptions()
    {
        return $this->_options;
    }

    /**
     * Get all item options as array with codes in array key
     *
     * @return array
     */
    public function getOptionsByCode()
    {
        return $this->_optionsByCode;
    }

    /**
     * Add option to item
     *
     * @param  array|Mage_Sales_Model_Quote_Item_Option|Varien_Object $option
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addOption($option)
    {
        if (is_array($option)) {
            $option = Mage::getModel('sales/quote_item_option')->setData($option)
                ->setItem($this);
        } elseif ($option instanceof Mage_Sales_Model_Quote_Item_Option) {
            $option->setItem($this);
        } elseif ($option instanceof Varien_Object) {
            $option = Mage::getModel('sales/quote_item_option')->setData($option->getData())
                ->setProduct($option->getProduct())
                ->setItem($this);
        } else {
            Mage::throwException(Mage::helper('sales')->__('Invalid item option format.'));
        }

        if ($exOption = $this->getOptionByCode($option->getCode())) {
            $exOption->addData($option->getData());
        } else {
            $this->_addOptionCode($option);
            $this->_options[] = $option;
        }

        return $this;
    }

    /**
     * Can specify specific actions for ability to change given quote options values
     * Example: cataloginventory decimal qty validation may change qty to int,
     * so need to change quote item qty option value.
     *
     * @param  null|float|int $value
     * @return $this
     */
    public function updateQtyOption(Varien_Object $option, $value)
    {
        $optionProduct = $option->getProduct();
        $options = $this->getQtyOptions();

        if (isset($options[$optionProduct->getId()])) {
            $options[$optionProduct->getId()]->setValue($value);
        }

        $this->getProduct()->getTypeInstance(true)
            ->updateQtyOption($this->getOptions(), $option, $value, $this->getProduct());

        return $this;
    }

    /**
     *Remove option from item options
     *
     * @param  string $code
     * @return $this
     */
    public function removeOption($code)
    {
        $option = $this->getOptionByCode($code);
        if ($option) {
            $option->isDeleted(true);
        }

        return $this;
    }

    /**
     * Register option code
     *
     * @param  Mage_Sales_Model_Quote_Item_Option $option
     * @return $this
     */
    protected function _addOptionCode($option)
    {
        if (!isset($this->_optionsByCode[$option->getCode()])) {
            $this->_optionsByCode[$option->getCode()] = $option;
        } else {
            Mage::throwException(Mage::helper('sales')->__('An item option with code %s already exists.', $option->getCode()));
        }

        return $this;
    }

    /**
     * Get item option by code
     *
     * @param  string                                  $code
     * @return null|Mage_Sales_Model_Quote_Item_Option
     */
    public function getOptionByCode($code)
    {
        if (isset($this->_optionsByCode[$code]) && !$this->_optionsByCode[$code]->isDeleted()) {
            return $this->_optionsByCode[$code];
        }

        return null;
    }

    /**
     * Checks that item model has data changes.
     * Call save item options if model isn't need to save in DB
     *
     * @return bool
     */
    #[Override]
    protected function _hasModelChanged()
    {
        if (!$this->hasDataChanges()) {
            return false;
        }

        return $this->_getResource()->hasDataChanged($this);
    }

    /**
     * Save item options
     *
     * @return $this
     */
    protected function _saveItemOptions()
    {
        foreach ($this->_options as $index => $option) {
            if ($option->isDeleted()) {
                // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                $option->delete();
                unset($this->_options[$index]);
                unset($this->_optionsByCode[$option->getCode()]);
            } else {
                // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                $option->save();
            }
        }

        $this->_flagOptionsSaved = true; // Report to watchers that options were saved

        return $this;
    }

    /**
     * Save model plus its options
     * Ensures saving options in case when resource model was not changed
     */
    #[Override]
    public function save()
    {
        $hasDataChanges = $this->hasDataChanges();
        $this->_flagOptionsSaved = false;

        parent::save();

        if ($hasDataChanges && !$this->_flagOptionsSaved) {
            $this->_saveItemOptions();
        }

        return $this;
    }

    /**
     * Save item options after item saved
     *
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave()
    {
        $this->_saveItemOptions();
        return parent::_afterSave();
    }

    /**
     * Clone quote item
     */
    #[Override]
    public function __clone()
    {
        parent::__clone();
        $options = $this->getOptions();
        $this->_quote = null;
        $this->_options = [];
        $this->_optionsByCode = [];
        foreach ($options as $option) {
            $this->addOption(clone $option);
        }
    }

    /**
     * Returns formatted buy request - object, holding request received from
     * product view page with keys and options for configured product
     *
     * @return Varien_Object
     */
    public function getBuyRequest()
    {
        $option = $this->getOptionByCode('info_buyRequest');
        $buyRequest = new Varien_Object($option ? unserialize($option->getValue(), ['allowed_classes' => false]) : null);

        // Overwrite standard buy request qty, because item qty could have changed since adding to quote
        $buyRequest->setOriginalQty($buyRequest->getQty())
            ->setQty($this->getQty() * 1);

        return $buyRequest;
    }

    /**
     * Sets flag, whether this quote item has some error associated with it.
     *
     * @param  bool  $flag
     * @return $this
     */
    protected function _setHasError($flag)
    {
        return $this->setData('has_error', $flag);
    }

    /**
     * Sets flag, whether this quote item has some error associated with it.
     * When TRUE - also adds 'unknown' error information to list of quote item errors.
     * When FALSE - clears whole list of quote item errors.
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
     * Clears list of errors, associated with this quote item.
     * Also automatically removes error-flag from oneself.
     *
     * @return $this
     */
    protected function _clearErrorInfo()
    {
        $this->_errorInfos->clear();
        $this->_setHasError(false);
        return $this;
    }

    /**
     * Adds error information to the quote item.
     * Automatically sets error flag.
     *
     * @param  null|string        $origin         Usually a name of module, that embeds error
     * @param  null|int           $code           Error code, unique for origin, that sets it
     * @param  null|string        $message        Error message
     * @param  null|Varien_Object $additionalData Any additional data, that caller would like to store
     * @return $this
     */
    public function addErrorInfo($origin = null, $code = null, $message = null, $additionalData = null)
    {
        $this->_errorInfos->addItem($origin, $code, $message, $additionalData);
        if ($message !== null) {
            $this->setMessage($message);
        }

        $this->_setHasError(true);

        return $this;
    }

    /**
     * Retrieves all error infos, associated with this item
     *
     * @return array
     */
    public function getErrorInfos()
    {
        return $this->_errorInfos->getItems();
    }

    /**
     * Removes error infos, that have parameters equal to passed in $params.
     * $params can have following keys (if not set - then any item is good for this key):
     *   'origin', 'code', 'message'
     *
     * @param  array $params
     * @return $this
     */
    public function removeErrorInfosByParams($params)
    {
        $removedItems = $this->_errorInfos->removeItemsByParams($params);
        foreach ($removedItems as $item) {
            if ($item['message'] !== null) {
                $this->removeMessageByText($item['message']);
            }
        }

        if (!$this->_errorInfos->getItems()) {
            $this->_setHasError(false);
        }

        return $this;
    }
    /**
     * @return null|string
     */
    public function getAdditionalData()
    {
        return $this->getDataByKey('additional_data');
    }
    /**
     * @return null|(null | string)
     */
    public function getAppliedRuleIds()
    {
        return $this->getDataByKey('applied_rule_ids');
    }
    /**
     * @return null|float
     */
    public function getBaseCost()
    {
        return $this->getDataByKey('base_cost');
    }
    /**
     * @return null|float
     */
    public function getBaseHiddenTaxAmount()
    {
        return $this->getDataByKey('base_hidden_tax_amount');
    }
    /**
     * @return null|float
     */
    public function getBasePrice()
    {
        return $this->getDataByKey('base_price');
    }
    /**
     * @return null|float
     */
    public function getBasePriceInclTax()
    {
        return $this->getDataByKey('base_price_incl_tax');
    }
    /**
     * @return null|float
     */
    public function getCost()
    {
        return $this->getDataByKey('cost');
    }
    /**
     * @return null|string
     */
    public function getDescription()
    {
        return $this->getDataByKey('description');
    }
    /**
     * @return null|int
     */
    public function getGiftMessageId()
    {
        return $this->getDataByKey('gift_message_id');
    }
    /**
     * @return null|bool
     */
    public function getHasError()
    {
        return $this->getDataByKey('has_error');
    }
    /**
     * @return null|float
     */
    public function getHiddenTaxAmount()
    {
        return $this->getDataByKey('hidden_tax_amount');
    }
    /**
     * @return null|int
     */
    public function getIsQtyDecimal()
    {
        return $this->getDataByKey('is_qty_decimal');
    }
    /**
     * @return null|int
     */
    public function getIsVirtual()
    {
        return $this->getDataByKey('is_virtual');
    }
    /**
     * @return null|int
     */
    public function getItemId()
    {
        return $this->getDataByKey('item_id');
    }
    /**
     * @return null|int
     */
    public function getMultishippingQty()
    {
        return $this->getDataByKey('multishipping_qty');
    }
    /**
     * @return null|float
     */
    public function getPriceInclTax()
    {
        return $this->getDataByKey('price_incl_tax');
    }
    /**
     * @return null|float
     */
    public function getQtyToAdd()
    {
        return $this->getDataByKey('qty_to_add');
    }
    /**
     * @return null|int
     */
    public function getQuoteId()
    {
        return $this->getDataByKey('quote_id');
    }
    /**
     * @return null|string
     */
    public function getRedirectUrl()
    {
        return $this->getDataByKey('redirect_url');
    }
    /**
     * @return null|string
     */
    public function getSku()
    {
        return $this->getDataByKey('sku');
    }
    /**
     * @return null|bool
     */
    public function getUseOldQty()
    {
        return $this->getDataByKey('use_old_qty');
    }
    /**
     * @return null|float
     */
    public function getWeight()
    {
        return $this->getDataByKey('weight');
    }
}
