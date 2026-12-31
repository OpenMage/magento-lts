<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Downloadable
 */
/**
 * Downloadable links purchased model
 *
 * @package    Mage_Downloadable
 *
 * @method Mage_Downloadable_Model_Resource_Link_Purchased            _getResource()
 * @method Mage_Downloadable_Model_Resource_Link_Purchased_Collection getCollection()
 * @method Mage_Downloadable_Model_Resource_Link_Purchased            getResource()
 * @method Mage_Downloadable_Model_Resource_Link_Purchased_Collection getResourceCollection()
 * @method $this                                                      setCustomerId(int $value)
 * @method $this                                                      setLinkSectionTitle(string $value)
 * @method $this                                                      setOrderId(int $value)
 * @method $this                                                      setOrderIncrementId(string $value)
 * @method $this                                                      setOrderItemId(int $value)
 * @method $this                                                      setProductName(string $value)
 * @method $this                                                      setProductSku(string $value)
 * @method $this                                                      setPurchasedItems(Mage_Downloadable_Model_Resource_Link_Purchased_Item_Collection $value)
 */
class Mage_Downloadable_Model_Link_Purchased extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('downloadable/link_purchased');
        parent::_construct();
    }

    /**
     * Check order id
     *
     * @inheritDoc
     */
    #[Override]
    protected function _beforeSave()
    {
        if ($this->getOrderId() == null) {
            throw new Exception(
                Mage::helper('downloadable')->__('Order id cannot be null'),
            );
        }

        return parent::_beforeSave();
    }
    /**
     * @return null|int
     */
    public function getCustomerId()
    {
        return $this->getDataByKey('customer_id');
    }
    /**
     * @return null|string
     */
    public function getLinkSectionTitle()
    {
        return $this->getDataByKey('link_section_title');
    }
    /**
     * @return null|int
     */
    public function getOrderId()
    {
        return $this->getDataByKey('order_id');
    }
    /**
     * @return null|string
     */
    public function getOrderIncrementId()
    {
        return $this->getDataByKey('order_increment_id');
    }
    /**
     * @return null|int
     */
    public function getOrderItemId()
    {
        return $this->getDataByKey('order_item_id');
    }
    /**
     * @return null|string
     */
    public function getProductName()
    {
        return $this->getDataByKey('product_name');
    }
    /**
     * @return null|string
     */
    public function getProductSku()
    {
        return $this->getDataByKey('product_sku');
    }
}
