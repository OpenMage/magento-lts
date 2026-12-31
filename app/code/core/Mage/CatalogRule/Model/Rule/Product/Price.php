<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_CatalogRule
 */
/**
 * Catalog Rule Product Aggregated Price per date Model
 *
 * @package    Mage_CatalogRule
 *
 * @method Mage_CatalogRule_Model_Resource_Rule_Product_Price            _getResource()
 * @method Mage_CatalogRule_Model_Resource_Rule_Product_Price_Collection getCollection()
 * @method Mage_CatalogRule_Model_Resource_Rule_Product_Price            getResource()
 * @method Mage_CatalogRule_Model_Resource_Rule_Product_Price_Collection getResourceCollection()
 * @method $this                                                         setCustomerGroupId(int $value)
 * @method $this                                                         setEarliestEndDate(string $value)
 * @method $this                                                         setLatestStartDate(string $value)
 * @method $this                                                         setProductId(int $value)
 * @method $this                                                         setRuleDate(string $value)
 * @method $this                                                         setRulePrice(float $value)
 * @method $this                                                         setWebsiteId(int $value)
 */
class Mage_CatalogRule_Model_Rule_Product_Price extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('catalogrule/rule_product_price');
    }

    /**
     * Apply price rule price to price index table
     *
     * @param  array|string $indexTable
     * @param  string       $entityId
     * @param  string       $customerGroupId
     * @param  string       $websiteId
     * @param  array        $updateFields    the array fields for compare with rule price and update
     * @param  string       $websiteDate
     * @return $this
     */
    public function applyPriceRuleToIndexTable(
        Varien_Db_Select $select,
        $indexTable,
        $entityId,
        $customerGroupId,
        $websiteId,
        $updateFields,
        $websiteDate
    ) {
        $this->_getResource()->applyPriceRuleToIndexTable(
            $select,
            $indexTable,
            $entityId,
            $customerGroupId,
            $websiteId,
            $updateFields,
            $websiteDate,
        );

        return $this;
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
    public function getEarliestEndDate()
    {
        return $this->getDataByKey('earliest_end_date');
    }
    /**
     * @return null|string
     */
    public function getLatestStartDate()
    {
        return $this->getDataByKey('latest_start_date');
    }
    /**
     * @return null|int
     */
    public function getProductId()
    {
        return $this->getDataByKey('product_id');
    }
    /**
     * @return null|string
     */
    public function getRuleDate()
    {
        return $this->getDataByKey('rule_date');
    }
    /**
     * @return null|float
     */
    public function getRulePrice()
    {
        return $this->getDataByKey('rule_price');
    }
    /**
     * @return null|int
     */
    public function getWebsiteId()
    {
        return $this->getDataByKey('website_id');
    }
}
