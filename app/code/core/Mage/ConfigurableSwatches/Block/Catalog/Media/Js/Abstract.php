<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

/**
 * @package    Mage_ConfigurableSwatches
 */
abstract class Mage_ConfigurableSwatches_Block_Catalog_Media_Js_Abstract extends Mage_Core_Block_Template
{
    protected $_template = 'configurableswatches/catalog/media/js.phtml';

    /**
     * A list of blocks that contain products. Used to get the current display mode (grid/list).
     *
     * @var string[]
     */
    protected $_productListBlocks = ['product_list', 'search_result_list'];

    /**
     * Get target product IDs
     *
     * @return Mage_Catalog_Model_Product[]
     */
    abstract public function getProducts();

    /**
     * json encode image fallback array
     *
     * The keys are attribute option labels. Quotes, ampersands and angle brackets are written as \u escapes, so
     * a theme that still prints the result inside a quoted string for JSON.parse() is not broken out of by a label.
     *
     * @param  array<string, array<string>> $imageFallback
     * @return string
     * @throws JsonException
     */
    protected function _getJsImageFallbackString(array $imageFallback)
    {
        return json_encode(
            $imageFallback,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Return image fallback JSON as a JavaScript string literal to pass to JSON.parse() in a script block
     *
     * The keys of the image fallback are attribute option labels. JSON.parse() keeps every label as an own key of
     * the object, also "__proto__", which an object literal would turn into the object's prototype instead.
     * Quotes, ampersands and angle brackets are written as \u escapes, so the literal cannot end the script.
     *
     * @throws JsonException
     */
    public function getImageFallbackStringLiteral(string $imageFallback): string
    {
        return json_encode(
            $imageFallback,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Image size(s) to attach to children products as array
     *
     * @return string[]
     */
    abstract protected function _getImageSizes();

    /**
     * Get image fallbacks by product as
     * array(product ID => array( product => product, image_fallback => image fallback ) )
     *
     * @param  null|bool                                                                             $keepFrame
     * @return array<int|string, array{product: Mage_Catalog_Model_Product, image_fallback: string}>
     * @throws Mage_Core_Exception
     */
    public function getProductImageFallbacks($keepFrame = null)
    {
        /** @var Mage_ConfigurableSwatches_Helper_Mediafallback $helper */
        $helper = Mage::helper('configurableswatches/mediafallback');

        $fallbacks = [];

        $products = $this->getProducts();

        if ($keepFrame === null) {
            $keepFrame = $this->isKeepFrame();
        }

        foreach ($products as $product) {
            $imageFallback = $helper->getConfigurableImagesFallbackArray($product, $this->_getImageSizes(), $keepFrame);

            $fallbacks[$product->getId()] = [
                'product' => $product,
                'image_fallback' => $this->_getJsImageFallbackString($imageFallback),
            ];
        }

        return $fallbacks;
    }

    /**
     * Is need keep frame
     *
     * @return bool
     */
    public function isKeepFrame()
    {
        $keepFrame = false;
        foreach ($this->_productListBlocks as $blockName) {
            $listBlock = $this->getLayout()->getBlock($blockName);

            if ($listBlock && $listBlock->getMode() == 'grid') {
                $keepFrame = true;
                break;
            }
        }

        return $keepFrame;
    }

    /**
     * Get image type to pass to configurable media image JS
     *
     * @return string
     */
    public function getImageType()
    {
        return parent::getImageType();
    }

    /**
     * Prevent actual block render if we are disabled, and i.e. via the module
     * config as opposed to the advanced module settings page
     *
     * @return string
     */
    #[Override]
    protected function _toHtml()
    {
        if (!Mage::helper('configurableswatches')->isEnabled()) { // functionality disabled
            return ''; // do not render block
        }

        return parent::_toHtml();
    }
}
