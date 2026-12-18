<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ProductAlert
 */

/**
 * Product Alert Abstract Email Block
 *
 * @package    Mage_ProductAlert
 */
abstract class Mage_ProductAlert_Block_Email_Abstract extends Mage_Core_Block_Template
{
    /**
     * Product collection array
     *
     * @var array<Mage_Catalog_Model_Product>
     */
    protected $_products = [];

    /**
     * Current Store scope object
     *
     * @var null|Mage_Core_Model_Store
     */
    protected $_store;

    /**
     * Set Store scope
     *
     * @param  int|Mage_Core_Model_Store|Mage_Core_Model_Website|string $store
     * @return $this
     */
    public function setStore($store)
    {
        if ($store instanceof Mage_Core_Model_Website) {
            $store = $store->getDefaultStore();
        }

        if (!$store instanceof Mage_Core_Model_Store) {
            $store = Mage::app()->getStore($store);
        }

        $this->_store = $store;

        return $this;
    }

    /**
     * Retrieve current store object
     *
     * @return Mage_Core_Model_Store
     */
    public function getStore()
    {
        $this->_store ??= Mage::app()->getStore();

        return $this->_store;
    }

    /**
     * Convert price from default currency to current currency
     *
     * @param  float                              $price
     * @param  bool                               $format           Format price to currency format
     * @param  bool                               $includeContainer Enclose into <span class="price"><span>
     * @return ($format is true ? string : float)
     */
    public function formatPrice($price, $format = true, $includeContainer = true)
    {
        return $this->getStore()->convertPrice($price, $format, $includeContainer);
    }

    /**
     * Reset product collection
     */
    public function reset()
    {
        $this->_products = [];
    }

    /**
     * Add product to collection
     */
    public function addProduct(Mage_Catalog_Model_Product $product)
    {
        $this->_products[$product->getId()] = $product;
    }

    /**
     * Retrieve product collection array
     *
     * @return array<Mage_Catalog_Model_Product>
     */
    public function getProducts()
    {
        return $this->_products;
    }

    public function isProductsEmpty(): bool
    {
        return $this->_products === [];
    }

    /**
     * Get store url params
     *
     * @return array<string, bool|Mage_Core_Model_Store>
     */
    protected function _getUrlParams()
    {
        return [
            '_store'        => $this->getStore(),
            '_store_to_url' => true,
        ];
    }

    /**
     * Retrieve unsubscribe url for product
     *
     * @param  int    $productId
     * @return string
     */
    abstract public function getProductUnsubscribeUrl($productId);

    /**
     * Retrieve unsubscribe url for all products
     *
     * @return string
     */
    abstract public function getUnsubscribeUrl();

    /**
     * Get filtered product short description to be inserted into mail
     *
     * @return string
     */
    public function _getFilteredProductShortDescription(Mage_Catalog_Model_Product $product)
    {
        /** @var null|string $shortDescription */
        $shortDescription = $product->getShortDescription();
        if (is_null($shortDescription) || $shortDescription === '') {
            return '';
        }

        /** @var Mage_Core_Model_Input_Filter_MaliciousCode $filter */
        $filter = Mage::getSingleton('core/input_filter_maliciousCode');
        return $filter->filter($shortDescription);
    }
}
