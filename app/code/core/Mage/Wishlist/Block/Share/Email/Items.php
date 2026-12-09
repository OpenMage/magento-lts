<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Wishlist
 */

/**
 * Wishlist block customer items
 *
 * The block is rendered in the sharing customer's session and mailed to other people, so none of its URLs carries
 * that session's form key. Its "Add to Cart" links lead to the shared wishlist page, where recipients add the items
 * with their own form key.
 *
 * @package    Mage_Wishlist
 */
class Mage_Wishlist_Block_Share_Email_Items extends Mage_Wishlist_Block_Abstract
{
    /**
     * Initialize template
     */
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('wishlist/email/items.phtml');
    }

    /**
     * Retrieve Product View URL
     *
     * @param  Mage_Catalog_Model_Product $product
     * @param  array                      $additional
     * @return string
     */
    #[Override]
    public function getProductUrl($product, $additional = [])
    {
        $additional['_store_to_url'] = true;
        return parent::getProductUrl($product, $additional);
    }

    /**
     * Retrieve URL for add product to shopping cart
     *
     * @param  Mage_Catalog_Model_Product $product
     * @param  array                      $additional
     * @return string
     */
    #[Override]
    public function getAddToCartUrl($product, $additional = [])
    {
        return $this->getAddToCartUrlCustom($product, $additional);
    }

    /**
     * Check whether wishlist item has description
     *
     * @param  Mage_Wishlist_Model_Item $item
     * @return bool
     */
    #[Override]
    public function hasDescription($item)
    {
        $hasDescription = parent::hasDescription($item);
        if ($hasDescription) {
            return ($item->getDescription() !== Mage::helper('wishlist')->defaultCommentString());
        }

        return $hasDescription;
    }

    /**
     * Retrieve URL for add product to shopping cart, never with the Form Key
     *
     * @param  Mage_Catalog_Model_Product $product
     * @param  array                      $additional
     * @param  bool                       $addFormKey ignored: an email never carries the form key
     * @return string
     */
    #[Override]
    public function getAddToCartUrlCustom($product, $additional = [], $addFormKey = true)
    {
        $additional['nocookie'] = 1;
        $additional['_store_to_url'] = true;
        return parent::getAddToCartUrlCustom($product, $additional, false);
    }

    /**
     * Retrieve URL of a shared wishlist item's "Add to Cart" link: the shared wishlist page
     *
     * Adding a shared wishlist's items to the cart requires the form key of the visitor's own session, which an
     * email cannot carry, so recipients add the items on the shared wishlist page.
     *
     * @param  Mage_Catalog_Model_Product|Mage_Wishlist_Model_Item|string $item
     * @return string
     */
    #[Override]
    public function getSharedItemAddToCartUrl($item)
    {
        return $this->_getHelper()->getSharedWishlistUrl($this->_getWishlist());
    }

    /**
     * Retrieve Add Item to shopping cart URL, never with the Form Key
     *
     * @param  Mage_Catalog_Model_Product|Mage_Wishlist_Model_Item|string $item
     * @param  bool                                                       $addFormKey ignored: an email never carries the form key
     * @return string
     */
    #[Override]
    public function getItemAddToCartUrlCustom($item, $addFormKey = true)
    {
        return parent::getItemAddToCartUrlCustom($item, false);
    }

    /**
     * Retrieve URL for Removing item from wishlist, never with the Form Key
     *
     * @param  Mage_Catalog_Model_Product|Mage_Wishlist_Model_Item $item
     * @param  bool                                                $addFormKey ignored: an email never carries the form key
     * @return string
     */
    #[Override]
    public function getItemRemoveUrlCustom($item, $addFormKey = true)
    {
        return parent::getItemRemoveUrlCustom($item, false);
    }

    /**
     * Retrieve URL for adding Product to wishlist, never with the Form Key
     *
     * @param  Mage_Catalog_Model_Product|Mage_Wishlist_Model_Item $product
     * @param  bool                                                $addFormKey ignored: an email never carries the form key
     * @return string
     */
    #[Override]
    public function getAddToWishlistUrlCustom($product, $addFormKey = true)
    {
        return parent::getAddToWishlistUrlCustom($product, false);
    }

    /**
     * Retrieve Add Product to Compare Products List URL, never with the Form Key
     *
     * @param  Mage_Catalog_Model_Product $product
     * @param  bool                       $addFormKey ignored: an email never carries the form key
     * @return string
     */
    #[Override]
    public function getAddToCompareUrlCustom($product, $addFormKey = true)
    {
        return parent::getAddToCompareUrlCustom($product, false);
    }
}
