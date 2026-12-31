<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */
/**
 * Catalog Configurable Product Attribute Model
 *
 * @package    Mage_Catalog
 *
 * @method Mage_Catalog_Model_Resource_Product_Type_Configurable_Attribute            _getResource()
 * @method Mage_Catalog_Model_Resource_Product_Type_Configurable_Attribute_Collection getCollection()
 * @method Mage_Catalog_Model_Resource_Product_Type_Configurable_Attribute            getResource()
 * @method Mage_Catalog_Model_Resource_Product_Type_Configurable_Attribute_Collection getResourceCollection()
 * @method $this                                                                      setAttributeId(int $value)
 * @method $this                                                                      setLabel(string $value)
 * @method $this                                                                      setPosition(int $value)
 * @method $this                                                                      setPrices(array $value)
 * @method $this                                                                      setProductAttribute(Mage_Catalog_Model_Resource_Eav_Attribute $value)
 * @method $this                                                                      setProductId(int $value)
 * @method $this                                                                      setStoreId(int $value)
 * @method $this                                                                      setUseDefault(int $value)
 */
class Mage_Catalog_Model_Product_Type_Configurable_Attribute extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('catalog/product_type_configurable_attribute');
    }

    /**
     * Add price data to attribute
     *
     * @param  array $priceData
     * @return $this
     */
    public function addPrice($priceData)
    {
        $data = $this->getPrices();
        $data ??= [];

        $data[] = $priceData;
        $this->setPrices($data);
        return $this;
    }

    /**
     * Retrieve attribute label
     *
     * @return string
     */
    public function getLabel()
    {
        if ($this->getDataByKey('use_default') && $this->getProductAttribute()) {
            return $this->getProductAttribute()->getStoreLabel();
        }

        if (is_null($this->getDataByKey('label')) && $this->getProductAttribute()) {
            $this->setData('label', $this->getProductAttribute()->getStoreLabel());
        }

        return $this->getDataByKey('label');
    }

    /**
     * After save process
     *
     * @return $this
     */
    #[Override]
    protected function _afterSave()
    {
        parent::_afterSave();
        $this->_getResource()->saveLabel($this);
        $this->_getResource()->savePrices($this);
        return $this;
    }
    /**
     * @return null|string
     */
    public function getAttributeCode()
    {
        return $this->getDataByKey('attribute_code');
    }
    /**
     * @return null|int
     */
    public function getAttributeId()
    {
        return $this->getDataByKey('attribute_id');
    }
    /**
     * @return null|int
     */
    public function getPosition()
    {
        return $this->getDataByKey('position');
    }
    /**
     * @return null|array
     */
    public function getPrices()
    {
        return $this->getDataByKey('prices');
    }
    /**
     * @return null|Mage_Catalog_Model_Resource_Eav_Attribute
     */
    public function getProductAttribute()
    {
        return $this->getDataByKey('product_attribute');
    }
    /**
     * @return null|int
     */
    public function getProductId()
    {
        return $this->getDataByKey('product_id');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|int
     */
    public function getUseDefault()
    {
        return $this->getDataByKey('use_default');
    }
    /**
     * @return null|array
     */
    public function getValues()
    {
        return $this->getDataByKey('values');
    }
}
