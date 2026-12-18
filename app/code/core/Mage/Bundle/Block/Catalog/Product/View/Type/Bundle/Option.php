<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Bundle
 */

/**
 * Bundle option renderer
 *
 * @package    Mage_Bundle
 *
 * @method Mage_Catalog_Model_Product getFormatProduct()
 * @method Mage_Bundle_Model_Option   getOption()
 * @method $this                      setFormatProduct(Mage_Catalog_Model_Product $value)
 */
class Mage_Bundle_Block_Catalog_Product_View_Type_Bundle_Option extends Mage_Bundle_Block_Catalog_Product_Price
{
    /**
     * Store preconfigured options
     *
     * @var null|array|int|string
     */
    protected $_selectedOptions = null;

    /**
     * Show if option has a single selection
     *
     * @var null|bool
     */
    protected $_showSingle = null;

    /**
     * Check if option has a single selection
     *
     * @return bool
     */
    protected function _showSingle()
    {
        if (is_null($this->_showSingle)) {
            $option     = $this->getOption();
            $selections = $option->getSelections();

            $this->_showSingle = (count($selections) === 1 && $option->getRequired());
        }

        return $this->_showSingle;
    }

    /**
     * Retrieve default values for template
     *
     * @return array<int, bool|float|int>
     */
    protected function _getDefaultValues()
    {
        $option             = $this->getOption();
        $default            = $option->getDefaultSelection();
        $selections         = $option->getSelections();
        $selectedOptions    = $this->_getSelectedOptions();
        $inPreConfigured    = $this->getProduct()->hasPreconfiguredValues()
            && $this->getProduct()->getPreconfiguredValues()
                    ->getData('bundle_option_qty/' . $option->getId());

        if (empty($selectedOptions) && $default) {
            $_defaultQty = $default->getSelectionQty() * 1;
            $_canChangeQty = $default->getSelectionCanChangeQty();
        } elseif (!$inPreConfigured && $selectedOptions && is_numeric($selectedOptions)) {
            $selectedSelection = $option->getSelectionById($selectedOptions);
            if ($selectedSelection) {
                $_defaultQty = $selectedSelection->getSelectionQty() * 1;
                $_canChangeQty = $selectedSelection->getSelectionCanChangeQty();
            } else {
                $_defaultQty = $selections[0]->getSelectionQty() * 1;
                $_canChangeQty = $selections[0]->getSelectionCanChangeQty();
            }
        } elseif (!$this->_showSingle() || $inPreConfigured) {
            $_defaultQty = $this->_getSelectedQty();
            $_canChangeQty = (bool) $_defaultQty;
        } else {
            $_defaultQty = $selections[0]->getSelectionQty() * 1;
            $_canChangeQty = $selections[0]->getSelectionCanChangeQty();
        }

        return [$_defaultQty, $_canChangeQty];
    }

    /**
     * Collect selected options
     *
     * @return array|int|string
     */
    protected function _getSelectedOptions()
    {
        if (is_null($this->_selectedOptions)) {
            $this->_selectedOptions = [];
            $option = $this->getOption();

            if ($this->getProduct()->hasPreconfiguredValues()) {
                $configValue = $this->getProduct()->getPreconfiguredValues()
                    ->getData('bundle_option/' . $option->getId());
                if ($configValue) {
                    $this->_selectedOptions = $configValue;
                } elseif (!$option->getRequired()) {
                    $this->_selectedOptions = 'None';
                }
            }
        }

        return $this->_selectedOptions;
    }

    /**
     * Define if selection is selected
     *
     * @param  Mage_Catalog_Model_Product $selection
     * @return bool
     */
    protected function _isSelected($selection)
    {
        $selectedOptions = $this->_getSelectedOptions();
        if (is_numeric($selectedOptions)) {
            return ($selection->getSelectionId() == $this->_getSelectedOptions());
        }

        if (is_array($selectedOptions) && $selectedOptions !== []) {
            return in_array($selection->getSelectionId(), $this->_getSelectedOptions());
        }

        if ($selectedOptions === 'None') {
            return false;
        }

        return ($selection->getIsDefault() && $selection->isSaleable());
    }

    /**
     * Retrieve selected option qty
     *
     * @return int
     */
    protected function _getSelectedQty()
    {
        if ($this->getProduct()->hasPreconfiguredValues()) {
            $selectedQty = (float) $this->getProduct()->getPreconfiguredValues()
                ->getData('bundle_option_qty/' . $this->getOption()->getId());
            if ($selectedQty < 0) {
                $selectedQty = 0;
            }
        } else {
            $selectedQty = 0;
        }

        return $selectedQty;
    }

    /**
     * Get product model
     *
     * @return Mage_Catalog_Model_Product
     */
    #[Override]
    public function getProduct()
    {
        if (!$this->hasData('product')) {
            $this->setData('product', Mage::registry('current_product'));
        }

        return $this->getDataByKey('product');
    }

    /**
     * Returns the formatted string for the quantity chosen for the given selection
     *
     * @param  Mage_Catalog_Model_Product      $selection
     * @param  bool                            $includeContainer
     * @return string
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getSelectionQtyTitlePrice($selection, $includeContainer = true)
    {
        /**
         * @var Mage_Bundle_Model_Product_Price $priceModel
         */
        $priceModel = $this->getProduct()->getPriceModel();
        $price = $priceModel->getSelectionPreFinalPrice($this->getProduct(), $selection);
        $this->setFormatProduct($selection);
        $priceTitle = $selection->getSelectionQty() * 1 . ' x ' . $this->escapeHtml($selection->getName());

        return $priceTitle . (' &nbsp; ' . ($includeContainer ? '<span class="price-notice">' : '')
            . '+' . $this->formatPriceString($price, $includeContainer)
            . ($includeContainer ? '</span>' : ''));
    }

    /**
     * Get price for selection product
     *
     * @param  Mage_Catalog_Model_Product $selection
     * @return float|int
     */
    public function getSelectionPrice($selection)
    {
        $price = 0;
        $store = $this->getProduct()->getStore();
        if ($selection) {
            /**
             * @var Mage_Bundle_Model_Product_Price $priceModel
             **/
            $priceModel = $this->getProduct()->getPriceModel();
            $price = $priceModel->getSelectionPreFinalPrice($this->getProduct(), $selection);
            if (is_numeric($price)) {
                /** @var Mage_Core_Helper_Data $helper */
                $helper = $this->helper('core');
                $price = $helper::currencyByStore($price, $store, false);
            }
        }

        return is_numeric($price) ? $price : 0;
    }

    /**
     * Get title price for selection product
     *
     * @param  Mage_Catalog_Model_Product      $selection
     * @param  bool                            $includeContainer
     * @return string
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getSelectionTitlePrice($selection, $includeContainer = true)
    {
        /**
         * @var Mage_Bundle_Model_Product_Price $priceModel
         */
        $priceModel = $this->getProduct()->getPriceModel();
        $price = $priceModel->getSelectionPreFinalPrice($this->getProduct(), $selection, 1);
        $this->setFormatProduct($selection);
        $priceTitle = $this->escapeHtml($selection->getName());
        return $priceTitle . (' &nbsp; ' . ($includeContainer ? '<span class="price-notice">' : '')
            . '+' . $this->formatPriceString($price, $includeContainer)
            . ($includeContainer ? '</span>' : ''));
    }

    /**
     * Set JS validation container for element
     *
     * @param  string $elementId
     * @param  string $containerId
     * @return string
     */
    public function setValidationContainer($elementId, $containerId)
    {
        return '<script type="text/javascript">
            $(\'' . $elementId . "').advaiceContainer = '" . $containerId . '\';
            $(\'' . $elementId . '\').callbackFunction  = \'bundle.validationCallback\';
            </script>';
    }

    /**
     * Format price string
     *
     * @param  float                           $price
     * @param  bool                            $includeContainer
     * @return string
     * @throws Mage_Core_Model_Store_Exception
     */
    public function formatPriceString($price, $includeContainer = true)
    {
        $taxHelper  = Mage::helper('tax');
        /** @var Mage_Core_Helper_Data $coreHelper */
        $coreHelper = $this->helper('core');
        $currentProduct = $this->getProduct();
        if ($currentProduct->getPriceType() === Mage_Bundle_Model_Product_Price::PRICE_TYPE_DYNAMIC
                && $this->getFormatProduct()
        ) {
            $product = $this->getFormatProduct();
        } else {
            $product = $currentProduct;
        }

        $priceTax    = $taxHelper->getPrice($product, $price);
        $priceIncTax = $taxHelper->getPrice($product, $price, true);

        $formated = $coreHelper::currencyByStore($priceTax, $product->getStore(), true, $includeContainer);
        if ($taxHelper->displayBothPrices() && $priceTax != $priceIncTax) {
            $formated
                    .= ' (+'
                    . $coreHelper::currencyByStore($priceIncTax, $product->getStore(), true, $includeContainer)
                    . ' ' . $this->__('Incl. Tax') . ')';
        }

        return $formated;
    }
}
