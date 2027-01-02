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
class Mage_ConfigurableSwatches_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const CONFIG_PATH_BASE = 'configswatches';

    public const CONFIG_PATH_ENABLED = 'configswatches/general/enabled';

    public const CONFIG_PATH_SWATCH_ATTRIBUTES = 'configswatches/general/swatch_attributes';

    public const CONFIG_PATH_LIST_SWATCH_ATTRIBUTE = 'configswatches/general/product_list_attribute';

    protected $_moduleName = 'Mage_ConfigurableSwatches';

    /**
     * Is the extension enabled
     *
     * @var null|bool
     */
    protected $_enabled = null;

    /**
     * Swatch attribute IDs from config
     *
     * @var null|string[]
     */
    protected $_configAttributeIds = null;

    /**
     * Is the extension enabled?
     *
     * @return bool
     */
    public function isEnabled()
    {
        $this->_enabled ??= Mage::getStoreConfigFlag(self::CONFIG_PATH_ENABLED)
        && Mage::helper('configurableswatches/productlist')->getSwatchAttributeId();

        return $this->_enabled;
    }

    /**
     * Return the formatted hyphenated string
     *
     * @param  string      $str
     * @return null|string
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function getHyphenatedString($str)
    {
        $result = false;
        if (function_exists('iconv')) {
            $result = @iconv('UTF-8', 'ASCII//TRANSLIT', $str); // will issue a notice on failure, we handle failure
        }

        if (!$result) {
            $result = dechex(crc32(self::normalizeKey($str)));
        }

        return preg_replace('/([^a-z0-9]+)/', '-', self::normalizeKey($result));
    }

    /**
     * Trims and lower-cases strings used as array indexes in json and for string matching in a
     * multi-byte compatible way if the mbstring module is available.
     *
     * @param  string $key
     * @return string
     */
    public static function normalizeKey($key)
    {
        if ($key === null || $key === '') {
            return '';
        }

        if (function_exists('mb_strtolower')) {
            return trim(mb_strtolower($key, 'UTF-8'));
        }

        return trim(strtolower($key));
    }

    /**
     * Wraps a key in a Normalized object that normalizes to lowercase but preserves original value
     */
    public static function normalizeKeyToObject(?string $key): Mage_ConfigurableSwatches_Model_String_Normalized
    {
        return new Mage_ConfigurableSwatches_Model_String_Normalized($key);
    }

    /**
     * Get list of attributes that should use swatches
     *
     * @return string[]
     */
    public function getSwatchAttributeIds()
    {
        if (is_null($this->_configAttributeIds)) {
            $this->_configAttributeIds = [];
            if (Mage::getStoreConfig(self::CONFIG_PATH_SWATCH_ATTRIBUTES)) {
                $this->_configAttributeIds = explode(',', Mage::getStoreConfig(self::CONFIG_PATH_SWATCH_ATTRIBUTES));
            }
        }

        return $this->_configAttributeIds;
    }

    /**
     * The editor must keep the legacy controls available when switching back to the store setting.
     */
    public function isConfiguredSwatchAttribute(null|int|string $attributeId): bool
    {
        return $attributeId !== null && in_array((string) $attributeId, $this->getSwatchAttributeIds(), true);
    }

    /**
     * Determine if an attribute should be a swatch
     *
     * @param  int|Mage_Eav_Model_Entity_Attribute_Abstract|string $attr
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function attrIsSwatchType($attr)
    {
        if ($attr instanceof Varien_Object) {
            return $this->isConfiguredSwatchAttribute($attr->getId()) && $attr->getData('swatch_mode') === null;
        }
        if (!$this->isConfiguredSwatchAttribute($attr)) {
            return false;
        }
        $attribute = Mage::getSingleton('eav/config')->getAttribute(Mage_Catalog_Model_Product::ENTITY, $attr);
        return $attribute instanceof Varien_Object && $attribute->getData('swatch_mode') === null;
    }

    /**
     * Get swatches product javascript
     *
     * @return null|string
     */
    public function getSwatchesProductJs()
    {
        /** @var Mage_Catalog_Model_Product $product */
        $product = Mage::registry('current_product');
        if ($this->isEnabled() && $product) {
            /** @var Mage_Catalog_Model_Product_Type_Configurable $productType */
            $productType = $product->getTypeInstance(true);
            $configurableAttributes = $productType->getConfigurableAttributesAsArray($product);
            foreach ($configurableAttributes as $configurableAttribute) {
                if ($this->attrIsSwatchType($configurableAttribute['attribute_id'])) {
                    return 'js/configurableswatches/swatches-product.js';
                }
            }
        }

        return null;
    }
}
