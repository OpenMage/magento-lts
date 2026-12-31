<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */
/**
 * Catalog product option select type model
 *
 * @package    Mage_Catalog
 *
 * @method Mage_Catalog_Model_Resource_Product_Option_Value            _getResource()
 * @method Mage_Catalog_Model_Resource_Product_Option_Value_Collection getCollection()
 * @method Mage_Catalog_Model_Resource_Product_Option_Value            getResource()
 * @method $this                                                       setOptionId(null|int $value)
 * @method $this                                                       setOptionTypeId(null|int $value)
 * @method $this                                                       setSku(string $value)
 * @method $this                                                       setSortOrder(int $value)
 */
class Mage_Catalog_Model_Product_Option_Value extends Mage_Core_Model_Abstract
{
    protected $_values = [];

    protected $_product;

    protected $_option;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('catalog/product_option_value');
    }

    /**
     * @param  array $value
     * @return $this
     */
    public function addValue($value)
    {
        $this->_values[] = $value;
        return $this;
    }

    /**
     * @return array
     */
    public function getValues()
    {
        return $this->_values;
    }

    /**
     * @param  array $values
     * @return $this
     */
    public function setValues($values)
    {
        $this->_values = $values;
        return $this;
    }

    /**
     * @return $this
     */
    public function unsetValues()
    {
        $this->_values = [];
        return $this;
    }

    /**
     * @return $this
     */
    public function setOption(Mage_Catalog_Model_Product_Option $option)
    {
        $this->_option = $option;
        return $this;
    }

    /**
     * @return $this
     */
    public function unsetOption()
    {
        $this->_option = null;
        return $this;
    }

    /**
     * @return Mage_Catalog_Model_Product_Option
     */
    public function getOption()
    {
        return $this->_option;
    }

    /**
     * @param  Mage_Catalog_Model_Product $product
     * @return $this
     */
    public function setProduct($product)
    {
        $this->_product = $product;
        return $this;
    }

    /**
     * @return Mage_Catalog_Model_Product
     */
    public function getProduct()
    {
        $this->_product ??= $this->getOption()->getProduct();

        return $this->_product;
    }

    /**
     * @return $this
     * @throws Exception
     */
    public function saveValues()
    {
        $this->_checkValueIds($this->getValues());
        foreach ($this->getValues() as $value) {
            $this->setData($value)
                ->setData('option_id', $this->getOption()->getId())
                ->setData('store_id', $this->getOption()->getStoreId());

            if ($this->getDataByKey('option_type_id') == '-1') {//change to 0
                $this->unsetData('option_type_id');
            } else {
                $this->setId($this->getDataByKey('option_type_id'));
            }

            if ($this->getDataByKey('is_delete') == '1') {
                if ($this->getId()) {
                    $this->deleteValues($this->getId());
                    // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                    $this->delete();
                }
            } else {
                // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                $this->save();
            }
        }

        //eof foreach()
        return $this;
    }

    /**
     * Refuse value rows whose option_type_id is a value of another option
     *
     * saveValues() updates the value an option_type_id names, moving it to this option, or with is_delete
     * deletes it, so the id of another option's value would change or remove another product's option value.
     * All rows are checked before any is saved or deleted. An option_type_id that names no value is left to
     * the save as before.
     *
     * @param  mixed               $values rows as given to setValues()
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _checkValueIds($values)
    {
        if (!is_iterable($values)) {
            return $this;
        }

        $valueIds = [];
        foreach ($values as $value) {
            $valueId = is_array($value) ? ($value['option_type_id'] ?? null) : null;
            if (in_array($valueId, [null, false, '', 0, '0', -1, '-1'], true)) {
                continue;
            }

            if (!is_scalar($valueId)) {
                Mage::throwException(Mage::helper('catalog')->__('Invalid custom option(s).'));
            }

            $valueIds[] = $valueId;
        }

        if ($valueIds === []) {
            return $this;
        }

        $optionId = (int) $this->getOption()->getId();
        foreach ($this->getResource()->getOptionIdsByValueIds($valueIds) as $valueId => $ownerId) {
            if ($ownerId !== $optionId) {
                Mage::throwException(
                    Mage::helper('catalog')->__('The custom option value with ID "%s" belongs to another option.', $valueId),
                );
            }
        }

        return $this;
    }

    /**
     * Return price. If $flag is true and price is percent
     *  return converted percent to price
     *
     * @param  bool      $flag
     * @return float|int
     */
    public function getPrice($flag = false)
    {
        if ($flag && $this->getPriceType() == 'percent') {
            $basePrice = $this->getOption()->getProduct()->getFinalPrice();
            return $basePrice * ($this->_getData('price') / 100);
        }

        return $this->_getData('price');
    }

    /**
     * @return Mage_Catalog_Model_Resource_Product_Option_Value_Collection
     */
    public function getValuesCollection(Mage_Catalog_Model_Product_Option $option)
    {
        return Mage::getResourceModel('catalog/product_option_value_collection')
            ->addFieldToFilter('option_id', $option->getId())
            ->getValues($option->getStoreId());
    }

    /**
     * @param  array                                                       $optionIds
     * @param  int                                                         $optionId
     * @param  int                                                         $storeId
     * @return Mage_Catalog_Model_Resource_Product_Option_Value_Collection
     */
    public function getValuesByOption($optionIds, $optionId, $storeId)
    {
        return Mage::getResourceModel('catalog/product_option_value_collection')
            ->addFieldToFilter('option_id', $optionId)
            ->getValuesByOption($optionIds, $storeId);
    }

    /**
     * @param  int|string $optionId
     * @return $this
     */
    public function deleteValue($optionId)
    {
        $this->getResource()->deleteValue($optionId);
        return $this;
    }

    /**
     * @param  int   $optionTypeId
     * @return $this
     */
    public function deleteValues($optionTypeId)
    {
        $this->getResource()->deleteValues($optionTypeId);
        return $this;
    }

    /**
     * Prepare array of option values for duplicate
     *
     * @return array
     */
    public function prepareValueForDuplicate()
    {
        $this->setOptionId(null);
        $this->setOptionTypeId(null);

        return $this->__toArray();
    }

    /**
     * Duplicate product options value
     *
     * @param  int   $oldOptionId
     * @param  int   $newOptionId
     * @return $this
     */
    public function duplicate($oldOptionId, $newOptionId)
    {
        $this->getResource()->duplicate($this, $oldOptionId, $newOptionId);
        return $this;
    }
    /**
     * @return null|(null | int)
     */
    public function getOptionId()
    {
        return $this->getDataByKey('option_id');
    }
    /**
     * @return null|(null | int)
     */
    public function getOptionTypeId()
    {
        return $this->getDataByKey('option_type_id');
    }
    /**
     * @return null|string
     */
    public function getPriceType()
    {
        return $this->getDataByKey('price_type');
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
}
