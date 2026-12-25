<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Bundle
 */

/**
 * Bundle Type Model
 *
 * @package    Mage_Bundle
 */
class Mage_Bundle_Model_Product_Type extends Mage_Catalog_Model_Product_Type_Abstract
{
    /**
     * Product is composite
     *
     * @var bool
     */
    protected $_isComposite = true;

    /**
     * Cache key for Options Collection
     *
     * @var string
     */
    protected $_keyOptionsCollection        = '_cache_instance_options_collection';

    /**
     * Cache key for Selections Collection
     *
     * @var string
     */
    protected $_keySelectionsCollection     = '_cache_instance_selections_collection';

    /**
     * Cache key for used Selections
     *
     * @var string
     */
    protected $_keyUsedSelections           = '_cache_instance_used_selections';

    /**
     * Cache key for used selections ids
     *
     * @var string
     */
    protected $_keyUsedSelectionsIds        = '_cache_instance_used_selections_ids';

    /**
     * Cache key for used options
     *
     * @var string
     */
    protected $_keyUsedOptions              = '_cache_instance_used_options';

    /**
     * Cache key for used options ids
     *
     * @var string
     */
    protected $_keyUsedOptionsIds           = '_cache_instance_used_options_ids';

    /**
     * Product is configurable
     *
     * @var bool
     */
    protected $_canConfigure                = true;

    /**
     * Return relation info about used products
     *
     * @return Varien_Object Object with information data
     */
    #[Override]
    public function getRelationInfo()
    {
        $info = new Varien_Object();
        $info->setTable('bundle/selection')
            ->setParentFieldName('parent_product_id')
            ->setChildFieldName('product_id');
        return $info;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getChildrenIds($parentId, $required = true)
    {
        return Mage::getResourceSingleton('bundle/selection')
            ->getChildrenIds($parentId, $required);
    }

    /**
     * Retrieve parent ids array by requered child
     *
     * @param  array|int $childId
     * @return array
     */
    #[Override]
    public function getParentIdsByChild($childId)
    {
        return Mage::getResourceSingleton('bundle/selection')
            ->getParentIdsByChild($childId);
    }

    /**
     * Return product sku based on sku_type attribute
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return string
     */
    #[Override]
    public function getSku($product = null)
    {
        $sku = parent::getSku($product);

        if ($this->getProduct($product)->getDataByKey('sku_type')) {
            return $sku;
        }

        $skuParts = [$sku];
        if ($this->getProduct($product)->hasCustomOptions()) {
            $customOption = $this->getProduct($product)->getCustomOption('bundle_selection_ids');
            $selectionIds = unserialize($customOption->getValue(), ['allowed_classes' => false]);
            if (!empty($selectionIds)) {
                $selections = $this->getSelectionsByIds($selectionIds, $product);
                foreach ($selections->getItems() as $selection) {
                    $skuParts[] = $selection->getSku();
                }
            }
        }

        return implode('-', $skuParts);
    }

    /**
     * Return product weight based on weight_type attribute
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return float
     */
    #[Override]
    public function getWeight($product = null)
    {
        if ($this->getProduct($product)->getDataByKey('weight_type')) {
            return $this->getProduct($product)->getDataByKey('weight');
        }

        $weight = 0;
        if ($this->getProduct($product)->hasCustomOptions()) {
            $customOption = $this->getProduct($product)->getCustomOption('bundle_selection_ids');
            $selectionIds = unserialize($customOption->getValue(), ['allowed_classes' => false]);
            $selections = $this->getSelectionsByIds($selectionIds, $product);
            foreach ($selections->getItems() as $selection) {
                $qtyOption = $this->getProduct($product)
                    ->getCustomOption('selection_qty_' . $selection->getSelectionId());
                if ($qtyOption) {
                    $weight += $selection->getWeight() * $qtyOption->getValue();
                } else {
                    $weight += $selection->getWeight();
                }
            }
        }

        return $weight;
    }

    /**
     * Check is virtual product
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    #[Override]
    public function isVirtual($product = null)
    {
        if ($this->getProduct($product)->hasCustomOptions()) {
            $customOption = $this->getProduct($product)->getCustomOption('bundle_selection_ids');
            $selectionIds = unserialize($customOption->getValue(), ['allowed_classes' => false]);
            $selections = $this->getSelectionsByIds($selectionIds, $product);
            $virtualCount = 0;
            foreach ($selections->getItems() as $selection) {
                if ($selection->isVirtual()) {
                    $virtualCount++;
                }
            }

            if ($virtualCount === count($selections)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Before save type related data
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     */
    #[Override]
    public function beforeSave($product = null)
    {
        parent::beforeSave($product);
        $product = $this->getProduct($product);

        // If bundle product has dynamic weight, than delete weight attribute
        if (!$product->getDataByKey('weight_type') && $product->hasData('weight')) {
            $product->setData('weight', false);
        }

        if ($product->getPriceType() == Mage_Bundle_Model_Product_Price::PRICE_TYPE_DYNAMIC) {
            $product->setData(
                'msrp_enabled',
                Mage_Catalog_Model_Product_Attribute_Source_Msrp_Type_Enabled::MSRP_ENABLE_NO,
            );
            $product->unsetData('msrp');
            $product->unsetData('msrp_display_actual_price_type');
        }

        $product->canAffectOptions(false);

        if ($product->getCanSaveBundleSelections()) {
            $product->canAffectOptions(true);
            $selections = $product->getBundleSelectionsData();
            if ($selections) {
                $options = $product->getBundleOptionsData();
                if ($options) {
                    foreach ($options as $option) {
                        if (empty($option['delete']) || (int) $option['delete'] !== 1) {
                            $product->setTypeHasOptions(true);
                            if ((int) $option['required'] === 1) {
                                $product->setTypeHasRequiredOptions(true);
                                break;
                            }
                        }
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Save type related data
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function save($product = null)
    {
        parent::save($product);

        $product = $this->getProduct($product);
        /** @var Mage_Bundle_Model_Resource_Bundle $resource */
        $resource = Mage::getResourceModel('bundle/bundle');

        $options = $product->getBundleOptionsData();
        if ($options) {
            $selections = $product->getBundleSelectionsData();
            [$options, $selections] = $this->_checkBundleIds(
                $product,
                is_array($options) ? $options : [],
                is_array($selections) ? $selections : [],
            );

            $product->setIsRelationsChanged(true);

            foreach ($options as $key => $option) {
                if (isset($option['option_id']) && $option['option_id'] == '') {
                    unset($option['option_id']);
                }

                $optionModel = Mage::getModel('bundle/option')
                    ->setData($option)
                    ->setParentId($product->getId())
                    ->setStoreId($product->getStoreId());

                $optionModel->isDeleted((bool) $option['delete']);
                // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                $optionModel->save();

                $options[$key]['option_id'] = $optionModel->getOptionId();
            }

            $usedProductIds      = [];
            $excludeSelectionIds = [];

            if ($selections !== []) {
                foreach ($selections as $index => $group) {
                    foreach ($group as $selection) {
                        if (isset($selection['selection_id']) && $selection['selection_id'] == '') {
                            unset($selection['selection_id']);
                        }

                        $selection['is_default'] ??= 0;

                        $selectionModel = Mage::getModel('bundle/selection')
                            ->setData($selection)
                            ->setOptionId($options[$index]['option_id'])
                            ->setParentProductId($product->getId());

                        $selectionModel->isDeleted((bool) $selection['delete']);
                        // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                        $selectionModel->save();

                        $selection['selection_id'] = $selectionModel->getSelectionId();

                        if ($selectionModel->getSelectionId() && !$selectionModel->isDeleted()) {
                            $excludeSelectionIds[] = $selectionModel->getSelectionId();
                            $usedProductIds[] = $selectionModel->getProductId();
                        }
                    }
                }

                $resource->dropAllUnneededSelections($product->getId(), $excludeSelectionIds);
                $resource->saveProductRelations($product->getId(), array_unique($usedProductIds));
            }

            if ($product->getDataByKey('price_type') != $product->getOrigData('price_type')) {
                $resource->dropAllQuoteChildItems($product->getId());
            }
        }

        return $this;
    }

    /**
     * Refuse bundle option and selection ids that belong to another product
     *
     * save() updates or deletes the option or selection an id names and moves it to this product, so the id
     * of another product's option or selection would change or remove it. All ids are checked before anything
     * is saved. They are returned as the integers that were checked, as MySQL compares a string with the
     * integer id column, and ids that are not scalar are refused. An id that names no option or selection is
     * left to the save as before.
     *
     * @param  array<mixed>                            $options    bundle_options_data rows
     * @param  array<mixed>                            $selections bundle_selections_data rows, grouped by option
     * @return array{0: array<mixed>, 1: array<mixed>} the options and selections with integer ids
     * @throws Mage_Core_Exception
     */
    protected function _checkBundleIds(Mage_Catalog_Model_Product $product, array $options, array $selections): array
    {
        $optionIds = [];
        foreach ($options as $key => $option) {
            $optionId = $this->_getBundleRowId($option, 'option_id');
            if ($optionId !== null) {
                $options[$key]['option_id'] = $optionId;
                $optionIds[] = $optionId;
            }
        }

        $selectionIds = [];
        foreach ($selections as $index => $group) {
            if (!is_array($group)) {
                continue;
            }

            foreach ($group as $key => $selection) {
                $selectionId = $this->_getBundleRowId($selection, 'selection_id');
                if ($selectionId !== null) {
                    $selections[$index][$key]['selection_id'] = $selectionId;
                    $selectionIds[] = $selectionId;
                }
            }
        }

        $productId = (int) $product->getId();
        if ($optionIds !== []) {
            /** @var Mage_Bundle_Model_Resource_Option $optionResource */
            $optionResource = Mage::getResourceSingleton('bundle/option');
            foreach ($optionResource->getParentIdsByOptionIds($optionIds) as $optionId => $parentId) {
                if ($parentId !== $productId) {
                    Mage::throwException(
                        Mage::helper('bundle')->__('The bundle option with ID "%s" belongs to another product.', $optionId),
                    );
                }
            }
        }

        if ($selectionIds !== []) {
            /** @var Mage_Bundle_Model_Resource_Selection $selectionResource */
            $selectionResource = Mage::getResourceSingleton('bundle/selection');
            foreach ($selectionResource->getParentProductIdsBySelectionIds($selectionIds) as $selectionId => $parentId) {
                if ($parentId !== $productId) {
                    Mage::throwException(
                        Mage::helper('bundle')->__('The bundle selection with ID "%s" belongs to another product.', $selectionId),
                    );
                }
            }
        }

        return [$options, $selections];
    }

    /**
     * Get the id of a posted bundle option or selection row, or null for a new row
     *
     * @param  mixed               $row
     * @throws Mage_Core_Exception
     */
    protected function _getBundleRowId($row, string $idKey): ?int
    {
        $id = is_array($row) ? ($row[$idKey] ?? null) : null;
        if (in_array($id, [null, false, '', 0, '0'], true)) {
            return null;
        }

        if (!is_scalar($id)) {
            Mage::throwException(Mage::helper('bundle')->__('Invalid bundle option or selection ID.'));
        }

        return (int) $id;
    }

    /**
     * Retrieve bundle options items
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return array
     */
    public function getOptions($product = null)
    {
        return $this->getOptionsCollection($product)->getItems();
    }

    /**
     * Retrieve bundle options ids
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return array
     */
    public function getOptionsIds($product = null)
    {
        return $this->getOptionsCollection($product)->getAllIds();
    }

    /**
     * Retrieve bundle option collection
     *
     * @param  Mage_Catalog_Model_Product                   $product
     * @return Mage_Bundle_Model_Resource_Option_Collection
     */
    public function getOptionsCollection($product = null)
    {
        if (!$this->getProduct($product)->hasData($this->_keyOptionsCollection)) {
            $optionsCollection = Mage::getModel('bundle/option')->getResourceCollection()
                ->setProductIdFilter($this->getProduct($product)->getId())
                ->setPositionOrder();

            $storeId = $this->getStoreFilter($product);
            if ($storeId instanceof Mage_Core_Model_Store) {
                $storeId = $storeId->getId();
            }

            $optionsCollection->joinValues($storeId);
            $this->getProduct($product)->setData($this->_keyOptionsCollection, $optionsCollection);
        }

        return $this->getProduct($product)->getData($this->_keyOptionsCollection);
    }

    /**
     * Retrieve bundle selections collection based on used options
     *
     * @param  array                                           $optionIds
     * @param  Mage_Catalog_Model_Product                      $product
     * @return Mage_Bundle_Model_Resource_Selection_Collection
     */
    public function getSelectionsCollection($optionIds, $product = null)
    {
        $keyOptionIds = (is_array($optionIds) ? implode('_', $optionIds) : '');
        $key = $this->_keySelectionsCollection . $keyOptionIds;
        if (!$this->getProduct($product)->hasData($key)) {
            $storeId = $this->getProduct($product)->getStoreId();
            $selectionsCollection = Mage::getResourceModel('bundle/selection_collection')
                ->addAttributeToSelect(Mage::getSingleton('catalog/config')->getProductAttributes())
                ->addAttributeToSelect('tax_class_id') //used for calculation item taxes in Bundle with Dynamic Price
                ->setFlag('require_stock_items', true)
                ->setFlag('product_children', true)
                ->setPositionOrder()
                ->addStoreFilter($this->getStoreFilter($product))
                ->setStoreId($storeId)
                ->addFilterByRequiredOptions()
                ->setOptionIdsFilter($optionIds);

            if (!Mage::helper('catalog')->isPriceGlobal() && $storeId) {
                $websiteId = Mage::app()->getStore($storeId)->getWebsiteId();
                $selectionsCollection->joinPrices($websiteId);
            }

            $this->getProduct($product)->setData($key, $selectionsCollection);
        }

        return $this->getProduct($product)->getData($key);
    }

    /**
     * Method is needed for specific actions to change given quote options values
     * according current product type logic
     * Example: the cataloginventory validation of decimal qty can change qty to int,
     * so need to change quote item qty option value too.
     *
     * @param  array                      $options
     * @param  mixed                      $value
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     */
    #[Override]
    public function updateQtyOption($options, Varien_Object $option, $value, $product = null)
    {
        $optionProduct      = $option->getProduct($product);
        $optionUpdateFlag   = $option->getHasQtyOptionUpdate();
        $optionCollection   = $this->getOptionsCollection($product);

        $selections = $this->getSelectionsCollection($optionCollection->getAllIds(), $product);

        foreach ($selections as $selection) {
            if ($selection->getProductId() == $optionProduct->getId()) {
                foreach ($options as &$option) {
                    if ($option->getCode() == 'selection_qty_' . $selection->getSelectionId()) {
                        if ($optionUpdateFlag) {
                            $option->setValue((int) $option->getValue());
                        } else {
                            $option->setValue($value);
                        }
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Prepare Quote Item Quantity
     *
     * @param  mixed                      $qty
     * @param  Mage_Catalog_Model_Product $product
     * @return int
     */
    #[Override]
    public function prepareQuoteItemQty($qty, $product = null)
    {
        return (int) $qty;
    }

    /**
     * Checking if we can sale this bundle
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    #[Override]
    public function isSalable($product = null)
    {
        $salable = parent::isSalable($product);
        if (!is_null($salable)) {
            return $salable;
        }

        $optionCollection = $this->getOptionsCollection($product);

        if (!count($optionCollection->getItems())) {
            return false;
        }

        $requiredOptionIds = [];

        foreach ($optionCollection->getItems() as $option) {
            if ($option->getRequired()) {
                $requiredOptionIds[$option->getId()] = 0;
            }
        }

        $selectionCollection = $this->getSelectionsCollection($optionCollection->getAllIds(), $product);

        if (!count($selectionCollection->getItems())) {
            return false;
        }

        $salableSelectionCount = 0;
        /** @var Mage_Bundle_Model_Selection $selection */
        foreach ($selectionCollection as $selection) {
            if ($selection->isSalable()) {
                $requiredOptionIds[$selection->getOptionId()] = 1;
                $salableSelectionCount++;
            }
        }

        return (array_sum($requiredOptionIds) === count($requiredOptionIds) && $salableSelectionCount);
    }

    /**
     * Prepare product and its configuration to be added to some products list.
     * Perform standard preparation process and then prepare of bundle selections options.
     *
     * @param  Mage_Catalog_Model_Product $product
     * @param  string                     $processMode
     * @return array|string
     */
    #[Override]
    protected function _prepareProduct(Varien_Object $buyRequest, $product, $processMode)
    {
        $result = parent::_prepareProduct($buyRequest, $product, $processMode);

        if (is_string($result)) {
            return $result;
        }

        $selections = [];
        $product = $this->getProduct($product);
        $isStrictProcessMode = $this->_isStrictProcessMode($processMode);

        $skipSaleableCheck = Mage::helper('catalog/product')->getSkipSaleableCheck();
        $_appendAllSelections = (bool) $product->getSkipCheckRequiredOption() || $skipSaleableCheck;

        /** @var null|array<int, string|string[]> $options */
        $options = $buyRequest->getBundleOption();
        if (is_array($options)) {
            $qtys = $buyRequest->getBundleOptionQty();

            $product->getTypeInstance(true)->setStoreFilter($product->getStoreId(), $product);
            $optionsCollection = $this->getOptionsCollection($product);

            $options = $this->_normalizeBundleOptions($options, $optionsCollection, $isStrictProcessMode);
            if ($options === null) {
                return $this->getSpecifyOptionMessage();
            }

            $optionIds = array_keys($options);

            if ($optionIds === [] && $isStrictProcessMode) {
                return Mage::helper('bundle')->__('Please select options for product.');
            }

            if (!$this->getProduct($product)->getSkipCheckRequiredOption() && $isStrictProcessMode) {
                foreach ($optionsCollection->getItems() as $option) {
                    if ($option->getRequired() && !isset($options[$option->getId()])) {
                        return Mage::helper('bundle')->__('Required options are not selected.');
                    }
                }
            }

            $selectionIds = [];
            // option ids each selection was posted under, so a selection can't stand in for another option
            $postedOptionIds = [];

            foreach ($options as $postedOptionId => $optionSelectionIds) {
                foreach ($optionSelectionIds as $id) {
                    $selectionIds[] = $id;
                    $postedOptionIds[$id][] = $postedOptionId;
                }
            }

            // If product has not been configured yet then $selections array should be empty
            if ($selectionIds !== []) {
                $selections = $this->getSelectionsByIds($selectionIds, $product);

                // An id that loads nothing (unknown, or not available in this store) would leave its option
                // without a selection after the required check above has counted the option as selected
                $loadedSelectionIds = [];
                foreach ($selections->getItems() as $selection) {
                    $loadedSelectionIds[] = (int) $selection->getSelectionId();
                }

                if ($isStrictProcessMode && array_diff($selectionIds, $loadedSelectionIds) !== []) {
                    return $this->getSpecifyOptionMessage();
                }

                // Check if added selections are still on sale
                foreach ($selections->getItems() as $selection) {
                    // Selection ids are loaded without a product filter: refuse a selection of another bundle,
                    // or one posted under another option of this bundle, which would pass that option's required check
                    $selectionOptionId = (int) $selection->getOptionId();
                    $selectedOption = $optionsCollection->getItemById($selectionOptionId);
                    if ($selectedOption === null
                        || array_diff($postedOptionIds[(int) $selection->getSelectionId()] ?? [], [$selectionOptionId]) !== []
                    ) {
                        return $this->getSpecifyOptionMessage();
                    }

                    if (!$selection->isSalable() && !$skipSaleableCheck) {
                        $moreSelections = count($options[$selectionOptionId] ?? []) > 1;

                        if ($selectedOption->getRequired()
                            && (!$selectedOption->isMultiSelection() || ($selectedOption->isMultiSelection() && !$moreSelections))
                        ) {
                            return Mage::helper('bundle')->__('Selected required options are not available.');
                        }
                    }
                }

                $optionsCollection->appendSelections($selections, false, $_appendAllSelections);

                $selections = $selections->getItems();
            } else {
                $selections = [];
            }
        } else {
            $product->setOptionsValidationFail(true);
            $product->getTypeInstance(true)->setStoreFilter($product->getStoreId(), $product);

            /** @var Mage_Bundle_Model_Product_Type $productType */
            $productType = $product->getTypeInstance(true);

            $optionCollection = $productType->getOptionsCollection($product);

            $optionIds = $productType->getOptionsIds($product);

            $selectionCollection = $productType->getSelectionsCollection(
                $optionIds,
                $product,
            );

            $options = $optionCollection->appendSelections($selectionCollection, false, $_appendAllSelections);

            foreach ($options as $option) {
                if ($option->getRequired() && count($option->getSelections()) === 1) {
                    $selections = array_merge($selections, $option->getSelections());
                } else {
                    $selections = [];
                    break;
                }
            }
        }

        if (count($selections) > 0 || !$isStrictProcessMode) {
            $uniqueKey = [$product->getId()];
            $selectionIds = [];

            // Shuffle selection array by option position
            usort($selections, $this->shakeSelections(...));

            foreach ($selections as $selection) {
                if ($selection->getSelectionCanChangeQty() && isset($qtys[$selection->getOptionId()])) {
                    $qty = (float) $qtys[$selection->getOptionId()] > 0 ? $qtys[$selection->getOptionId()] : 1;
                } else {
                    $qty = (float) $selection->getSelectionQty() ? $selection->getSelectionQty() : 1;
                }

                $qty = (float) $qty;

                $product->addCustomOption('selection_qty_' . $selection->getSelectionId(), $qty, $selection);
                $selection->addCustomOption('selection_id', $selection->getSelectionId());
                $product->addCustomOption('product_qty_' . $selection->getId(), $qty, $selection);

                /*
                 * Create extra attributes that will be converted to product options in order item
                 * for selection (not for all bundle)
                 */
                /**
                 * @var Mage_Bundle_Model_Product_Price $priceModel
                 */
                $priceModel = $product->getPriceModel();
                $price = $priceModel->getSelectionFinalTotalPrice($product, $selection, 0, $qty);
                $attributes = [
                    'price'         => Mage::app()->getStore()->convertPrice($price),
                    'qty'           => $qty,
                    'option_label'  => $selection->getOption()->getTitle(),
                    'option_id'     => $selection->getOption()->getId(),
                ];

                $_result = $selection->getTypeInstance(true)->prepareForCart($buyRequest, $selection);
                if (is_string($_result)) {
                    return $_result;
                }

                if (!isset($_result[0])) {
                    return Mage::helper('checkout')->__('Cannot add item to the shopping cart.');
                }

                $result[] = $_result[0]->setParentProductId($product->getId())
                    ->addCustomOption('bundle_option_ids', serialize(array_map(\intval(...), $optionIds)))
                    ->addCustomOption('bundle_selection_attributes', serialize($attributes));

                if ($isStrictProcessMode) {
                    $_result[0]->setCartQty($qty);
                }

                $selectionIds[] = $_result[0]->getSelectionId();
                $uniqueKey[] = $_result[0]->getSelectionId();
                $uniqueKey[] = $qty;
            }

            // "unique" key for bundle selection and add it to selections and bundle for selections
            $uniqueKey = implode('_', $uniqueKey);
            foreach ($result as $item) {
                $item->addCustomOption('bundle_identity', $uniqueKey);
            }

            $product->addCustomOption('bundle_option_ids', serialize(array_map(\intval(...), $optionIds)));
            $product->addCustomOption('bundle_selection_ids', serialize($selectionIds));

            return $result;
        }

        return $this->getSpecifyOptionMessage();
    }

    /**
     * Validate the bundle_option values of a buy request against the options of the bundle
     *
     * Returns the selection ids posted for each option of this bundle as plain, distinct integers. Empty values
     * ('', '0', empty arrays) mean "no selection" and are dropped. A key that is not an option of this bundle,
     * an id that is not a plain positive integer, a repeated id, or more than one selection for a radio or
     * drop-down option makes the request invalid in strict mode; in lite mode that option is treated as not
     * selected.
     *
     * @param  array<mixed>                                 $bundleOptions
     * @param  Mage_Bundle_Model_Resource_Option_Collection $optionsCollection
     * @param  bool                                         $isStrictProcessMode
     * @return null|array<int, list<int>>                   null when the request is invalid in strict mode
     */
    protected function _normalizeBundleOptions(array $bundleOptions, $optionsCollection, $isStrictProcessMode)
    {
        $normalized = [];
        /** @var Mage_Bundle_Model_Option $option */
        foreach ($optionsCollection->getItems() as $option) {
            $optionId = (int) $option->getId();
            if (!array_key_exists($optionId, $bundleOptions)) {
                continue;
            }

            $selectionIds = $this->_normalizeSelectionIds($bundleOptions[$optionId]);
            unset($bundleOptions[$optionId]);

            if ($selectionIds !== null && count($selectionIds) > 1 && !$option->isMultiSelection()) {
                $selectionIds = null;
            }

            if ($selectionIds === null) {
                if ($isStrictProcessMode) {
                    return null;
                }

                continue;
            }

            if ($selectionIds !== []) {
                $normalized[$optionId] = $selectionIds;
            }
        }

        // Whatever is left was posted under a key that is not an option of this bundle
        if ($isStrictProcessMode) {
            foreach ($bundleOptions as $value) {
                if ($this->_normalizeSelectionIds($value) !== []) {
                    return null;
                }
            }
        }

        return $normalized;
    }

    /**
     * Return the selection ids of one bundle_option value as plain, distinct integers
     *
     * @param  mixed          $value a selection id, or a list of them for a checkbox or multiple select option
     * @return null|list<int> null when an id is malformed or repeated
     */
    protected function _normalizeSelectionIds($value)
    {
        $selectionIds = [];
        foreach (is_array($value) ? $value : [$value] as $id) {
            if (in_array($id, [null, '', '0', 0], true)) {
                continue;
            }

            if (is_string($id) && ctype_digit($id)) {
                $id = (int) $id;
            }

            if (!is_int($id) || $id <= 0 || in_array($id, $selectionIds, true)) {
                return null;
            }

            $selectionIds[] = $id;
        }

        return $selectionIds;
    }

    /**
     * Retrieve message for specify option(s)
     *
     * @return string
     */
    #[Override]
    public function getSpecifyOptionMessage()
    {
        return Mage::helper('bundle')->__('Please specify product option(s).');
    }

    /**
     * Retrieve bundle selections collection based on ids
     *
     * @param  array                                           $selectionIds
     * @param  Mage_Catalog_Model_Product                      $product
     * @return Mage_Bundle_Model_Resource_Selection_Collection
     */
    public function getSelectionsByIds($selectionIds, $product = null)
    {
        sort($selectionIds);

        $usedSelections     = $this->getProduct($product)->getData($this->_keyUsedSelections);
        $usedSelectionsIds  = $this->getProduct($product)->getData($this->_keyUsedSelectionsIds);

        if (!$usedSelections || serialize($usedSelectionsIds) !== serialize($selectionIds)) {
            $storeId = $this->getProduct($product)->getStoreId();
            $usedSelections = Mage::getResourceModel('bundle/selection_collection')
                ->addAttributeToSelect('*')
                ->setFlag('require_stock_items', true)
                ->setFlag('product_children', true)
                ->addStoreFilter($this->getStoreFilter($product))
                ->setStoreId($storeId)
                ->setPositionOrder()
                ->addFilterByRequiredOptions()
                ->setSelectionIdsFilter($selectionIds);

            if (!Mage::helper('catalog')->isPriceGlobal() && $storeId) {
                $websiteId = Mage::app()->getStore($storeId)->getWebsiteId();
                $usedSelections->joinPrices($websiteId);
            }

            $this->getProduct($product)->setData($this->_keyUsedSelections, $usedSelections);
            $this->getProduct($product)->setData($this->_keyUsedSelectionsIds, $selectionIds);
        }

        return $usedSelections;
    }

    /**
     * Retrieve bundle options collection based on ids
     *
     * @param  array                                        $optionIds
     * @param  Mage_Catalog_Model_Product                   $product
     * @return Mage_Bundle_Model_Resource_Option_Collection
     */
    public function getOptionsByIds($optionIds, $product = null)
    {
        sort($optionIds);

        $usedOptions     = $this->getProduct($product)->getData($this->_keyUsedOptions);
        $usedOptionsIds  = $this->getProduct($product)->getData($this->_keyUsedOptionsIds);

        if (!$usedOptions || serialize($usedOptionsIds) !== serialize($optionIds)) {
            $usedOptions = Mage::getModel('bundle/option')->getResourceCollection()
                ->setProductIdFilter($this->getProduct($product)->getId())
                ->setPositionOrder()
                ->joinValues(Mage::app()->getStore()->getId())
                ->setIdFilter($optionIds);
            $this->getProduct($product)->setData($this->_keyUsedOptions, $usedOptions);
            $this->getProduct($product)->setData($this->_keyUsedOptionsIds, $optionIds);
        }

        return $usedOptions;
    }

    /**
     * Prepare additional options/information for order item which will be
     * created from this product
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return array
     */
    #[Override]
    public function getOrderOptions($product = null)
    {
        $optionArr = parent::getOrderOptions($product);

        $bundleOptions = [];

        $product = $this->getProduct($product);

        /**
         * @var Mage_Bundle_Model_Product_Price $priceModel
         */
        $priceModel = $product->getPriceModel();

        if ($product->hasCustomOptions()) {
            $customOption = $product->getCustomOption('bundle_option_ids');
            $optionIds = unserialize($customOption->getValue(), ['allowed_classes' => false]);
            $options = $this->getOptionsByIds($optionIds, $product);
            $customOption = $product->getCustomOption('bundle_selection_ids');
            $selectionIds = unserialize($customOption->getValue(), ['allowed_classes' => false]);
            $selections = $this->getSelectionsByIds($selectionIds, $product);
            foreach ($selections->getItems() as $selection) {
                if ($selection->isSalable()) {
                    $selectionQty = $product->getCustomOption('selection_qty_' . $selection->getSelectionId());
                    if ($selectionQty) {
                        $price = $priceModel->getSelectionFinalTotalPrice(
                            $product,
                            $selection,
                            0,
                            $selectionQty->getValue(),
                        );

                        $option = $options->getItemById($selection->getOptionId());
                        $bundleOptions[$option->getId()] ??= [
                            'option_id' => $option->getId(),
                            'label' => $option->getTitle(),
                            'value' => [],
                        ];

                        $bundleOptions[$option->getId()]['value'][] = [
                            'title' => $selection->getName(),
                            'qty'   => $selectionQty->getValue(),
                            'price' => Mage::app()->getStore()->convertPrice($price),
                        ];
                    }
                }
            }
        }

        $optionArr['bundle_options'] = $bundleOptions;

        /**
         * Product Prices calculations save
         */
        $optionArr['product_calculations'] = $product->getPriceType() ? self::CALCULATE_PARENT : self::CALCULATE_CHILD;
        $optionArr['shipment_type'] = $product->getShipmentType();

        return $optionArr;
    }

    /**
     * Sort selections method for usort function
     * Sort selections by option position, selection position and selection id
     *
     * @param  Mage_Catalog_Model_Product $a
     * @param  Mage_Catalog_Model_Product $b
     * @return int
     */
    public function shakeSelections($a, $b)
    {
        return [
            $a->getOption()->getPosition(),
            $a->getOptionId(),
            $a->getPosition(),
            $a->getSelectionId(),
        ] <=> [
            $b->getOption()->getPosition(),
            $b->getOptionId(),
            $b->getPosition(),
            $b->getSelectionId(),
        ];
    }

    /**
     * Return true if product has options
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    #[Override]
    public function hasOptions($product = null)
    {
        $product    = $this->getProduct($product);
        $this->setStoreFilter($product->getStoreId(), $product);
        $optionIds  = $this->getOptionsCollection($product)->getAllIds();
        $collection = $this->getSelectionsCollection($optionIds, $product);
        return count($collection) > 0 || $product->getOptions();
    }

    /**
     * Allow for updates of chidren qty's
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return true
     */
    #[Override]
    public function getForceChildItemQtyChanges($product = null)
    {
        return true;
    }

    /**
     * Retrieve additional searchable data from type instance
     * Using based on product id and store_id data
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return array
     */
    #[Override]
    public function getSearchableData($product = null)
    {
        $searchData = parent::getSearchableData($product);
        $product = $this->getProduct($product);

        $optionSearchData = Mage::getSingleton('bundle/option')
            ->getSearchableData($product->getId(), $product->getStoreId());
        if ($optionSearchData) {
            return array_merge($searchData, $optionSearchData);
        }

        return $searchData;
    }

    /**
     * Check if product can be bought
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function checkProductBuyState($product = null)
    {
        parent::checkProductBuyState($product);
        $product            = $this->getProduct($product);
        $productOptionIds   = $this->getOptionsIds($product);
        $productSelections  = $this->getSelectionsCollection($productOptionIds, $product);
        $selectionIds       = $product->getCustomOption('bundle_selection_ids');
        $selectionIds       = (array) unserialize($selectionIds->getValue(), ['allowed_classes' => false]);

        $buyRequest         = $product->getCustomOption('info_buyRequest');
        $buyRequest         = new Varien_Object(unserialize($buyRequest->getValue(), ['allowed_classes' => false]));

        $bundleOption       = $buyRequest->getBundleOption();

        if (empty($bundleOption) && $selectionIds === []) {
            Mage::throwException($this->getSpecifyOptionMessage());
        }

        $skipSaleableCheck = Mage::helper('catalog/product')->getSkipSaleableCheck();
        // selection ids in the cart item per option they belong to
        $selectedByOption = [];
        foreach ($selectionIds as $selectionId) {
            $selection = $productSelections->getItemById($selectionId);
            if (!$selection || (!$selection->isSalable() && !$skipSaleableCheck)) {
                Mage::throwException(
                    Mage::helper('bundle')->__('Selected required options are not available.'),
                );
            }

            $selectedByOption[(int) $selection->getOptionId()][(int) $selection->getSelectionId()] = true;
        }

        // Decide on the selections the item holds rather than on the buy request, so that items added before
        // the buy request was validated can't be ordered without a required option or with several selections
        // of a radio or drop-down option
        $product->getTypeInstance(true)->setStoreFilter($product->getStoreId(), $product);
        $optionsCollection = $this->getOptionsCollection($product);
        /** @var Mage_Bundle_Model_Option $option */
        foreach ($optionsCollection->getItems() as $option) {
            $selectedCount = count($selectedByOption[(int) $option->getId()] ?? []);
            if ($selectedCount > 1 && !$option->isMultiSelection()) {
                Mage::throwException($this->getSpecifyOptionMessage());
            }

            if ($option->getRequired() && $selectedCount === 0 && !$product->getSkipCheckRequiredOption()) {
                Mage::throwException(
                    Mage::helper('bundle')->__('Required options are not selected.'),
                );
            }
        }

        return $this;
    }

    /**
     * Retrieve products divided into groups required to purchase
     * At least one product in each group has to be purchased
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return array
     */
    #[Override]
    public function getProductsToPurchaseByReqGroups($product = null)
    {
        $product = $this->getProduct($product);
        $groups = [];
        $allProducts = [];
        $hasRequiredOptions = false;
        foreach ($this->getOptions($product) as $option) {
            $groupProducts = [];
            foreach ($this->getSelectionsCollection([$option->getId()], $product) as $childProduct) {
                $groupProducts[] = $childProduct;
                $allProducts[] = $childProduct;
            }

            if ($option->getRequired()) {
                $groups[] = $groupProducts;
                $hasRequiredOptions = true;
            }
        }

        if (!$hasRequiredOptions) {
            return [$allProducts];
        }

        return $groups;
    }

    /**
     * Prepare selected options for bundle product
     *
     * @inheritDoc
     * @return array<string, string[]|string[][]>
     */
    #[Override]
    public function processBuyRequest($product, $buyRequest)
    {
        /** @var null|array<int, string|string[]> $option */
        $option     = $buyRequest->getBundleOption();
        /** @var null|string[] $optionQty */
        $optionQty  = $buyRequest->getBundleOptionQty();

        $option     = (is_array($option)) ? array_filter($option, fn(mixed $value) => (int) $value !== 0) : [];
        $optionQty  = (is_array($optionQty)) ? array_filter($optionQty, fn(mixed $value) => (float) $value !== 0.0) : [];

        return [
            'bundle_option'     => $option,
            'bundle_option_qty' => $optionQty,
        ];
    }

    /**
     * Check if product can be configured
     *
     * @param  Mage_Catalog_Model_Product $product
     * @return bool
     */
    #[Override]
    public function canConfigure($product = null)
    {
        return $product instanceof Mage_Catalog_Model_Product
            && $product->isAvailable()
            && parent::canConfigure();
    }

    /**
     * Check if Minimum Advertise Price is enabled at least in one option
     *
     * @param  Mage_Catalog_Model_Product $product
     * @param  int                        $visibility
     * @return null|bool
     */
    #[Override]
    public function isMapEnabledInOptions($product, $visibility = null)
    {
        /**
         * @TODO: In order to clarify is MAP enabled for product we can check associated products.
         * Commented for future improvements.
         */
        /*
        $collection = $this->getUsedProductCollection($product);
        $helper = Mage::helper('catalog');

        $result = null;
        $parentVisibility = $product->getMsrpDisplayActualPriceType();
        if ($parentVisibility === null) {
            $parentVisibility = $helper->getMsrpDisplayActualPriceType();
        }
        $visibilities = array($parentVisibility);
        foreach ($collection as $item) {
            if ($helper->canApplyMsrp($item)) {
                $productVisibility = $item->getMsrpDisplayActualPriceType();
                if ($productVisibility === null) {
                    $productVisibility = $helper->getMsrpDisplayActualPriceType();
                }
                $visibilities[] = $productVisibility;
                $result = true;
            }
        }

        if ($result && $visibility !== null) {
            if ($visibilities) {
                $maxVisibility = max($visibilities);
                $result = $result && $maxVisibility == $visibility;
            } else {
                $result = false;
            }
        }

        return $result;
        */

        return null;
    }
}
