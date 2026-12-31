<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */
/**
 * Catalog product option model
 *
 * @package    Mage_Catalog
 *
 * @method Mage_Catalog_Model_Resource_Product_Option            _getResource()
 * @method Mage_Catalog_Model_Resource_Product_Option_Collection getCollection()
 * @method Mage_Catalog_Model_Resource_Product_Option            getResource()
 * @method Mage_Catalog_Model_Resource_Product_Option_Collection getResourceCollection()
 * @method $this                                                 setFileExtension(string $value)
 * @method $this                                                 setImageSizeX(int $value)
 * @method $this                                                 setImageSizeY(int $value)
 * @method $this                                                 setIsRequire(int $value)
 * @method $this                                                 setMaxCharacters(int $value)
 * @method $this                                                 setOptionId(null|int $value)
 * @method $this                                                 setProductId(null|string $value)
 * @method $this                                                 setSku(string $value)
 * @method $this                                                 setSortOrder(int $value)
 * @method $this                                                 setType(string $value)
 *
 * @property bool $decoratedIsLast
 */
class Mage_Catalog_Model_Product_Option extends Mage_Core_Model_Abstract
{
    /**
     * Option group text
     */
    public const OPTION_GROUP_TEXT   = 'text';

    /**
     * Option group file
     */
    public const OPTION_GROUP_FILE   = 'file';

    /**
     * Option group select
     */
    public const OPTION_GROUP_SELECT = 'select';

    /**
     * Option group date
     */
    public const OPTION_GROUP_DATE   = 'date';

    /**
     * Option type field
     */
    public const OPTION_TYPE_FIELD     = 'field';

    /**
     * Option type area
     */
    public const OPTION_TYPE_AREA      = 'area';

    /**
     * Option group file
     */
    public const OPTION_TYPE_FILE      = 'file';

    /**
     * Option type drop down
     */
    public const OPTION_TYPE_DROP_DOWN = 'drop_down';

    /**
     * Option type radio
     */
    public const OPTION_TYPE_RADIO     = 'radio';

    /**
     * Option type checkbox
     */
    public const OPTION_TYPE_CHECKBOX  = 'checkbox';

    /**
     * Option type multiple
     */
    public const OPTION_TYPE_MULTIPLE  = 'multiple';

    /**
     * Option type date
     */
    public const OPTION_TYPE_DATE      = 'date';

    /**
     * Option type date/time
     */
    public const OPTION_TYPE_DATE_TIME = 'date_time';

    /**
     * Option type time
     */
    public const OPTION_TYPE_TIME      = 'time';

    /**
     * Config node that lists the custom option groups and their types
     */
    public const XML_PATH_CUSTOM_OPTION_GROUPS = 'global/catalog/product/options/custom/groups';

    /**
     * Product instance
     *
     * @var Mage_Catalog_Model_Product
     */
    protected $_product;

    /**
     * Options
     *
     * @var array
     */
    protected $_options = [];

    /**
     * Value instance
     *
     * @var Mage_Catalog_Model_Product_Option_Value
     */
    protected $_valueInstance;

    /**
     * Values
     *
     * @var array
     */
    protected $_values = [];

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('catalog/product_option');
    }

    /**
     * Add value of option to values array
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addValue(Mage_Catalog_Model_Product_Option_Value $value)
    {
        $this->_values[$value->getId()] = $value;
        return $this;
    }

    /**
     * Get value by given id
     *
     * @param  int|string                              $valueId
     * @return Mage_Catalog_Model_Product_Option_Value
     */
    public function getValueById($valueId)
    {
        return $this->_values[$valueId] ?? null;
    }

    /**
     * Get values
     *
     * @return Mage_Catalog_Model_Product_Option_Value[]
     */
    public function getValues()
    {
        return $this->_values;
    }

    /**
     * Retrieve value instance
     *
     * @return Mage_Catalog_Model_Product_Option_Value
     */
    public function getValueInstance()
    {
        if (!$this->_valueInstance) {
            $this->_valueInstance = Mage::getSingleton('catalog/product_option_value');
        }

        return $this->_valueInstance;
    }

    /**
     * Add option for save it
     *
     * @param  array $option
     * @return $this
     */
    public function addOption($option)
    {
        $this->_options[] = $option;
        return $this;
    }

    /**
     * Get all options
     *
     * @return array
     */
    public function getOptions()
    {
        return $this->_options;
    }

    /**
     * Set options for array
     *
     * @param  array $options
     * @return $this
     */
    public function setOptions($options)
    {
        $this->_options = $options;
        return $this;
    }

    /**
     * Set options to empty array
     *
     * @return $this
     */
    public function unsetOptions()
    {
        $this->_options = [];
        return $this;
    }

    /**
     * Retrieve product instance
     *
     * @return Mage_Catalog_Model_Product
     */
    public function getProduct()
    {
        return $this->_product;
    }

    /**
     * Set product instance
     *
     * @return $this
     */
    public function setProduct(?Mage_Catalog_Model_Product $product = null)
    {
        $this->_product = $product;
        return $this;
    }

    /**
     * Get group name of option by given option type
     *
     * @param  string $type
     * @return string
     */
    public function getGroupByType($type = null)
    {
        $type ??= $this->getType();

        $optionGroupsToTypes = [
            self::OPTION_TYPE_FIELD => self::OPTION_GROUP_TEXT,
            self::OPTION_TYPE_AREA => self::OPTION_GROUP_TEXT,
            self::OPTION_TYPE_FILE => self::OPTION_GROUP_FILE,
            self::OPTION_TYPE_DROP_DOWN => self::OPTION_GROUP_SELECT,
            self::OPTION_TYPE_RADIO => self::OPTION_GROUP_SELECT,
            self::OPTION_TYPE_CHECKBOX => self::OPTION_GROUP_SELECT,
            self::OPTION_TYPE_MULTIPLE => self::OPTION_GROUP_SELECT,
            self::OPTION_TYPE_DATE => self::OPTION_GROUP_DATE,
            self::OPTION_TYPE_DATE_TIME => self::OPTION_GROUP_DATE,
            self::OPTION_TYPE_TIME => self::OPTION_GROUP_DATE,
        ];

        return $optionGroupsToTypes[$type] ?? '';
    }

    /**
     * Get the codes of the custom option types configured under global/catalog/product/options/custom/groups
     *
     * This is the list the product editor's Input Type drop-down and the custom option API offer. Extensions add
     * types through the same config node.
     *
     * @return list<string>
     */
    public function getConfiguredTypes(): array
    {
        $types = [];
        $groups = Mage::getConfig()?->getNode(self::XML_PATH_CUSTOM_OPTION_GROUPS);
        if (!$groups instanceof Varien_Simplexml_Element) {
            return $types;
        }

        foreach ($groups->children() as $group) {
            $groupTypes = $group->types;
            if (!$groupTypes instanceof Varien_Simplexml_Element) {
                continue;
            }

            foreach ($groupTypes->children() as $type) {
                $types[] = $type->getName();
            }
        }

        return $types;
    }

    /**
     * Check that a custom option type is one of the configured option types
     *
     * @param mixed $type
     */
    public function isConfiguredType($type): bool
    {
        return is_string($type) && in_array($type, $this->getConfiguredTypes(), true);
    }

    /**
     * Group model factory
     *
     * @param  string                                         $type Option type
     * @return Mage_Catalog_Model_Product_Option_Type_Default
     * @throws Mage_Core_Exception
     */
    public function groupFactory($type)
    {
        $group = $this->getGroupByType($type);
        if (!empty($group)) {
            /** @var Mage_Catalog_Model_Product_Option_Type_Default $model */
            $model = Mage::getModel('catalog/product_option_type_' . $group);
            return $model;
        }

        Mage::throwException(Mage::helper('catalog')->__('Wrong option type to get group instance.'));
    }

    /**
     * Save options.
     *
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Throwable
     */
    public function saveOptions()
    {
        // The product's option instance is a singleton, so rows left here would be saved again for the next
        // product saved in the request, even when this save is refused.
        $options = $this->getOptions();
        $this->unsetOptions();

        $this->_checkOptionIds($options);
        foreach ($options as $option) {
            $this->setData($option)
                ->setData('product_id', $this->getProduct()->getId())
                ->setData('store_id', $this->getProduct()->getStoreId());

            if ($this->getDataByKey('option_id') == '0') {
                $this->unsetData('option_id');
            } else {
                $this->setId($this->getDataByKey('option_id'));
            }

            $isEdit = (bool) $this->getId();

            if ($this->getDataByKey('is_delete') == '1') {
                if ($isEdit) {
                    $this->getValueInstance()->deleteValue($this->getId());
                    $this->deletePrices($this->getId());
                    $this->deleteTitles($this->getId());
                    // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                    $this->delete();
                }
            } else {
                if ($this->getDataByKey('previous_type') != '') {
                    $previousType = $this->getDataByKey('previous_type');

                    /**
                     * if previous option has different group from one is came now
                     * need to remove all data of previous group
                     */
                    if ($this->getGroupByType($previousType) != $this->getGroupByType($this->getDataByKey('type'))) {
                        switch ($this->getGroupByType($previousType)) {
                            case self::OPTION_GROUP_SELECT:
                                $this->unsetData('values');
                                if ($isEdit) {
                                    $this->getValueInstance()->deleteValue($this->getId());
                                }

                                break;
                            case self::OPTION_GROUP_FILE:
                                $this->setData('file_extension', '');
                                $this->setData('image_size_x', '0');
                                $this->setData('image_size_y', '0');
                                break;
                            case self::OPTION_GROUP_TEXT:
                                $this->setData('max_characters', '0');
                                break;
                            case self::OPTION_GROUP_DATE:
                                break;
                        }

                        if ($this->getGroupByType($this->getDataByKey('type')) == self::OPTION_GROUP_SELECT) {
                            $this->setData('sku', '');
                            $this->unsetData('price');
                            $this->unsetData('price_type');
                            if ($isEdit) {
                                $this->deletePrices($this->getId());
                            }
                        }
                    }
                }

                // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                $this->save();
            }
        }

        //eof foreach()
        return $this;
    }

    /**
     * Refuse option rows whose option_id is a custom option of another product
     *
     * saveOptions() updates the option an option_id names, moving it to this product, or with is_delete deletes
     * it, so the id of another product's option would change or remove that product's option. All rows are
     * checked before any is saved or deleted. An option_id that names no option is left to the save as before.
     *
     * @param  array<mixed>        $options rows as given to setOptions()
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _checkOptionIds(array $options)
    {
        $optionIds = [];
        foreach ($options as $option) {
            $optionId = is_array($option) ? ($option['option_id'] ?? null) : null;
            if (in_array($optionId, [null, false, '', 0, '0'], true)) {
                continue;
            }

            if (!is_scalar($optionId)) {
                Mage::throwException(Mage::helper('catalog')->__('Invalid custom option(s).'));
            }

            $optionIds[] = $optionId;
        }

        if ($optionIds === []) {
            return $this;
        }

        $productId = (int) $this->getProduct()->getId();
        foreach ($this->getResource()->getProductIdsByOptionIds($optionIds) as $optionId => $ownerId) {
            if ($ownerId !== $productId) {
                Mage::throwException(
                    Mage::helper('catalog')->__('The custom option with ID "%s" belongs to another product.', $optionId),
                );
            }
        }

        return $this;
    }

    /**
     * Refuse an option whose type is not one of the configured option types
     *
     * The product save request, the API and extension code all save options through here. An unknown type has no
     * group, so nothing else in the save refuses it, and the product editor would print it back.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        if (!$this->isConfiguredType($this->getDataByKey('type'))) {
            Mage::throwException(Mage::helper('catalog')->__('The custom option type is not valid.'));
        }

        return parent::_beforeSave();
    }

    /**
     * After save
     *
     * Saves the value rows. Text, file and date options have none, so a values list sent with one is ignored.
     *
     * @return $this
     * @throws Exception
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _afterSave()
    {
        $this->getValueInstance()->unsetValues();
        $hasNoValues = in_array(
            $this->getGroupByType($this->getType()),
            [self::OPTION_GROUP_TEXT, self::OPTION_GROUP_FILE, self::OPTION_GROUP_DATE],
            true,
        );
        if (is_array($this->getDataByKey('values')) && !$hasNoValues) {
            foreach ($this->getDataByKey('values') as $value) {
                $this->getValueInstance()->addValue($value);
            }

            $this->getValueInstance()->setOption($this)
                ->saveValues();
        } elseif ($this->getGroupByType($this->getType()) == self::OPTION_GROUP_SELECT) {
            Mage::throwException(Mage::helper('catalog')->__('Select type options required values rows.'));
        }

        return parent::_afterSave();
    }

    /**
     * Return price. If $flag is true and price is percent
     *  return converted percent to price
     *
     * @param  bool  $flag
     * @return float
     */
    public function getPrice($flag = false)
    {
        if ($flag && $this->getPriceType() == 'percent') {
            $basePrice = $this->getProduct()->getFinalPrice();
            return $basePrice * ($this->_getData('price') / 100);
        }

        return $this->_getData('price');
    }

    /**
     * Delete prices of option
     *
     * @param  int|string          $optionId
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function deletePrices($optionId)
    {
        $this->getResource()->deletePrices($optionId);
        return $this;
    }

    /**
     * Delete titles of option
     *
     * @param  int|string          $optionId
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function deleteTitles($optionId)
    {
        $this->getResource()->deleteTitles($optionId);
        return $this;
    }

    /**
     * get Product Option Collection
     *
     * @return Mage_Catalog_Model_Resource_Product_Option_Collection
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getProductOptionCollection(Mage_Catalog_Model_Product $product)
    {
        $collection = $this->getCollection()
            ->addFieldToFilter('product_id', $product->getId())
            ->addTitleToResult($product->getStoreId())
            ->addPriceToResult($product->getStoreId())
            ->setOrder('sort_order', 'asc')
            ->setOrder('title', 'asc');

        if ($this->getAddRequiredFilter()) {
            $collection->addRequiredFilter($this->getAddRequiredFilterValue());
        }

        $collection->addValuesToResult($product->getStoreId());
        return $collection;
    }

    /**
     * Get collection of values for current option
     *
     * @return Mage_Catalog_Model_Resource_Product_Option_Value_Collection
     */
    public function getValuesCollection()
    {
        return $this->getValueInstance()
            ->getValuesCollection($this);
    }

    /**
     * Get collection of values by given option ids
     *
     * @param  array                                                       $optionIds
     * @param  int                                                         $storeId
     * @return Mage_Catalog_Model_Resource_Product_Option_Value_Collection
     * @throws Mage_Core_Exception
     */
    public function getOptionValuesByOptionId($optionIds, $storeId)
    {
        return Mage::getModel('catalog/product_option_value')
            ->getValuesByOption($optionIds, $this->getId(), $storeId);
    }

    /**
     * Prepare array of options for duplicate
     *
     * @return array
     */
    public function prepareOptionForDuplicate()
    {
        $this->setProductId(null);
        $this->setOptionId(null);
        $newOption = $this->__toArray();
        $values = $this->getValues();
        if ($values) {
            $newValuesArray = [];
            foreach ($values as $value) {
                $newValuesArray[] = $value->prepareValueForDuplicate();
            }

            $newOption['values'] = $newValuesArray;
        }

        return $newOption;
    }

    /**
     * Duplicate options for product
     *
     * @param  int                 $oldProductId
     * @param  int                 $newProductId
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function duplicate($oldProductId, $newProductId)
    {
        $this->getResource()->duplicate($this, $oldProductId, $newProductId);

        return $this;
    }

    /**
     * Retrieve option searchable data
     *
     * @param  int                 $productId
     * @param  int                 $storeId
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getSearchableData($productId, $storeId)
    {
        return $this->_getResource()->getSearchableData($productId, $storeId);
    }

    /**
     * Clearing object's data
     *
     * @return $this
     */
    #[Override]
    protected function _clearData()
    {
        $this->_data = [];
        $this->_values = [];
        return $this;
    }

    /**
     * Clearing cyclic references
     *
     * @return $this
     */
    #[Override]
    protected function _clearReferences()
    {
        foreach ($this->_values as $value) {
            $value->unsetOption();
        }

        return $this;
    }

    /**
     * Check whether custom option could have multiple values
     *
     * @return bool
     */
    public function isMultipleType()
    {
        return match ($this->getType()) {
            self::OPTION_TYPE_MULTIPLE, self::OPTION_TYPE_CHECKBOX => true,
            default => false,
        };
    }
    /**
     * @return null|bool
     */
    public function getAddRequiredFilter()
    {
        return $this->getDataByKey('add_required_filter');
    }
    /**
     * @return null|bool
     */
    public function getAddRequiredFilterValue()
    {
        return $this->getDataByKey('add_required_filter_value');
    }
    /**
     * @return null|string
     */
    public function getFileExtension()
    {
        return $this->getDataByKey('file_extension');
    }
    /**
     * @return null|int
     */
    public function getImageSizeX()
    {
        return $this->getDataByKey('image_size_x');
    }
    /**
     * @return null|int
     */
    public function getImageSizeY()
    {
        return $this->getDataByKey('image_size_y');
    }
    /**
     * @return null|int
     */
    public function getIsRequire()
    {
        return $this->getDataByKey('is_require');
    }
    /**
     * @return null|int
     */
    public function getMaxCharacters()
    {
        return $this->getDataByKey('max_characters');
    }
    /**
     * @return null|(null | int)
     */
    public function getOptionId()
    {
        return $this->getDataByKey('option_id');
    }
    /**
     * @return null|string
     */
    public function getPriceType()
    {
        return $this->getDataByKey('price_type');
    }
    /**
     * @return null|(null | string)
     */
    public function getProductId()
    {
        return $this->getDataByKey('product_id');
    }
    /**
     * @return null|string
     */
    public function getSku()
    {
        return $this->getDataByKey('sku');
    }
    /**
     * @return null|int
     */
    public function getSortOrder()
    {
        return $this->getDataByKey('sort_order');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|float
     */
    public function getStorePrice()
    {
        return $this->getDataByKey('store_price');
    }
    /**
     * @return null|string
     */
    public function getStoreTitle()
    {
        return $this->getDataByKey('store_title');
    }
    /**
     * @return null|string
     */
    public function getTitle()
    {
        return $this->getDataByKey('title');
    }
    /**
     * @return null|string
     */
    public function getType()
    {
        return $this->getDataByKey('type');
    }
}
