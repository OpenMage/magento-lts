<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Product type price model
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Product_Type_Configurable_Price extends Mage_Catalog_Model_Product_Type_Price
{
    /**
     * Get product final price
     *
     * @param  null|float                 $qty
     * @param  Mage_Catalog_Model_Product $product
     * @return float
     */
    #[Override]
    public function getFinalPrice($qty, $product)
    {
        if (is_null($qty) && !is_null($product->getCalculatedFinalPrice())) {
            return $product->getCalculatedFinalPrice();
        }

        $basePrice = $this->getBasePrice($product, $qty);
        $finalPrice = $basePrice;
        $product->setFinalPrice($finalPrice);
        Mage::dispatchEvent('catalog_product_get_final_price', ['product' => $product, 'qty' => $qty]);
        $finalPrice = $product->getDataByKey('final_price');

        $finalPrice += $this->getTotalConfigurableItemsPrice($product, $finalPrice);
        $finalPrice += $this->_applyOptionsPrice($product, $qty, $basePrice) - $basePrice;
        $finalPrice = max(0, $finalPrice);

        $product->setFinalPrice($finalPrice);
        return $finalPrice;
    }

    /**
     * Get Total price for configurable items
     *
     * @param  Mage_Catalog_Model_Product $product
     * @param  float                      $finalPrice
     * @return float
     */
    public function getTotalConfigurableItemsPrice($product, $finalPrice)
    {
        $price = 0.0;

        /** @var Mage_Catalog_Model_Product_Type_Configurable $productType */
        $productType = $product->getTypeInstance(true);
        $productType->setStoreFilter($product->getStore(), $product);

        $attributes = $productType->getConfigurableAttributes($product);

        $selectedAttributes = $productType->getSelectedAttributeValues($product);

        foreach ($attributes as $attribute) {
            $attributeId = $attribute->getProductAttribute()->getId();
            $value = $this->_getValueByIndex(
                $attribute->getPrices() ? $attribute->getPrices() : [],
                $selectedAttributes[$attributeId] ?? null,
            );
            $product->setParentId(true);
            if ($value && $value['pricing_value'] != 0) {
                $product->setConfigurablePrice($this->_calcSelectionPrice($value, $finalPrice));
                Mage::dispatchEvent(
                    'catalog_product_type_configurable_price',
                    ['product' => $product],
                );
                $price += $product->getConfigurablePrice();
            }
        }

        return $price;
    }

    /**
     * Calculate configurable product selection price
     *
     * @param  array $priceInfo
     * @param  float $productPrice
     * @return float
     */
    protected function _calcSelectionPrice($priceInfo, $productPrice)
    {
        if ($priceInfo['is_percent']) {
            $ratio = $priceInfo['pricing_value'] / 100;
            return $productPrice * $ratio;
        }

        return $priceInfo['pricing_value'];
    }

    /**
     * Find the price of the selected option id
     *
     * Only a plain option id matches. A loose comparison never matches '4x', which MySQL reads as 4.
     *
     * @param  array           $values
     * @param  null|int|string $index
     * @return array|false
     */
    protected function _getValueByIndex($values, $index)
    {
        if (is_string($index) && $index !== '' && ctype_digit($index)) {
            $index = (int) $index;
        }

        if (!is_int($index)) {
            return false;
        }

        foreach ($values as $value) {
            if ((int) $value['value_index'] === $index) {
                return $value;
            }
        }

        return false;
    }
}
