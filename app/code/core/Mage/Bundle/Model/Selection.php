<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Bundle
 */
/**
 * Bundle Selection Model
 *
 * @package    Mage_Bundle
 *
 * @method Mage_Bundle_Model_Resource_Selection            _getResource()
 * @method Mage_Bundle_Model_Resource_Selection_Collection getCollection()
 * @method Mage_Bundle_Model_Resource_Selection            getResource()
 * @method Mage_Bundle_Model_Resource_Selection_Collection getResourceCollection()
 * @method bool                                            isSalable()
 * @method $this                                           setIsDefault(int $value)
 * @method $this                                           setOptionId(int $value)
 * @method $this                                           setParentProductId(int $value)
 * @method $this                                           setPosition(int $value)
 * @method $this                                           setProductId(int $value)
 * @method $this                                           setSelectionCanChangeQty(int $value)
 * @method $this                                           setSelectionPriceType(int $value)
 * @method $this                                           setSelectionPriceValue(float $value)
 * @method $this                                           setSelectionQty(float $value)
 * @method $this                                           setWebsiteId(int $value)
 * @method $this                                           unsSelectionPriceType()
 * @method $this                                           unsSelectionPriceValue()
 */
class Mage_Bundle_Model_Selection extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('bundle/selection');
        parent::_construct();
    }

    /**
     * @inheritDoc
     * @throws Mage_Core_Model_Store_Exception
     */
    #[Override]
    protected function _afterSave()
    {
        $storeId = Mage::registry('product')->getStoreId();
        if (!Mage::helper('catalog')->isPriceGlobal() && $storeId) {
            $this->setWebsiteId(Mage::app()->getStore($storeId)->getWebsiteId());
            $this->getResource()->saveSelectionPrice($this);

            if (!$this->getDefaultPriceScope()) {
                $this->unsSelectionPriceValue();
                $this->unsSelectionPriceType();
            }
        }

        return parent::_afterSave();
    }
    /**
     * @return null|string
     */
    public function getDefaultPriceScope()
    {
        return $this->getDataByKey('default_price_scope');
    }
    /**
     * @return null|int
     */
    public function getIsDefault()
    {
        return $this->getDataByKey('is_default');
    }
    /**
     * @return null|int
     */
    public function getOptionId()
    {
        return $this->getDataByKey('option_id');
    }
    /**
     * @return null|int
     */
    public function getParentProductId()
    {
        return $this->getDataByKey('parent_product_id');
    }
    /**
     * @return null|int
     */
    public function getPosition()
    {
        return $this->getDataByKey('position');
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
    public function getSelectionCanChangeQty()
    {
        return $this->getDataByKey('selection_can_change_qty');
    }
    /**
     * @return null|int
     */
    public function getSelectionId()
    {
        return $this->getDataByKey('selection_id');
    }
    /**
     * @return null|int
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
     * @return null|int
     */
    public function getWebsiteId()
    {
        return $this->getDataByKey('website_id');
    }
}
