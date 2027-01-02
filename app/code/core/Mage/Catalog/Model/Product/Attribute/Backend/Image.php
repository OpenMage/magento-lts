<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Catalog product media image attribute backend model
 *
 * Default backend of attributes with the "media_image" input (image, small_image, thumbnail and
 * custom image roles) that have no backend model of their own. The stored value is a path relative
 * to the product media directory, so a value that could leave that directory is refused.
 *
 * The value is not required to be a row of the product's media gallery: imports and other tools
 * set values that are not gallery rows, and products holding such values must still save.
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Product_Attribute_Backend_Image extends Mage_Eav_Model_Entity_Attribute_Backend_Abstract
{
    /**
     * Validate the value before a product save and in "Update attributes"
     *
     * @param  Varien_Object       $object
     * @return $this|bool
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function validate($object)
    {
        $result = parent::validate($object);
        $this->_validateValue($object);

        return $result;
    }

    /**
     * Refuse the value on every model save, also when validate() was not called
     *
     * @param  object              $object
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function beforeSave($object)
    {
        if (!$object instanceof Varien_Object) {
            return $this;
        }

        parent::beforeSave($object);
        $this->_validateValue($object);

        return $this;
    }

    /**
     * Check whether a value can be stored in a media image attribute
     *
     * Empty values and "no_selection" are allowed. Any other value must be a string without a
     * NUL byte or parent directory segment.
     *
     * @param mixed $value
     */
    public function isValidValue($value): bool
    {
        if (in_array($value, [null, '', 'no_selection'], true)) {
            return true;
        }

        return Mage::getSingleton('catalog/product_media_config')->isValidFile($value);
    }

    /**
     * Throw when a new value is not valid
     *
     * A value that has not changed since the product was loaded is not checked again, so a
     * product that already holds such a value can still be saved; the storefront ignores it.
     *
     * @param  Varien_Object       $object
     * @throws Mage_Core_Exception
     */
    protected function _validateValue($object): void
    {
        $code  = $this->getAttribute()->getAttributeCode();
        $value = $object->getData($code);
        if ($this->isValidValue($value)) {
            return;
        }

        if ($object instanceof Mage_Core_Model_Abstract && !$object->dataHasChangedFor($code)) {
            return;
        }

        Mage::throwException(
            Mage::helper('catalog')->__('The image file path of the "%s" attribute is not valid.', $code),
        );
    }
}
