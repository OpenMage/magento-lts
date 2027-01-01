<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Wishlist
 */
/**
 * Wishlist block for rendering price of item with product
 *
 * @package    Mage_Wishlist
 */
class Mage_Wishlist_Block_Render_Item_Price extends Mage_Core_Block_Template
{
    /**
     * Returns html for rendering non-configured product
     */
    public function getCleanProductPriceHtml()
    {
        $renderer = $this->getCleanRenderer();
        if (!$renderer) {
            return '';
        }

        $product = $this->getProduct();
        if ($product->canConfigure()) {
            $product = clone $product;
            $product->setCustomOptions([]);
        }

        return $renderer->setProduct($product)
            ->setDisplayMinimalPrice($this->getDisplayMinimalPrice())
            ->setIdSuffix($this->getIdSuffix())
            ->toHtml();
    }
    /**
     * @return null|string
     */
    public function getDisplayMinimalPrice()
    {
        return $this->getDataByKey('display_minimal_price');
    }
    /**
     * @return null|string
     */
    public function getIdSuffix()
    {
        return $this->getDataByKey('id_suffix');
    }
    /**
     * @return null|Mage_Catalog_Model_Product
     */
    public function getProduct()
    {
        return $this->getDataByKey('product');
    }
}
