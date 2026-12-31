<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */
/**
 * Catalog product model
 *
 * @package    Mage_Catalog
 *
 * @method Mage_Catalog_Model_Resource_Product            _getResource()
 * @method Mage_Catalog_Model_Resource_Product_Collection getCollection()
 * @method Mage_Catalog_Model_Resource_Product            getResource()
 * @method bool                                           hasCategoryIds()
 * @method bool                                           hasChildrenProducts()
 * @method bool                                           hasConfigurableImagesFallbackArray()
 * @method bool                                           hasCrossSellProductIds()
 * @method bool                                           hasCrossSellProducts()
 * @method bool                                           hasCustomerGroupId()
 * @method bool                                           hasIsRecurring()
 * @method bool                                           hasMediaAttributes()
 * @method bool                                           hasMsrpEnabled()
 * @method bool                                           hasOptionsValidationFail()
 * @method bool                                           hasPreconfiguredValues()
 * @method bool                                           hasRelatedProductIds()
 * @method bool                                           hasRelatedProducts()
 * @method bool                                           hasStoreIds()
 * @method bool                                           hasUpSellProductIds()
 * @method bool                                           hasUpSellProducts()
 * @method bool                                           hasUrlDataObject()
 * @method bool                                           hasWebsiteIds()
 * @method bool                                           hasWishlistStoreId()
 * @method $this                                          setAddToCartUrl(string $value)
 * @method $this                                          setAffectedCategoryIds(array $value)
 * @method $this                                          setAllowedInRss(bool $value)
 * @method $this                                          setAllowedPriceInRss(bool $value)
 * @method $this                                          setAppliedRates(array $value)
 * @method $this                                          setAttributeSetId(int $value)
 * @method $this                                          setBundleOptionsData(array $value)
 * @method $this                                          setBundleSelectionsData(array $value)
 * @method $this                                          setCanSaveBundleSelections(bool $value)
 * @method $this                                          setCanSaveCustomOptions(bool $value)
 * @method $this                                          setCartQty(float $value)
 * @method $this                                          setCategory(Mage_Catalog_Model_Category $value)
 * @method $this                                          setChildAttributeLabelMapping(array $value)
 * @method $this                                          setChildrenProducts(Mage_Catalog_Model_Product[] $value)
 * @method $this                                          setConfigurableImagesFallbackArray(array $value)
 * @method $this                                          setConfigurablePrice(float $value)
 * @method $this                                          setConfigureMode(bool $value)
 * @method $this                                          setCrossSellLinkData(array $value)
 * @method $this                                          setCrossSellProductIds(array $value)
 * @method $this                                          setCrossSellProducts(array $value)
 * @method $this                                          setCrosssellReadonly(bool $value)
 * @method $this                                          setCustomerGroupId(int $value)
 * @method $this                                          setDisableAddToCart(bool $value)
 * @method $this                                          setDoNotUseCategoryId(bool $value)
 * @method $this                                          setDownloadableData(array $value)
 * @method $this                                          setDownloadableLinks(Mage_Downloadable_Model_Link[] $value)
 * @method $this                                          setDownloadableSamples(Mage_Downloadable_Model_Resource_Sample_Collection $value)
 * @method $this                                          setExcludeUrlRewrite(bool $value)
 * @method $this                                          setGroupedLinkData(array $value)
 * @method $this                                          setHasError(bool $value)
 * @method $this                                          setHasOptions(bool $value)
 * @method $this                                          setIsChangedCategories(bool $value)
 * @method $this                                          setIsChangedWebsites(bool $value)
 * @method $this                                          setIsCustomOptionChanged(bool $value)
 * @method $this                                          setIsDuplicate(bool $value)
 * @method $this                                          setIsInStock(bool $value)
 * @method $this                                          setIsMassupdate(bool $value)
 * @method $this                                          setIsQtyDecimal(int $value)
 * @method $this                                          setIsRelationsChanged(bool $value)
 * @method $this                                          setIsSalable(bool $value)
 * @method $this                                          setIsSuperMode(bool $value)
 * @method $this                                          setLinksExist(bool $value)
 * @method $this                                          setLinksPurchasedSeparately(bool $value)
 * @method $this                                          setListSwatchAttrStockValues(array $value)
 * @method $this                                          setListSwatchAttrValues(array $value)
 * @method $this                                          setMediaAttributes(array $value)
 * @method $this                                          setMediaGallery(array $value)
 * @method $this                                          setNeedStoreForReindex(bool $value)
 * @method $this                                          setOption(Mage_Bundle_Model_Option $value)
 * @method $this                                          setOptionsValidationFail(bool $value)
 * @method $this                                          setOriginalId(int $value)
 * @method $this                                          setParentId(bool $value)
 * @method $this                                          setParentIds(array $value)
 * @method $this                                          setParentProductIds(array $value)
 * @method $this                                          setPrice(float $value)
 * @method $this                                          setProductOptions(array $value)
 * @method $this                                          setProductTags(Mage_Tag_Model_Resource_Tag_Collection $value)
 * @method $this                                          setProductUrl(string $value)
 * @method $this                                          setQty(float $value)
 * @method $this                                          setQuoteItemPrice(float $value)
 * @method $this                                          setQuoteItemQty(int $value)
 * @method $this                                          setQuoteItemRowTotal(float $value)
 * @method $this                                          setQuoteQty(float $value)
 * @method $this                                          setRatingSummary(Varien_Object $summary)
 * @method $this                                          setRatingVotes(Mage_Rating_Model_Resource_Rating_Option_Vote_Collection $value)
 * @method $this                                          setRealPriceHtml(string $value)
 * @method $this                                          setRelatedLinkData(array $value)
 * @method $this                                          setRelatedProductIds(array $value)
 * @method $this                                          setRelatedProducts(array $value)
 * @method $this                                          setRequestPath(string $value)
 * @method $this                                          setRequiredOptions(bool $value)
 * @method $this                                          setShortDescription(string $value)
 * @method $this                                          setSkipCheckRequiredOption(bool $value)
 * @method $this                                          setSkipImagesOnDuplicate(bool $value)
 * @method $this                                          setSku(string $value)
 * @method $this                                          setStatus(int $store)
 * @method $this                                          setStockData(array $value)
 * @method $this                                          setStore(int $store)
 * @method $this                                          setStoreId(int $store)
 * @method $this                                          setStoreIds(array $storeIds)
 * @method $this                                          setSwatchPrices(array $value)
 * @method $this                                          setTaxPercent(null|float $value)
 * @method $this                                          setTypeHasOptions(bool $value)
 * @method $this                                          setTypeHasRequiredOptions(bool $value)
 * @method $this                                          setTypeId(int $value)
 * @method $this                                          setUpSellLinkData(array $value)
 * @method $this                                          setUpSellProductIds(array $value)
 * @method $this                                          setUpSellProducts(array $value)
 * @method $this                                          setUrlDataObject(Varien_Object $value)
 * @method $this                                          setUrlKey(string $value)
 * @method $this                                          setUrlPath(string $value)
 * @method $this                                          setVisibility(int $value)
 * @method $this                                          setWebsiteId(int $getWebsiteId)
 * @method $this                                          setWebsiteIds(array $value)
 * @method $this                                          setWishlistStoreId(int $value)
 * @method $this                                          unsRecurringProfile()
 * @method $this                                          unsSkipCheckRequiredOption()
 */
class Mage_Catalog_Model_Product extends Mage_Catalog_Model_Abstract
{
    /**
     * Entity code.
     * Can be used as part of method name for entity processing
     */
    public const ENTITY          = 'catalog_product';

    public const CACHE_TAG       = 'catalog_product';

    protected $_cacheTag         = 'catalog_product';

    protected $_eventPrefix      = 'catalog_product';

    protected $_eventObject      = 'product';

    protected $_canAffectOptions = false;

    /**
     * Product type instance
     *
     * @var null|false|Mage_Catalog_Model_Product_Type_Abstract
     */
    protected $_typeInstance            = null;

    /**
     * Product type instance as singleton
     */
    protected $_typeInstanceSingleton   = null;

    /**
     * Product link instance
     *
     * @var null|Mage_Catalog_Model_Product_Link
     */
    protected $_linkInstance;

    /**
     * Product object customization (not stored in DB)
     *
     * @var array
     */
    protected $_customOptions = [];

    /**
     * Product Url Instance
     *
     * @var null|Mage_Catalog_Model_Product_Url
     */
    protected $_urlModel = null;

    protected static $_url;

    protected static $_urlRewrite;

    protected $_errors = [];

    protected $_optionInstance;

    protected $_options = [];

    /**
     * Product reserved attribute codes
     */
    protected $_reservedAttributes;

    /**
     * Flag for available duplicate function
     *
     * @var bool
     */
    protected $_isDuplicable = true;

    /**
     * Flag for get Price function
     *
     * @var bool
     */
    protected $_calculatePrice = true;

    /**
     * @var null|Mage_CatalogInventory_Model_Stock_Item
     */
    protected $_stockItem;

    /**
     * @var Mage_Review_Model_Review_Summary[]
     */
    protected $_reviewSummary = [];

    protected ?string $locale = null;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('catalog/product');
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
     * Retrieve Store Id
     *
     * @return int
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getStoreId()
    {
        if ($this->hasData('store_id')) {
            return (int) $this->getDataByKey('store_id');
        }

        return Mage::app()->getStore()->getId();
    }

    /**
     * Get collection instance
     *
     * @return Mage_Catalog_Model_Resource_Product_Collection
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    #[Override]
    public function getResourceCollection()
    {
        if (empty($this->_resourceCollectionName)) {
            Mage::throwException(Mage::helper('catalog')->__('The model collection resource name is not defined.'));
        }

        /** @var Mage_Catalog_Model_Resource_Product_Collection $collection */
        $collection = Mage::getResourceModel($this->_resourceCollectionName);
        $collection->setStoreId($this->getStoreId());
        return $collection;
    }

    /**
     * Get product url model
     *
     * @return Mage_Catalog_Model_Product_Url
     */
    public function getUrlModel()
    {
        $this->_urlModel ??= Mage::getSingleton('catalog/factory')->getProductUrlInstance();

        return $this->_urlModel;
    }

    /**
     * Validate Product Data
     *
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Model_Entity_Attribute_Exception
     * @todo implement full validation process with errors returning which are ignoring now
     */
    public function validate()
    {
        Mage::dispatchEvent($this->_eventPrefix . '_validate_before', [$this->_eventObject => $this]);
        $this->_getResource()->validate($this);
        Mage::dispatchEvent($this->_eventPrefix . '_validate_after', [$this->_eventObject => $this]);
        return $this;
    }

    /**
     * Get product name
     *
     * @return null|string
     */
    public function getName()
    {
        return $this->_getData('name');
    }

    /**
     * Get product price through type instance
     *
     * @return float
     */
    public function getPrice()
    {
        if ($this->_calculatePrice || !$this->getDataByKey('price')) {
            return $this->getPriceModel()->getPrice($this);
        }

        return $this->getDataByKey('price');
    }

    /**
     * Set Price calculation flag
     *
     * @param  bool  $calculate
     * @return $this
     */
    public function setPriceCalculation($calculate = true)
    {
        $this->_calculatePrice = $calculate;
        return $this;
    }

    /**
     * Get product type identifier
     *
     * @return null|string
     */
    public function getTypeId()
    {
        return $this->_getData('type_id');
    }

    /**
     * Get product status
     *
     * @return int
     */
    public function getStatus()
    {
        if (is_null($this->_getData('status'))) {
            $this->setData('status', Mage_Catalog_Model_Product_Status::STATUS_ENABLED);
        }

        return $this->_getData('status');
    }

    /**
     * Retrieve type instance
     *
     * Type instance implement type depended logic
     *
     * @param  bool                                     $singleton
     * @return Mage_Catalog_Model_Product_Type_Abstract
     */
    public function getTypeInstance($singleton = false)
    {
        if ($singleton === true) {
            $this->_typeInstanceSingleton ??= Mage::getSingleton('catalog/product_type')::factory($this, true);

            return $this->_typeInstanceSingleton;
        }

        $this->_typeInstance ??= Mage::getSingleton('catalog/product_type')::factory($this);

        return $this->_typeInstance;
    }

    /**
     * Set type instance for external
     *
     * @param  Mage_Catalog_Model_Product_Type_Abstract $instance  Product type instance
     * @param  bool                                     $singleton Whether instance is singleton
     * @return $this
     */
    public function setTypeInstance($instance, $singleton = false)
    {
        if ($singleton === true) {
            $this->_typeInstanceSingleton = $instance;
        } else {
            $this->_typeInstance = $instance;
        }

        return $this;
    }

    /**
     * Retrieve link instance
     *
     * @return Mage_Catalog_Model_Product_Link
     */
    public function getLinkInstance()
    {
        if (!$this->_linkInstance) {
            $this->_linkInstance = Mage::getSingleton('catalog/product_link');
        }

        return $this->_linkInstance;
    }

    /**
     * Retrieve product id by sku
     *
     * @param  string              $sku
     * @return string
     * @throws Mage_Core_Exception
     */
    public function getIdBySku($sku)
    {
        return $this->_getResource()->getIdBySku($sku);
    }

    /**
     * Retrieve product category id
     *
     * @return false|int
     */
    public function getCategoryId()
    {
        if ($category = Mage::registry('current_category')) {
            return $category->getId();
        }

        return false;
    }

    /**
     * Retrieve product category
     *
     * @return Mage_Catalog_Model_Category
     * @throws Mage_Core_Exception
     */
    public function getCategory()
    {
        $category = $this->getDataByKey('category');
        if (is_null($category) && $this->getCategoryId()) {
            $category = Mage::getModel('catalog/category')->load($this->getCategoryId());
            $this->setCategory($category);
        }

        return $category;
    }

    /**
     * Set assigned category IDs array to product
     *
     * @param  array|int|string    $ids the ID(s) as int, comma-separated string or array of ints
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function setCategoryIds($ids)
    {
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        } elseif (is_int($ids)) {
            $ids = (array) $ids;
        } elseif (!is_array($ids)) {
            Mage::throwException(Mage::helper('catalog')->__('Invalid category IDs.'));
        }

        $ids = array_filter(array_map(\intval(...), $ids));
        $this->setData('category_ids', $ids);
        return $this;
    }

    /**
     * Retrieve assigned category Ids
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getCategoryIds()
    {
        if (!$this->hasData('category_ids')) {
            $wasLocked = false;
            if ($this->isLockedAttribute('category_ids')) {
                $wasLocked = true;
                $this->unlockAttribute('category_ids');
            }

            $ids = $this->_getResource()->getCategoryIds($this);
            $this->setData('category_ids', $ids);
            if ($wasLocked) {
                $this->lockAttribute('category_ids');
            }
        }

        return (array) $this->_getData('category_ids');
    }

    /**
     * Retrieve product categories
     *
     * @return Mage_Catalog_Model_Resource_Category_Collection
     * @throws Mage_Core_Exception
     */
    public function getCategoryCollection()
    {
        return $this->_getResource()->getCategoryCollection($this);
    }

    /**
     * Retrieve product websites identifiers
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getWebsiteIds()
    {
        if (!$this->hasWebsiteIds()) {
            $ids = $this->_getResource()->getWebsiteIds($this);
            $this->setWebsiteIds($ids);
        }

        return $this->getDataByKey('website_ids');
    }

    /**
     * Get all sore ids where product is presented
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getStoreIds()
    {
        if (!$this->hasStoreIds()) {
            $storeIds = [];
            if ($websiteIds = $this->getWebsiteIds()) {
                foreach ($websiteIds as $websiteId) {
                    $websiteStores = Mage::app()->getWebsite($websiteId)->getStoreIds();
                    $storeIds = array_merge($storeIds, $websiteStores);
                }
            }

            $this->setStoreIds($storeIds);
        }

        return $this->getDataByKey('store_ids');
    }

    /**
     * Retrieve product attributes
     * if $groupId is null - retrieve all product attributes
     *
     * @param  int   $groupId   Retrieve attributes of the specified group
     * @param  bool  $skipSuper Not used
     * @return array
     */
    public function getAttributes($groupId = null, $skipSuper = false)
    {
        /** @var Mage_Catalog_Model_Resource_Eav_Attribute[] $productAttributes */
        $productAttributes = $this->getTypeInstance(true)->getEditableAttributes($this);
        if ($groupId) {
            $attributes = [];
            foreach ($productAttributes as $attribute) {
                if ($attribute->isInGroup($this->getAttributeSetId(), $groupId)) {
                    $attributes[] = $attribute;
                }
            }
        } else {
            $attributes = $productAttributes;
        }

        return $attributes;
    }

    /**
     * @return string
     */
    public function getLinksTitle()
    {
        return (string) $this->_getData('links_title');
    }

    /**
     * @return Mage_CatalogInventory_Model_Stock_Item
     */
    public function getStockItem()
    {
        return $this->_stockItem;
    }

    /**
     * @return bool
     */
    public function hasStockItem()
    {
        return (bool) $this->_stockItem;
    }

    /**
     * @param  Mage_CatalogInventory_Model_Stock_Item $stockItem
     * @return $this
     */
    public function setStockItem($stockItem)
    {
        $this->_stockItem = $stockItem;
        return $this;
    }

    /**
     * Check product options and type options and save them, too
     *
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        $this->cleanCache();
        $this->setTypeHasOptions(false);
        $this->setTypeHasRequiredOptions(false);

        $this->getTypeInstance(true)->beforeSave($this);

        $hasOptions         = false;
        $hasRequiredOptions = false;

        /**
         * $this->_canAffectOptions - set by type instance only
         * $this->getCanSaveCustomOptions() - set either in controller when "Custom Options" ajax tab is loaded,
         * or in type instance as well
         */
        $this->canAffectOptions($this->_canAffectOptions && $this->getCanSaveCustomOptions());
        if ($this->getCanSaveCustomOptions()) {
            $options = $this->getProductOptions();
            if (is_array($options)) {
                $this->setIsCustomOptionChanged(true);
                foreach ($this->getProductOptions() as $option) {
                    $this->getOptionInstance()->addOption($option);
                    if ((!isset($option['is_delete'])) || $option['is_delete'] != '1') {
                        if (!empty($option['file_extension'])) {
                            $fileExtension = $option['file_extension'];
                            if (strcmp($fileExtension, Mage::helper('core')->removeTags($fileExtension)) !== 0) {
                                Mage::throwException(Mage::helper('catalog')->__('Invalid custom option(s).'));
                            }
                        }

                        $hasOptions = true;
                    }
                }

                foreach ($this->getOptionInstance()->getOptions() as $option) {
                    if ($option['is_require'] == '1') {
                        $hasRequiredOptions = true;
                        break;
                    }
                }
            }
        }

        /**
         * Set true, if any
         * Set false, ONLY if options have been affected by Options tab and Type instance tab
         */
        if ($hasOptions || (bool) $this->getTypeHasOptions()) {
            $this->setHasOptions(true);
            if ($hasRequiredOptions || (bool) $this->getTypeHasRequiredOptions()) {
                $this->setRequiredOptions(true);
            } elseif ($this->canAffectOptions()) {
                $this->setRequiredOptions(false);
            }
        } elseif ($this->canAffectOptions()) {
            $this->setHasOptions(false);
            $this->setRequiredOptions(false);
        }

        return parent::_beforeSave();
    }

    /**
     * Check/set if options can be affected when saving product
     * If value specified, it will be set.
     *
     * @param  bool $value
     * @return bool
     */
    public function canAffectOptions($value = null)
    {
        if ($value !== null) {
            $this->_canAffectOptions = (bool) $value;
        }

        return $this->_canAffectOptions;
    }

    /**
     * Saving product type related data and init index
     *
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave()
    {
        $this->getLinkInstance()->saveProductRelations($this);
        $this->getTypeInstance(true)->save($this);

        /**
         * Product Options
         */
        $this->getOptionInstance()->setProduct($this)
            ->saveOptions();

        return parent::_afterSave();
    }

    /**
     * Clear cache related with product and protect delete from not admin
     * Register indexing event before delete product
     *
     * @inheritDoc
     */
    #[Override]
    protected function _beforeDelete()
    {
        $this->_protectFromNonAdmin();
        $this->cleanCache();

        return parent::_beforeDelete();
    }

    /**
     * Init indexing process after product delete commit
     *
     * @throws Throwable
     */
    #[Override]
    protected function _afterDeleteCommit()
    {
        parent::_afterDeleteCommit();

        /** @var Mage_Index_Model_Indexer $indexer */
        $indexer = Mage::getSingleton('index/indexer');

        $indexer->processEntityAction($this, self::ENTITY, Mage_Index_Model_Event::TYPE_DELETE);
        return $this;
    }

    /**
     * Load product options if they exists
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _afterLoad()
    {
        parent::_afterLoad();
        /**
         * Load product options
         */
        if ($this->getHasOptions()) {
            foreach ($this->getProductOptionsCollection() as $option) {
                $option->setProduct($this);
                $this->addOption($option);
            }
        }

        return $this;
    }

    /**
     * Clear cache related with product id
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function cleanCache()
    {
        if ($this->getId()) {
            Mage::app()->cleanCache('catalog_product_' . $this->getId());
        }

        return $this;
    }

    /**
     * Get product price model
     *
     * @return Mage_Catalog_Model_Product_Type_Price|Mage_Core_Model_Abstract
     */
    public function getPriceModel()
    {
        return Mage::getSingleton('catalog/product_type')::priceFactory($this->getTypeId());
    }

    /**
     * Get product group price
     *
     * @return float
     */
    public function getGroupPrice()
    {
        return $this->getPriceModel()->getGroupPrice($this);
    }

    /**
     * Get product tier price by qty
     *
     * @param  float       $qty
     * @return array|float
     */
    public function getTierPrice($qty = null)
    {
        return $this->getPriceModel()->getTierPrice($qty, $this);
    }

    /**
     * Count how many tier prices we have for the product
     *
     * @return int
     */
    public function getTierPriceCount()
    {
        return $this->getPriceModel()->getTierPriceCount($this);
    }

    /**
     * Get formatted by currency tier price
     *
     * @param  float       $qty
     * @return array|float
     */
    public function getFormatedTierPrice($qty = null)
    {
        return $this->getPriceModel()->getFormatedTierPrice($qty, $this);
    }

    /**
     * Get formatted by currency product price
     *
     * @return array|float
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getFormatedPrice()
    {
        return $this->getPriceModel()->getFormatedPrice($this);
    }

    /**
     * Sets final price of product
     *
     * This func is equal to magic 'setFinalPrice()', but added as a separate func, because in cart with bundle
     * products it's called very often in Item->getProduct(). So removing chain of magic with more cpu consuming
     * algorithms gives nice optimization boost.
     *
     * @param  null|float $price Price amount
     * @return $this
     */
    public function setFinalPrice($price)
    {
        $this->_data['final_price'] = $price;
        return $this;
    }

    /**
     * Get product final price
     *
     * @param  float $qty
     * @return float
     */
    public function getFinalPrice($qty = null)
    {
        $price = $this->_getData('final_price');
        return $price ?? $this->getPriceModel()->getFinalPrice($qty, $this);
    }

    /**
     * Returns calculated final price
     *
     * @return null|float
     */
    public function getCalculatedFinalPrice()
    {
        return $this->_getData('calculated_final_price');
    }

    /**
     * Returns minimal price
     *
     * @return float
     */
    public function getMinimalPrice()
    {
        return max($this->_getData('minimal_price'), 0);
    }

    /**
     * Returns special price
     *
     * @return float
     */
    public function getSpecialPrice()
    {
        return $this->_getData('special_price');
    }

    /**
     * Returns starting date of the special price
     *
     * @return mixed
     */
    public function getSpecialFromDate()
    {
        return $this->_getData('special_from_date');
    }

    /**
     * Returns end date of the special price
     *
     * @return mixed
     */
    public function getSpecialToDate()
    {
        return $this->_getData('special_to_date');
    }

    /*******************************************************************************
     ** Linked products API
     */
    /**
     * Retrieve array of related roducts
     *
     * @return Mage_Catalog_Model_Product[]
     */
    public function getRelatedProducts()
    {
        if (!$this->hasRelatedProducts()) {
            $products = [];
            $collection = $this->getRelatedProductCollection();
            foreach ($collection as $product) {
                $products[] = $product;
            }

            $this->setRelatedProducts($products);
        }

        return $this->getDataByKey('related_products');
    }

    /**
     * Retrieve related products identifiers
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getRelatedProductIds()
    {
        if (!$this->hasRelatedProductIds()) {
            $ids = [];
            foreach ($this->getRelatedProducts() as $product) {
                $ids[] = $product->getId();
            }

            $this->setRelatedProductIds($ids);
        }

        return $this->getDataByKey('related_product_ids');
    }

    /**
     * Retrieve collection related product
     *
     * @return Mage_Catalog_Model_Resource_Product_Link_Product_Collection
     */
    public function getRelatedProductCollection()
    {
        $collection = $this->getLinkInstance()->useRelatedLinks()
            ->getProductCollection()
            ->setIsStrongMode();
        $collection->setProduct($this);
        return $collection;
    }

    /**
     * Retrieve collection related link
     *
     * @return Mage_Catalog_Model_Resource_Product_Link_Collection
     */
    public function getRelatedLinkCollection()
    {
        $collection = $this->getLinkInstance()->useRelatedLinks()
            ->getLinkCollection();
        $collection->setProduct($this);
        $collection->addLinkTypeIdFilter();
        $collection->addProductIdFilter();
        $collection->joinAttributes();
        return $collection;
    }

    /**
     * Retrieve array of up sell products
     *
     * @return Mage_Catalog_Model_Product[]
     */
    public function getUpSellProducts()
    {
        if (!$this->hasUpSellProducts()) {
            $products = [];
            foreach ($this->getUpSellProductCollection() as $product) {
                $products[] = $product;
            }

            $this->setUpSellProducts($products);
        }

        return $this->getDataByKey('up_sell_products');
    }

    /**
     * Retrieve up sell products identifiers
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getUpSellProductIds()
    {
        if (!$this->hasUpSellProductIds()) {
            $ids = [];
            foreach ($this->getUpSellProducts() as $product) {
                $ids[] = $product->getId();
            }

            $this->setUpSellProductIds($ids);
        }

        return $this->getDataByKey('up_sell_product_ids');
    }

    /**
     * Retrieve collection up sell product
     *
     * @return Mage_Catalog_Model_Resource_Product_Link_Product_Collection
     */
    public function getUpSellProductCollection()
    {
        $collection = $this->getLinkInstance()->useUpSellLinks()
            ->getProductCollection()
            ->setIsStrongMode();
        $collection->setProduct($this);
        return $collection;
    }

    /**
     * Retrieve collection up sell link
     *
     * @return Mage_Catalog_Model_Resource_Product_Link_Collection
     */
    public function getUpSellLinkCollection()
    {
        $collection = $this->getLinkInstance()->useUpSellLinks()
            ->getLinkCollection();
        $collection->setProduct($this);
        $collection->addLinkTypeIdFilter();
        $collection->addProductIdFilter();
        $collection->joinAttributes();
        return $collection;
    }

    /**
     * Retrieve array of cross sell products
     *
     * @return array
     */
    public function getCrossSellProducts()
    {
        if (!$this->hasCrossSellProducts()) {
            $products = [];
            foreach ($this->getCrossSellProductCollection() as $product) {
                $products[] = $product;
            }

            $this->setCrossSellProducts($products);
        }

        return $this->getDataByKey('cross_sell_products');
    }

    /**
     * Retrieve cross sell products identifiers
     *
     * @return array
     */
    public function getCrossSellProductIds()
    {
        if (!$this->hasCrossSellProductIds()) {
            $ids = [];
            foreach ($this->getCrossSellProducts() as $product) {
                $ids[] = $product->getId();
            }

            $this->setCrossSellProductIds($ids);
        }

        return $this->getDataByKey('cross_sell_product_ids');
    }

    /**
     * Retrieve collection cross sell product
     *
     * @return Mage_Catalog_Model_Resource_Product_Link_Product_Collection
     */
    public function getCrossSellProductCollection()
    {
        $collection = $this->getLinkInstance()->useCrossSellLinks()
            ->getProductCollection()
            ->setIsStrongMode();
        $collection->setProduct($this);
        return $collection;
    }

    /**
     * Retrieve collection cross sell link
     *
     * @return Mage_Catalog_Model_Resource_Product_Link_Collection
     */
    public function getCrossSellLinkCollection()
    {
        $collection = $this->getLinkInstance()->useCrossSellLinks()
            ->getLinkCollection();
        $collection->setProduct($this);
        $collection->addLinkTypeIdFilter();
        $collection->addProductIdFilter();
        $collection->joinAttributes();
        return $collection;
    }

    /**
     * Retrieve collection grouped link
     *
     * @return Mage_Catalog_Model_Resource_Product_Link_Collection
     */
    public function getGroupedLinkCollection()
    {
        $collection = $this->getLinkInstance()->useGroupedLinks()
            ->getLinkCollection();
        $collection->setProduct($this);
        $collection->addLinkTypeIdFilter();
        $collection->addProductIdFilter();
        $collection->joinAttributes();
        return $collection;
    }

    /*******************************************************************************
     ** Media API
     */
    /**
     * Retrieve attributes for media gallery
     *
     * @return Mage_Catalog_Model_Resource_Eav_Attribute[]
     */
    public function getMediaAttributes()
    {
        if (!$this->hasMediaAttributes()) {
            $mediaAttributes = [];
            foreach ($this->getAttributes() as $attribute) {
                if ($attribute->getFrontend()->getInputType() == 'media_image') {
                    $mediaAttributes[$attribute->getAttributeCode()] = $attribute;
                }
            }

            $this->setMediaAttributes($mediaAttributes);
        }

        return $this->getDataByKey('media_attributes');
    }

    /**
     * Retrieve media gallery images
     *
     * @return Varien_Data_Collection
     * @throws Exception
     */
    public function getMediaGalleryImages()
    {
        if (!$this->hasData('media_gallery_images') && is_array($this->getMediaGallery('images'))) {
            $images = new Varien_Data_Collection();
            foreach ($this->getMediaGallery('images') as $image) {
                if ($image['disabled']) {
                    continue;
                }

                $image['url'] = $this->getMediaConfig()->getMediaUrl($image['file']);
                $image['id'] = $image['value_id'] ?? null;
                $image['path'] = $this->getMediaConfig()->getMediaPath($image['file']);
                $images->addItem(new Varien_Object($image));
            }

            $this->setData('media_gallery_images', $images);
        }

        return $this->getDataByKey('media_gallery_images');
    }

    /**
     * Add image to media gallery
     *
     * @param  string              $file           file path of image in file system
     * @param  array|string        $mediaAttribute code of attribute with type 'media_image',
     *                                             leave blank if image should be only in gallery
     * @param  bool                $move           if true, it will move source file
     * @param  bool                $exclude        mark image as disabled in product page view
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addImageToMediaGallery($file, $mediaAttribute = null, $move = false, $exclude = true)
    {
        $attributes = $this->getTypeInstance(true)->getSetAttributes($this);
        if (!isset($attributes['media_gallery'])) {
            return $this;
        }

        $mediaGalleryAttribute = $attributes['media_gallery'];
        /** @var Mage_Catalog_Model_Resource_Eav_Attribute $mediaGalleryAttribute */
        $mediaGalleryAttribute->getBackend()->addImage($this, $file, $mediaAttribute, $move, $exclude);
        return $this;
    }

    /**
     * Retrieve product media config
     *
     * @return Mage_Catalog_Model_Product_Media_Config
     */
    public function getMediaConfig()
    {
        return Mage::getSingleton('catalog/product_media_config');
    }

    /**
     * Create duplicate
     *
     * @return Mage_Catalog_Model_Product
     * @throws Mage_Core_Exception
     * @throws Throwable
     */
    public function duplicate()
    {
        $this->getWebsiteIds();
        $this->getCategoryIds();

        /** @var Mage_Catalog_Model_Product $newProduct */
        $newProduct = Mage::getModel('catalog/product')->setData($this->getData())
            ->setIsDuplicate(true)
            ->setOriginalId($this->getId())
            ->setSku(null)
            ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_DISABLED)
            ->setCreatedAt(null)
            ->setUpdatedAt(null)
            ->setId(null)
            ->setStoreId(Mage::app()->getStore()->getId());

        if (is_bool($this->getSkipImagesOnDuplicate())) {
            // when set programmatically or via frontend
            $newProduct->setSkipImagesOnDuplicate($this->getSkipImagesOnDuplicate());
        } elseif ($this->_getImageHelper()->skipProductImageOnDuplicate() === Mage_Catalog_Model_Product_Image::ON_DUPLICATE_ASK) {
            // when not defined at all, but config is 'ask'
            $newProduct->setSkipImagesOnDuplicate(false);
        } else {
            // when not defined at all, but config is set
            $newProduct->setSkipImagesOnDuplicate($this->_getImageHelper()->skipProductImageOnDuplicate());
        }

        Mage::dispatchEvent(
            'catalog_model_product_duplicate',
            ['current_product' => $this, 'new_product' => $newProduct],
        );

        /* Prepare Related*/
        $data = [];
        $this->getLinkInstance()->useRelatedLinks();
        $attributes = [];
        foreach ($this->getLinkInstance()->getAttributes() as $_attribute) {
            if (isset($_attribute['code'])) {
                $attributes[] = $_attribute['code'];
            }
        }

        foreach ($this->getRelatedLinkCollection() as $_link) {
            $data[$_link->getLinkedProductId()] = $_link->toArray($attributes);
        }

        $newProduct->setRelatedLinkData($data);

        /* Prepare UpSell*/
        $data = [];
        $this->getLinkInstance()->useUpSellLinks();
        $attributes = [];
        foreach ($this->getLinkInstance()->getAttributes() as $_attribute) {
            if (isset($_attribute['code'])) {
                $attributes[] = $_attribute['code'];
            }
        }

        foreach ($this->getUpSellLinkCollection() as $_link) {
            $data[$_link->getLinkedProductId()] = $_link->toArray($attributes);
        }

        $newProduct->setUpSellLinkData($data);

        /* Prepare Cross Sell */
        $data = [];
        $this->getLinkInstance()->useCrossSellLinks();
        $attributes = [];
        foreach ($this->getLinkInstance()->getAttributes() as $_attribute) {
            if (isset($_attribute['code'])) {
                $attributes[] = $_attribute['code'];
            }
        }

        foreach ($this->getCrossSellLinkCollection() as $_link) {
            $data[$_link->getLinkedProductId()] = $_link->toArray($attributes);
        }

        $newProduct->setCrossSellLinkData($data);

        /* Prepare Grouped */
        $data = [];
        $this->getLinkInstance()->useGroupedLinks();
        $attributes = [];
        foreach ($this->getLinkInstance()->getAttributes() as $_attribute) {
            if (isset($_attribute['code'])) {
                $attributes[] = $_attribute['code'];
            }
        }

        foreach ($this->getGroupedLinkCollection() as $_link) {
            $data[$_link->getLinkedProductId()] = $_link->toArray($attributes);
        }

        $newProduct->setGroupedLinkData($data);

        $newProduct->save();

        $this->getOptionInstance()->duplicate($this->getId(), $newProduct->getId());
        $this->getResource()
            ->setSkipImagesOnDuplicate($newProduct->getSkipImagesOnDuplicate())
            ->duplicate($this->getId(), $newProduct->getId());

        // TODO - duplicate product on all stores of the websites it is associated with
        /*if ($storeIds = $this->getWebsiteIds()) {
            foreach ($storeIds as $storeId) {
                $this->setStoreId($storeId)
                   ->load($this->getId());

                $newProduct->setData($this->getData())
                    ->setSku(null)
                    ->setStatus(Mage_Catalog_Model_Product_Status::STATUS_DISABLED)
                    ->setId($newId)
                    ->save();
            }
        }*/
        return $newProduct;
    }

    /**
     * Is product grouped
     *
     * @return bool
     */
    public function isSuperGroup()
    {
        return $this->getTypeId() == Mage_Catalog_Model_Product_Type::TYPE_GROUPED;
    }

    /**
     * Alias for isConfigurable()
     *
     * @return bool
     */
    public function isSuperConfig()
    {
        return $this->isConfigurable();
    }

    /**
     * Check is product grouped
     *
     * @return bool
     */
    public function isGrouped()
    {
        return $this->getTypeId() == Mage_Catalog_Model_Product_Type::TYPE_GROUPED;
    }

    /**
     * Check is product configurable
     *
     * @return bool
     */
    public function isConfigurable()
    {
        return $this->getTypeId() == Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE;
    }

    /**
     * Whether product configurable or grouped
     *
     * @return bool
     */
    public function isSuper()
    {
        if ($this->isConfigurable()) {
            return true;
        }

        return $this->isGrouped();
    }

    /**
     * Returns visible status IDs in catalog
     *
     * @return array
     */
    public function getVisibleInCatalogStatuses()
    {
        return Mage::getSingleton('catalog/product_status')->getVisibleStatusIds();
    }

    /**
     * Retrieve visible statuses
     *
     * @return array
     */
    public function getVisibleStatuses()
    {
        return Mage::getSingleton('catalog/product_status')->getVisibleStatusIds();
    }

    /**
     * Check Product visilbe in catalog
     *
     * @return bool
     */
    public function isVisibleInCatalog()
    {
        return in_array($this->getStatus(), $this->getVisibleInCatalogStatuses());
    }

    /**
     * Retrieve visible in site visibilities
     *
     * @return array
     */
    public function getVisibleInSiteVisibilities()
    {
        return Mage::getSingleton('catalog/product_visibility')::getVisibleInSiteIds();
    }

    /**
     * Check Product visible in site
     *
     * @return bool
     */
    public function isVisibleInSiteVisibility()
    {
        return in_array($this->getVisibility(), $this->getVisibleInSiteVisibilities());
    }

    /**
     * Checks product can be duplicated
     *
     * @return bool
     */
    public function isDuplicable()
    {
        return $this->_isDuplicable;
    }

    /**
     * Set is duplicable flag
     *
     * @param  bool  $value
     * @return $this
     */
    public function setIsDuplicable($value)
    {
        $this->_isDuplicable = (bool) $value;
        return $this;
    }

    /**
     * Check is product available for sale
     *
     * @return bool
     */
    public function isSalable()
    {
        Mage::dispatchEvent('catalog_product_is_salable_before', [
            'product'   => $this,
        ]);

        $salable = $this->isAvailable();

        $object = new Varien_Object([
            'product'    => $this,
            'is_salable' => $salable,
        ]);
        Mage::dispatchEvent('catalog_product_is_salable_after', [
            'product'   => $this,
            'salable'   => $object,
        ]);
        return $object->getIsSalable();
    }

    /**
     * Check whether the product type or stock allows to purchase the product
     *
     * @return bool
     */
    public function isAvailable()
    {
        if ($this->getTypeInstance(true)->isSalable($this)) {
            return true;
        }

        return (bool) Mage::helper('catalog/product')->getSkipSaleableCheck();
    }

    /**
     * Is product salable detecting by product type
     *
     * @return bool
     */
    public function getIsSalable()
    {
        $productType = $this->getTypeInstance(true);
        if (method_exists($productType, 'getIsSalable')) {
            return $productType->getIsSalable($this);
        }

        if ($this->hasData('is_salable')) {
            return $this->getDataByKey('is_salable');
        }

        return $this->isSalable();
    }

    /**
     * Check is a virtual product
     * Data helper wrapper
     *
     * @return bool
     */
    public function isVirtual()
    {
        return $this->getIsVirtual();
    }

    /**
     * Whether the product is a recurring payment
     *
     * @return bool
     */
    public function isRecurring()
    {
        return $this->getIsRecurring() == '1';
    }

    /**
     * Alias for isSalable()
     *
     * @return bool
     */
    public function isSaleable()
    {
        return $this->isSalable();
    }

    /**
     * Whether product available in stock
     *
     * @return bool
     */
    public function isInStock()
    {
        return $this->getStatus() == Mage_Catalog_Model_Product_Status::STATUS_ENABLED;
    }

    /**
     * Get attribute text by its code
     *
     * @param  string              $attributeCode of the attribute
     * @return string
     * @throws Mage_Core_Exception
     */
    public function getAttributeText($attributeCode)
    {
        return $this->getResource()
            ->getAttribute($attributeCode)
                ->getSource()
                    ->getOptionText($this->getData($attributeCode));
    }

    /**
     * Returns array with dates for custom design
     *
     * @return array<string, mixed>
     */
    public function getCustomDesignDate()
    {
        return [
            'from' => $this->getDataByKey('custom_design_from'),
            'to' => $this->getDataByKey('custom_design_to'),
        ];
    }

    /**
     * Retrieve Product URL
     *
     * @param  bool   $useSid
     * @return string
     */
    public function getProductUrl($useSid = null)
    {
        return $this->getUrlModel()->getProductUrl($this, $useSid);
    }

    /**
     * Retrieve URL in current store
     *
     * @param  array  $params the route params
     * @return string
     */
    public function getUrlInStore($params = [])
    {
        return $this->getUrlModel()->getUrlInStore($this, $params);
    }

    /**
     * Formats URL key
     *
     * @param  string $str
     * @return string
     */
    public function formatUrlKey($str)
    {
        return $this->getUrlModel()->setLocale($this->getLocale())->formatUrlKey($str);
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale)
    {
        $this->locale = $locale;
        return $this;
    }

    /**
     * Retrieve Product Url Path (include category)
     *
     * @param  Mage_Catalog_Model_Category $category
     * @return string
     * @throws Mage_Core_Exception
     */
    public function getUrlPath($category = null)
    {
        return $this->getUrlModel()->getUrlPath($this, $category);
    }

    /**
     * Save current attribute with code $code and assign new value
     *
     * @param  string              $code  Attribute code
     * @param  mixed               $value New attribute value
     * @param  int                 $store Store ID
     * @throws Exception
     * @throws Mage_Core_Exception
     */
    public function addAttributeUpdate($code, $value, $store)
    {
        $oldValue = $this->getData($code);
        $oldStore = $this->getStoreId();

        $this->setData($code, $value);
        $this->setStoreId($store);
        $this->getResource()->saveAttribute($this, $code);

        $this->setData($code, $oldValue);
        $this->setStoreId($oldStore);
    }

    /**
     * Renders the object to array
     *
     * @param  array $arrAttributes Attribute array
     * @return array
     */
    #[Override]
    public function toArray(array $arrAttributes = [])
    {
        $data = parent::toArray($arrAttributes);
        if ($stock = $this->getStockItem()) {
            $data['stock_item'] = $stock->toArray();
        }

        unset($data['stock_item']['product']);
        return $data;
    }

    /**
     * Same as setData(), but also initiates the stock item (if it is there)
     *
     * @param  array $data Array to form the object from
     * @return $this
     */
    public function fromArray($data)
    {
        if (isset($data['stock_item'])) {
            if ($this->isModuleEnabled('Mage_CatalogInventory', 'catalog')) {
                $stockItem = Mage::getModel('cataloginventory/stock_item')
                    ->setData($data['stock_item'])
                    ->setProduct($this);
                $this->setStockItem($stockItem);
            }

            unset($data['stock_item']);
        }

        $this->setData($data);
        return $this;
    }

    /**
     * @return $this
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_4_2_0)]
    public function loadParentProductIds()
    {
        return $this->setParentProductIds([]);
    }

    /**
     * Delete product
     *
     * @return $this
     * @throws Throwable
     */
    #[Override]
    public function delete()
    {
        parent::delete();
        Mage::dispatchEvent($this->_eventPrefix . '_delete_after_done', [$this->_eventObject => $this]);
        return $this;
    }

    /**
     * Returns request path
     *
     * @return string
     */
    public function getRequestPath()
    {
        if (!$this->_getData('request_path')) {
            $this->getProductUrl();
        }

        return $this->_getData('request_path');
    }

    /**
     * Custom function for other modules
     * @return int
     */

    public function getGiftMessageAvailable()
    {
        return $this->_getData('gift_message_available');
    }

    /**
     * Returns rating summary
     *
     * @return mixed
     */
    public function getRatingSummary()
    {
        return $this->_getData('rating_summary');
    }

    /**
     * Check is product composite
     *
     * @return bool
     */
    public function isComposite()
    {
        return $this->getTypeInstance(true)->isComposite($this);
    }

    /**
     * Check if product can be configured
     *
     * @return bool
     */
    public function canConfigure()
    {
        $options = $this->getOptions();
        return !empty($options) || $this->getTypeInstance(true)->canConfigure($this);
    }

    /**
     * Retrieve sku through type instance
     *
     * @return string
     */
    public function getSku()
    {
        return $this->getTypeInstance(true)->getSku($this);
    }

    /**
     * Retrieve weight through type instance
     *
     * @return float
     */
    public function getWeight()
    {
        return $this->getTypeInstance(true)->getWeight($this);
    }

    /**
     * Retrieve option instance
     *
     * @return Mage_Catalog_Model_Product_Option
     */
    public function getOptionInstance()
    {
        if (!$this->_optionInstance) {
            $this->_optionInstance = Mage::getSingleton('catalog/product_option');
        }

        return $this->_optionInstance;
    }

    /**
     * Retrieve options collection of product
     *
     * @return Mage_Catalog_Model_Resource_Product_Option_Collection
     */
    public function getProductOptionsCollection()
    {
        return $this->getOptionInstance()
            ->getProductOptionCollection($this);
    }

    /**
     * Add option to array of product options
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addOption(Mage_Catalog_Model_Product_Option $option)
    {
        $this->_options[$option->getId()] = $option;
        return $this;
    }

    /**
     * Get option from options array of product by given option id
     *
     * @param  string                                 $optionId
     * @return null|Mage_Catalog_Model_Product_Option
     */
    public function getOptionById($optionId)
    {
        return $this->_options[$optionId] ?? null;
    }

    /**
     * Get all options of product
     *
     * @return Mage_Catalog_Model_Product_Option[]
     */
    public function getOptions()
    {
        return $this->_options;
    }

    /**
     * Retrieve is a virtual product
     *
     * @return bool
     */
    public function getIsVirtual()
    {
        return $this->getTypeInstance(true)->isVirtual($this);
    }

    /**
     * Add custom option information to product
     *
     * @param  string                     $code    Option code
     * @param  mixed                      $value   Value of the option
     * @param  Mage_Catalog_Model_Product $product Product ID
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addCustomOption($code, $value, $product = null)
    {
        $product = $product ?: $this;
        $option = Mage::getModel('catalog/product_configuration_item_option')
            ->addData([
                'product_id' => $product->getId(),
                'product'   => $product,
                'code'      => $code,
                'value'     => $value,
            ]);
        $this->_customOptions[$code] = $option;
        return $this;
    }

    /**
     * Sets custom options for the product
     *
     * @param array $options Array of options
     */
    public function setCustomOptions(array $options)
    {
        $this->_customOptions = $options;
    }

    /**
     * Get all custom options of the product
     *
     * @return array
     */
    public function getCustomOptions()
    {
        return $this->_customOptions;
    }

    /**
     * Get product custom option info
     *
     * @param  string                                  $code
     * @return null|Mage_Sales_Model_Quote_Item_Option
     */
    public function getCustomOption($code)
    {
        return $this->_customOptions[$code] ?? null;
    }

    /**
     * Checks if there custom option for this product
     *
     * @return bool
     */
    public function hasCustomOptions()
    {
        return (bool) count($this->_customOptions);
    }

    /**
     * Check availability display product in category
     *
     * @param  int                 $categoryId
     * @return string
     * @throws Mage_Core_Exception
     */
    public function canBeShowInCategory($categoryId)
    {
        return $this->_getResource()->canBeShowInCategory($this, $categoryId);
    }

    /**
     * Retrieve category ids where product is available
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getAvailableInCategories()
    {
        return $this->_getResource()->getAvailableInCategories($this);
    }

    /**
     * Retrieve default attribute set id
     *
     * @return int
     * @throws Mage_Core_Exception
     */
    public function getDefaultAttributeSetId()
    {
        return $this->getResource()->getEntityType()->getDefaultAttributeSetId();
    }

    /**
     * Return Catalog Product Image helper instance
     *
     * @return Mage_Catalog_Helper_Image
     */
    protected function _getImageHelper()
    {
        return Mage::helper('catalog/image');
    }

    /**
     * Return re-sized image URL
     *
     * @return string
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_1_5_0)]
    public function getImageUrl()
    {
        return (string) $this->_getImageHelper()->init($this, 'image')->resize(265);
    }

    /**
     * Return re-sized small image URL
     *
     * @param  int    $width
     * @param  int    $height
     * @return string
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_1_5_0)]
    public function getSmallImageUrl($width = 88, $height = 77)
    {
        return (string) $this->_getImageHelper()->init($this, 'small_image')->resize($width, $height);
    }

    /**
     * Return re-sized thumbnail image URL
     *
     * @param  int    $width
     * @param  int    $height
     * @return string
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_1_5_0)]
    public function getThumbnailUrl($width = 75, $height = 75)
    {
        return (string) $this->_getImageHelper()->init($this, 'thumbnail')->resize($width, $height);
    }

    /**
     *  Returns system reserved attribute codes
     *
     * @return array Reserved attribute names
     */
    public function getReservedAttributes()
    {
        if ($this->_reservedAttributes === null) {
            $_reserved = ['position'];
            $methods = get_class_methods(self::class);
            foreach ($methods as $method) {
                if (preg_match('/^get([A-Z]{1}.+)/', $method, $matches)) {
                    $method = $matches[1];
                    $tmp = strtolower(preg_replace('/(.)([A-Z])/', '$1_$2', $method));
                    $_reserved[] = $tmp;
                }
            }

            $_allowed = [
                'type_id','calculated_final_price','request_path','rating_summary',
            ];
            $this->_reservedAttributes = array_diff($_reserved, $_allowed);
        }

        return $this->_reservedAttributes;
    }

    /**
     *  Check whether attribute reserved or not
     *
     * @param  Mage_Catalog_Model_Entity_Attribute $attribute Attribute model object
     * @return bool
     */
    public function isReservedAttribute($attribute)
    {
        return $attribute->getIsUserDefined()
            && in_array($attribute->getAttributeCode(), $this->getReservedAttributes());
    }

    /**
     * Set original loaded data if needed
     *
     * @param  string                          $key
     * @param  mixed                           $data
     * @return Varien_Object
     * @throws Mage_Core_Model_Store_Exception
     */
    #[Override]
    public function setOrigData($key = null, $data = null)
    {
        if (Mage::app()->getStore()->isAdmin()) {
            return parent::setOrigData($key, $data);
        }

        return $this;
    }

    /**
     * Reset all model data
     *
     * @return $this
     * @throws Mage_Core_Model_Store_Exception
     */
    public function reset()
    {
        $this->unlockAttributes();
        $this->_clearData();
        return $this;
    }

    /**
     * Get cache tags associated with object id
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getCacheIdTagsWithCategories()
    {
        $tags = $this->getCacheTags();
        $affectedCategoryIds = $this->_getResource()->getCategoryIdsWithAnchors($this);
        foreach ($affectedCategoryIds as $categoryId) {
            $tags[] = Mage_Catalog_Model_Category::CACHE_TAG . '_' . $categoryId;
        }

        return $tags;
    }

    /**
     * Remove model object related cache
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function cleanModelCache()
    {
        $tags = $this->getCacheIdTagsWithCategories();
        if ($tags !== []) {
            Mage::app()->cleanCache($tags);
        }

        return $this;
    }

    /**
     * Check for empty SKU on each product
     *
     * @param  list<int|string>    $productIds
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function isProductsHasSku(array $productIds)
    {
        $products = $this->_getResource()->getProductsSku($productIds);
        if (count($products)) {
            return array_all($products, fn($product) => (string) $product['sku'] !== '');
        }

        return false;
    }

    /**
     * Parse buyRequest into options values used by product
     *
     * @return Varien_Object
     */
    public function processBuyRequest(Varien_Object $buyRequest)
    {
        $options = new Varien_Object();

        /* add product custom options data */
        $customOptions = $buyRequest->getOptions();
        if (is_array($customOptions)) {
            foreach ($customOptions as $key => $value) {
                if ($value === '') {
                    unset($customOptions[$key]);
                }
            }

            $options->setOptions($customOptions);
        }

        /* add product type selected options data */
        $type = $this->getTypeInstance(true);
        $typeSpecificOptions = $type->processBuyRequest($this, $buyRequest);
        $options->addData($typeSpecificOptions);

        /* check correctness of product's options */
        $options->setErrors($type->checkProductConfiguration($this, $buyRequest));

        return $options;
    }

    /**
     * Get preconfigured values from product
     *
     * @return Varien_Object
     */
    public function getPreconfiguredValues()
    {
        $preconfiguredValues = $this->getDataByKey('preconfigured_values');
        if (!$preconfiguredValues) {
            return new Varien_Object();
        }

        return $preconfiguredValues;
    }

    /**
     * Prepare product custom options.
     * To be sure that all product custom options does not has ID and has product instance
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function prepareCustomOptions()
    {
        foreach ($this->getCustomOptions() as $option) {
            if (!is_object($option->getProduct()) || $option->getId()) {
                $this->addCustomOption($option->getCode(), $option->getValue());
            }
        }

        return $this;
    }

    /**
     * Clearing references on product
     *
     * @return $this
     */
    #[Override]
    protected function _clearReferences()
    {
        $this->_clearOptionReferences();
        return $this;
    }

    /**
     * Clearing product's data
     *
     * @return $this
     * @throws Mage_Core_Model_Store_Exception
     */
    #[Override]
    protected function _clearData()
    {
        foreach ($this->_data as $data) {
            if (is_object($data) && method_exists($data, 'reset')) {
                $data->reset();
            }
        }

        $this->setData([]);
        $this->setOrigData();
        $this->_customOptions         = [];
        $this->_optionInstance        = null;
        $this->_options               = [];
        $this->_canAffectOptions      = false;
        $this->_errors                = [];
        $this->_defaultValues         = [];
        $this->_storeValuesFlags      = [];
        $this->_lockedAttributes      = [];
        $this->_typeInstance          = null;
        $this->_typeInstanceSingleton = null;
        $this->_linkInstance          = null;
        $this->_reservedAttributes    = null;
        $this->_isDuplicable          = true;
        $this->_calculatePrice        = true;
        $this->_stockItem             = null;
        $this->_isDeleteable          = true;
        $this->_isReadonly            = false;

        return $this;
    }

    /**
     * Clearing references to product from product's options
     *
     * @return $this
     */
    protected function _clearOptionReferences()
    {
        /**
         * unload product options
         */
        if (!empty($this->_options)) {
            foreach ($this->_options as $option) {
                $option->setProduct();
                $option->clearInstance();
            }
        }

        return $this;
    }

    /**
     * Retrieve product entities info as array
     *
     * @param  array|string        $columns One or several columns
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getProductEntitiesInfo($columns = null)
    {
        return $this->_getResource()->getProductEntitiesInfo($columns);
    }

    /**
     * Checks whether product has disabled status
     *
     * @return bool
     */
    public function isDisabled()
    {
        return $this->getStatus() == Mage_Catalog_Model_Product_Status::STATUS_DISABLED;
    }

    /**
     * Callback function which called after transaction commit in resource model
     *
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Throwable
     */
    #[Override]
    public function afterCommitCallback()
    {
        parent::afterCommitCallback();

        /** @var Mage_Index_Model_Indexer $indexer */
        $indexer = Mage::getSingleton('index/indexer');
        $indexer->processEntityAction($this, self::ENTITY, Mage_Index_Model_Event::TYPE_SAVE);

        return $this;
    }

    /**
     * Checks event attribute for initialization as an event object
     *
     * @return bool
     */
    public function getEvent()
    {
        $event = parent::getEvent();
        if (is_string($event)) {
            return false;
        }

        return $event;
    }

    /**
     * @param  int                              $storeId
     * @return Mage_Review_Model_Review_Summary
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getReviewSummary($storeId = null)
    {
        $storeId ??= Mage::app()->getStore()->getId();
        if (empty($this->_reviewSummary[$storeId])) {
            $this->_reviewSummary[$storeId] = Mage::getModel('review/review_summary')
                ->setStoreId($storeId)
                ->load($this->getId());
        }

        return $this->_reviewSummary[$storeId];
    }
    /**
     * @return null|bool
     */
    public function getAllowedInRss()
    {
        return $this->getDataByKey('allowed_in_rss');
    }
    /**
     * @return null|bool
     */
    public function getAllowedPriceInRss()
    {
        return $this->getDataByKey('allowed_price_in_rss');
    }
    /**
     * @return null|array
     */
    public function getAppliedRates()
    {
        return $this->getDataByKey('applied_rates');
    }
    /**
     * @return null|bool
     */
    public function getAttributesConfigurationReadonly()
    {
        return $this->getDataByKey('attributes_configuration_readonly');
    }
    /**
     * @return null|int
     */
    public function getAttributeSetId()
    {
        return $this->getDataByKey('attribute_set_id');
    }
    /**
     * @return null|float
     */
    public function getBaseRowTotal()
    {
        return $this->getDataByKey('base_row_total');
    }
    /**
     * @return null|array
     */
    public function getBundleOptionsData()
    {
        return $this->getDataByKey('bundle_options_data');
    }
    /**
     * @return null|array
     */
    public function getBundleSelectionsData()
    {
        return $this->getDataByKey('bundle_selections_data');
    }
    /**
     * @return null|bool
     */
    public function getCanSaveBundleSelections()
    {
        return $this->getDataByKey('can_save_bundle_selections');
    }
    /**
     * @return null|bool
     */
    public function getCanSaveConfigurableAttributes()
    {
        return $this->getDataByKey('can_save_configurable_attributes');
    }
    /**
     * @return null|bool
     */
    public function getCanSaveCustomOptions()
    {
        return $this->getDataByKey('can_save_custom_options');
    }
    /**
     * @return null|bool
     */
    public function getCanShowPrice()
    {
        return $this->getDataByKey('can_show_price');
    }
    /**
     * @return null|bool
     */
    public function getCategoriesReadonly()
    {
        return $this->getDataByKey('categories_readonly');
    }
    /**
     * @return null|(null | array)
     */
    public function getChildAttributeLabelMapping()
    {
        return $this->getDataByKey('child_attribute_label_mapping');
    }
    /**
     * @return null|(null | Mage_Catalog_Model_Product[])
     */
    public function getChildrenProducts()
    {
        return $this->getDataByKey('children_products');
    }
    /**
     * @return null|bool
     */
    public function getCompositeReadonly()
    {
        return $this->getDataByKey('composite_readonly');
    }
    /**
     * @return null|array
     */
    public function getConfigurableAttributesData()
    {
        return $this->getDataByKey('configurable_attributes_data');
    }
    /**
     * @return null|array
     */
    public function getConfigurableImagesFallbackArray()
    {
        return $this->getDataByKey('configurable_images_fallback_array');
    }
    /**
     * @return null|float
     */
    public function getConfigurablePrice()
    {
        return $this->getDataByKey('configurable_price');
    }
    /**
     * @return null|array
     */
    public function getConfigurableProductsData()
    {
        return $this->getDataByKey('configurable_products_data');
    }
    /**
     * @return null|bool
     */
    public function getConfigureMode()
    {
        return $this->getDataByKey('configure_mode');
    }
    /**
     * @return null|float
     */
    public function getCost()
    {
        return $this->getDataByKey('cost');
    }
    /**
     * @return null|array
     */
    public function getCrossSellLinkData()
    {
        return $this->getDataByKey('cross_sell_link_data');
    }
    /**
     * @return null|bool
     */
    public function getCrosssellReadonly()
    {
        return $this->getDataByKey('crosssell_readonly');
    }
    /**
     * @return null|int
     */
    public function getCustomerGroupId()
    {
        return $this->getDataByKey('customer_group_id');
    }
    /**
     * @return null|string
     */
    public function getCustomLayoutUpdate()
    {
        return $this->getDataByKey('custom_layout_update');
    }
    /**
     * @return null|string
     */
    public function getDescription()
    {
        return $this->getDataByKey('description');
    }
    /**
     * @return null|bool
     */
    public function getDisableAddToCart()
    {
        return $this->getDataByKey('disable_add_to_cart');
    }
    /**
     * @return null|bool
     */
    public function getDoNotUseCategoryId()
    {
        return $this->getDataByKey('do_not_use_category_id');
    }
    /**
     * @return null|array
     */
    public function getDownloadableData()
    {
        return $this->getDataByKey('downloadable_data');
    }
    /**
     * @return null|Mage_Downloadable_Model_Link[]
     */
    public function getDownloadableLinks()
    {
        return $this->getDataByKey('downloadable_links');
    }
    /**
     * @return null|bool
     */
    public function getDownloadableReadonly()
    {
        return $this->getDataByKey('downloadable_readonly');
    }
    /**
     * @return null|Mage_Downloadable_Model_Resource_Sample_Collection
     */
    public function getDownloadableSamples()
    {
        return $this->getDataByKey('downloadable_samples');
    }
    /**
     * @return null|int
     */
    public function getEntityTypeId()
    {
        return $this->getDataByKey('entity_type_id');
    }
    /**
     * @return null|bool
     */
    public function getForceReindexRequired()
    {
        return $this->getDataByKey('force_reindex_required');
    }
    /**
     * @return null|array
     */
    public function getGroupedLinkData()
    {
        return $this->getDataByKey('grouped_link_data');
    }
    /**
     * @return null|(null | bool)
     */
    public function getHasError()
    {
        return $this->getDataByKey('has_error');
    }
    /**
     * @return null|bool
     */
    public function getHasOptions()
    {
        return $this->getDataByKey('has_options');
    }
    /**
     * @return null|string
     */
    public function getImage()
    {
        return $this->getDataByKey('image');
    }
    /**
     * @return null|bool
     */
    public function getInventoryReadonly()
    {
        return $this->getDataByKey('inventory_readonly');
    }
    /**
     * @return null|bool
     */
    public function getIsChangedCategories()
    {
        return $this->getDataByKey('is_changed_categories');
    }
    /**
     * @return null|bool
     */
    public function getIsChangedWebsites()
    {
        return $this->getDataByKey('is_changed_websites');
    }
    /**
     * @return null|bool
     */
    public function getIsCustomOptionChanged()
    {
        return $this->getDataByKey('is_custom_option_changed');
    }
    /**
     * @return null|bool
     */
    public function getIsDefault()
    {
        return $this->getDataByKey('is_default');
    }
    /**
     * @return null|bool
     */
    public function getIsDuplicate()
    {
        return $this->getDataByKey('is_duplicate');
    }
    /**
     * @return null|bool
     */
    public function getIsMassupdate()
    {
        return $this->getDataByKey('is_massupdate');
    }
    /**
     * @return null|bool
     */
    public function getIsRecurring()
    {
        return $this->getDataByKey('is_recurring');
    }
    /**
     * @return null|bool
     */
    public function getIsRelationsChanged()
    {
        return $this->getDataByKey('is_relations_changed');
    }
    /**
     * @return null|bool
     */
    public function getLinksPurchasedSeparately()
    {
        return $this->getDataByKey('links_purchased_separately');
    }
    /**
     * @return null|array
     */
    public function getListSwatchAttrStockValues()
    {
        return $this->getDataByKey('list_swatch_attr_stock_values');
    }
    /**
     * @return null|array
     */
    public function getListSwatchAttrValues()
    {
        return $this->getDataByKey('list_swatch_attr_values');
    }
    /**
     * @return null|array
     */
    public function getMatchedRules()
    {
        return $this->getDataByKey('matched_rules');
    }
    /**
     * @return null|array
     */
    public function getMediaGallery()
    {
        return $this->getDataByKey('media_gallery');
    }
    /**
     * @return null|string
     */
    public function getMessage()
    {
        return $this->getDataByKey('message');
    }
    /**
     * @return null|string
     */
    public function getMetaDescription()
    {
        return $this->getDataByKey('meta_description');
    }
    /**
     * @return null|string
     */
    public function getMetaKeyword()
    {
        return $this->getDataByKey('meta_keyword');
    }
    /**
     * @return null|string
     */
    public function getMetaTitle()
    {
        return $this->getDataByKey('meta_title');
    }
    /**
     * @return null|string
     */
    public function getMsrpDisplayActualPriceType()
    {
        return $this->getDataByKey('msrp_display_actual_price_type');
    }
    /**
     * @return null|bool
     */
    public function getMsrpEnabled()
    {
        return $this->getDataByKey('msrp_enabled');
    }
    /**
     * @return null|Mage_Bundle_Model_Option
     */
    public function getOption()
    {
        return $this->getDataByKey('option');
    }
    /**
     * @return null|int
     */
    public function getOptionId()
    {
        return $this->getDataByKey('option_id');
    }
    /**
     * @return null|bool
     */
    public function getOptionsReadonly()
    {
        return $this->getDataByKey('options_readonly');
    }
    /**
     * @return null|int
     */
    public function getOriginalId()
    {
        return $this->getDataByKey('original_id');
    }
    /**
     * @return null|string
     */
    public function getPageLayout()
    {
        return $this->getDataByKey('page_layout');
    }
    /**
     * @return null|bool
     */
    public function getParentId()
    {
        return $this->getDataByKey('parent_id');
    }
    /**
     * @return null|array
     */
    public function getParentIds()
    {
        return $this->getDataByKey('parent_ids');
    }
    /**
     * @return null|int
     */
    public function getParentProductId()
    {
        return $this->getDataByKey('parent_product_id');
    }
    /**
     * @return null|array
     */
    public function getParentProductIds()
    {
        return $this->getDataByKey('parent_product_ids');
    }
    /**
     * @return null|int
     */
    public function getPopularity()
    {
        return $this->getDataByKey('popularity');
    }
    /**
     * @return null|string
     */
    public function getPosition()
    {
        return $this->getDataByKey('position');
    }
    /**
     * @return null|int
     */
    public function getPriceType()
    {
        return $this->getDataByKey('price_type');
    }
    /**
     * @return null|int
     */
    public function getProductId()
    {
        return $this->getDataByKey('product_id');
    }
    /**
     * @return null|array
     */
    public function getProductOptions()
    {
        return $this->getDataByKey('product_options');
    }
    /**
     * @return null|float
     */
    public function getQty()
    {
        return $this->getDataByKey('qty');
    }
    /**
     * @return null|string
     */
    public function getRealPriceHtml()
    {
        return $this->getDataByKey('real_price_html');
    }
    /**
     * @return null|array
     */
    public function getRecurringProfile()
    {
        return $this->getDataByKey('recurring_profile');
    }
    /**
     * @return null|array
     */
    public function getRelatedLinkData()
    {
        return $this->getDataByKey('related_link_data');
    }
    /**
     * @return null|bool
     */
    public function getRelatedReadonly()
    {
        return $this->getDataByKey('related_readonly');
    }
    /**
     * @return null|bool
     */
    public function getRequiredOptions()
    {
        return $this->getDataByKey('required_options');
    }
    /**
     * @return null|string
     */
    public function getReviewId()
    {
        return $this->getDataByKey('review_id');
    }
    /**
     * @return null|string
     */
    public function getSamplesTitle()
    {
        return $this->getDataByKey('samples_title');
    }
    /**
     * @return null|bool
     */
    public function getSelectionCanChangeQty()
    {
        return $this->getDataByKey('selection_can_change_qty');
    }
    /**
     * @return null|string
     */
    public function getSelectionId()
    {
        return $this->getDataByKey('selection_id');
    }
    /**
     * @return null|string
     */
    public function getSelectionPriceType()
    {
        return $this->getDataByKey('selection_price_type');
    }
    /**
     * @return null|float
     */
    public function getSelectionPriceValue()
    {
        return $this->getDataByKey('selection_price_value');
    }
    /**
     * @return null|float
     */
    public function getSelectionQty()
    {
        return $this->getDataByKey('selection_qty');
    }
    /**
     * @return null|string
     */
    public function getShipmentType()
    {
        return $this->getDataByKey('shipment_type');
    }
    /**
     * @return null|string
     */
    public function getShortDescription()
    {
        return $this->getDataByKey('short_description');
    }
    /**
     * @return null|bool
     */
    public function getSkipCheckRequiredOption()
    {
        return $this->getDataByKey('skip_check_required_option');
    }
    /**
     * @return null|bool
     */
    public function getSkipImagesOnDuplicate()
    {
        return $this->getDataByKey('skip_images_on_duplicate');
    }
    /**
     * @return null|string
     */
    public function getSmallImage()
    {
        return $this->getDataByKey('small_image');
    }
    /**
     * @return null|bool
     */
    public function getStickWithinParent()
    {
        return $this->getDataByKey('stick_within_parent');
    }
    /**
     * @return null|array
     */
    public function getStockData()
    {
        return $this->getDataByKey('stock_data');
    }
    /**
     * @return null|array
     */
    public function getSwatchPrices()
    {
        return $this->getDataByKey('swatch_prices');
    }
    /**
     * @return null|int
     */
    public function getTaxClassId()
    {
        return $this->getDataByKey('tax_class_id');
    }
    /**
     * @return null|(null | float)
     */
    public function getTaxPercent()
    {
        return $this->getDataByKey('tax_percent');
    }
    /**
     * @return null|string
     */
    public function getThumbnail()
    {
        return $this->getDataByKey('thumbnail');
    }
    /**
     * @return null|bool
     */
    public function getTypeHasOptions()
    {
        return $this->getDataByKey('type_has_options');
    }
    /**
     * @return null|bool
     */
    public function getTypeHasRequiredOptions()
    {
        return $this->getDataByKey('type_has_required_options');
    }
    /**
     * @return null|array
     */
    public function getUpSellLinkData()
    {
        return $this->getDataByKey('up_sell_link_data');
    }
    /**
     * @return null|bool
     */
    public function getUpsellReadonly()
    {
        return $this->getDataByKey('upsell_readonly');
    }
    /**
     * @return null|Varien_Object
     */
    public function getUrlDataObject()
    {
        return $this->getDataByKey('url_data_object');
    }
    /**
     * @return null|string
     */
    public function getUrlKey()
    {
        return $this->getDataByKey('url_key');
    }
    /**
     * @return null|int
     */
    public function getVisibility()
    {
        return $this->getDataByKey('visibility');
    }
    /**
     * @return null|bool
     */
    public function getWebsitesReadonly()
    {
        return $this->getDataByKey('websites_readonly');
    }
    /**
     * @return null|string
     */
    public function getWeightType()
    {
        return $this->getDataByKey('weight_type');
    }
    /**
     * @return null|int
     */
    public function getWishlistItemId()
    {
        return $this->getDataByKey('wishlist_item_id');
    }
    /**
     * @return null|int
     */
    public function getWishlistStoreId()
    {
        return $this->getDataByKey('wishlist_store_id');
    }
}
