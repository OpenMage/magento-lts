<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */
/**
 * Class Mage_ConfigurableSwatches_Block_Catalog_Product_View_Type_Configurable_Swatches
 *
 * @package    Mage_ConfigurableSwatches
 *
 * @method $this                                                  setJsonConfig(string $value)
 * @method $this                                                  setSwatchInnerHeight(int $value)
 * @method $this                                                  setSwatchInnerWidth(int $value)
 * @method $this                                                  setSwatchOuterHeight(int $value)
 * @method $this                                                  setSwatchOuterWidth(int $value)
 */
class Mage_ConfigurableSwatches_Block_Catalog_Product_View_Type_Configurable_Swatches extends Mage_Core_Block_Template
{
    /**
     * Flag to indicate one-time init has been done
     *
     * @var bool
     */
    protected $_initDone = false;

    /**
     * Determine if the renderer should be used
     *
     * @param  Mage_Catalog_Model_Product_Type_Configurable_Attribute $attribute
     * @param  string                                                 $jsonConfig
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function shouldRender($attribute, $jsonConfig)
    {
        if (Mage::helper('configurableswatches')->isEnabled()
            && Mage::helper('configurableswatches')->attrIsSwatchType($attribute->getProductAttribute())
        ) {
            $this->_init($jsonConfig);
            return true;
        }

        return false;
    }

    /**
     * Set one-time data on the renderer
     *
     * @param  string $jsonConfig
     * @return void
     */
    protected function _init($jsonConfig)
    {
        if (!$this->_initDone) {
            $this->setJsonConfig($jsonConfig);

            $dimHelper = Mage::helper('configurableswatches/swatchdimensions');
            $this->setSwatchInnerWidth(
                $dimHelper->getInnerWidth(Mage_ConfigurableSwatches_Helper_Swatchdimensions::AREA_DETAIL),
            );
            $this->setSwatchInnerHeight(
                $dimHelper->getInnerHeight(Mage_ConfigurableSwatches_Helper_Swatchdimensions::AREA_DETAIL),
            );
            $this->setSwatchOuterWidth(
                $dimHelper->getOuterWidth(Mage_ConfigurableSwatches_Helper_Swatchdimensions::AREA_DETAIL),
            );
            $this->setSwatchOuterHeight(
                $dimHelper->getOuterHeight(Mage_ConfigurableSwatches_Helper_Swatchdimensions::AREA_DETAIL),
            );

            $this->_initDone = true;
        }
    }
    /**
     * @return Mage_Catalog_Model_Product_Type_Configurable_Attribute|null
     */
    public function getAttributeObj()
    {
        return $this->getDataByKey('attribute_obj');
    }
    /**
     * @return string|null
     */
    public function getJsonConfig()
    {
        return $this->getDataByKey('json_config');
    }
    /**
     * @return Mage_Catalog_Model_Product|null
     */
    public function getProduct()
    {
        return $this->getDataByKey('product');
    }
    /**
     * @return int|null
     */
    public function getSwatchInnerHeight()
    {
        return $this->getDataByKey('swatch_inner_height');
    }
    /**
     * @return int|null
     */
    public function getSwatchInnerWidth()
    {
        return $this->getDataByKey('swatch_inner_width');
    }
    /**
     * @return int|null
     */
    public function getSwatchOuterHeight()
    {
        return $this->getDataByKey('swatch_outer_height');
    }
    /**
     * @return int|null
     */
    public function getSwatchOuterWidth()
    {
        return $this->getDataByKey('swatch_outer_width');
    }
}
