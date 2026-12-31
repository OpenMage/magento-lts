<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */
/**
 * Product attribute extension with event dispatching
 *
 * @package    Mage_Catalog
 *
 * @method Mage_Catalog_Model_Resource_Attribute _getResource()
 * @method Mage_Catalog_Model_Resource_Attribute getResource()
 * @method $this                                 setApplyTo(array|string $value)
 * @method $this                                 setFrontendInputRenderer(string $value)
 * @method $this                                 setIsComparable(int $value)
 * @method $this                                 setIsConfigurable(int $value)
 * @method $this                                 setIsFilterable(int $value)
 * @method $this                                 setIsFilterableInSearch(int $value)
 * @method int                                   setIsGlobal(int $value)
 * @method $this                                 setIsHtmlAllowedOnFront(int $value)
 * @method $this                                 setIsSearchable(int $value)
 * @method $this                                 setIsUsedForPriceRules(int $value)
 * @method $this                                 setIsUsedForPromoRules(int $value)
 * @method int                                   setIsVisible(int $value)
 * @method $this                                 setIsVisibleInAdvancedSearch(int $value)
 * @method $this                                 setIsVisibleOnFront(int $value)
 * @method $this                                 setIsWysiwygEnabled(int $value)
 * @method $this                                 setPosition(int $value)
 * @method $this                                 setSearchWeight(int $value)
 * @method $this                                 setUsedForSortBy(int $value)
 * @method $this                                 setUsedInProductListing(int $value)
 */
class Mage_Catalog_Model_Entity_Attribute extends Mage_Eav_Model_Entity_Attribute
{
    protected $_eventPrefix = 'catalog_entity_attribute';

    protected $_eventObject = 'attribute';

    public const MODULE_NAME = 'Mage_Catalog';

    /**
     * Processing object before save data
     *
     * @return $this
     */
    #[Override]
    protected function _beforeSave()
    {
        if ($this->_getResource()->isUsedBySuperProducts($this)) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('This attribute is used in configurable products'));
        }

        $this->setData('modulePrefix', self::MODULE_NAME);
        return parent::_beforeSave();
    }

    /**
     * Processing object after save data
     *
     * @return $this
     */
    #[Override]
    protected function _afterSave()
    {
        /**
         * Fix saving attribute in admin
         */
        Mage::getSingleton('eav/config')->clear();
        return parent::_afterSave();
    }
    /**
     * @return null|string
     */
    public function getFrontendInputRenderer()
    {
        return $this->getDataByKey('frontend_input_renderer');
    }
    /**
     * @return null|int
     */
    public function getIsComparable()
    {
        return $this->getDataByKey('is_comparable');
    }
    /**
     * @return null|int
     */
    public function getIsConfigurable()
    {
        return $this->getDataByKey('is_configurable');
    }
    /**
     * @return null|int
     */
    public function getIsFilterable()
    {
        return $this->getDataByKey('is_filterable');
    }
    /**
     * @return null|int
     */
    public function getIsFilterableInSearch()
    {
        return $this->getDataByKey('is_filterable_in_search');
    }
    /**
     * @return null|int
     */
    public function getIsHtmlAllowedOnFront()
    {
        return $this->getDataByKey('is_html_allowed_on_front');
    }
    /**
     * @return null|int
     */
    public function getIsSearchable()
    {
        return $this->getDataByKey('is_searchable');
    }
    /**
     * @return null|int
     */
    public function getIsUsedForPriceRules()
    {
        return $this->getDataByKey('is_used_for_price_rules');
    }
    /**
     * @return null|int
     */
    public function getIsUsedForPromoRules()
    {
        return $this->getDataByKey('is_used_for_promo_rules');
    }
    /**
     * @return null|int
     */
    public function getIsVisible()
    {
        return $this->getDataByKey('is_visible');
    }
    /**
     * @return null|int
     */
    public function getIsVisibleInAdvancedSearch()
    {
        return $this->getDataByKey('is_visible_in_advanced_search');
    }
    /**
     * @return null|int
     */
    public function getIsWysiwygEnabled()
    {
        return $this->getDataByKey('is_wysiwyg_enabled');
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
    public function getSearchWeight()
    {
        return $this->getDataByKey('search_weight');
    }
    /**
     * @return null|int
     */
    public function getUsedForSortBy()
    {
        return $this->getDataByKey('used_for_sort_by');
    }
    /**
     * @return null|int
     */
    public function getUsedInProductListing()
    {
        return $this->getDataByKey('used_in_product_listing');
    }
}
