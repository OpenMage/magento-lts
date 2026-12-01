<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Weee
 */
class Mage_Weee_Model_Attribute_Backend_Weee_Tax extends Mage_Catalog_Model_Product_Attribute_Backend_Price
{
    /**
     * @return string
     */
    public static function getBackendModelName()
    {
        return 'weee/attribute_backend_weee_tax';
    }

    /**
     * Retrieve resource model
     *
     * @return Mage_Weee_Model_Resource_Attribute_Backend_Weee_Tax
     */
    protected function _getResource()
    {
        /** @var Mage_Weee_Model_Resource_Attribute_Backend_Weee_Tax $model */
        $model = Mage::getResourceSingleton(self::getBackendModelName());
        return $model;
    }

    /**
     * Validate data
     *
     * @param  Mage_Catalog_Model_Product $object
     * @return $this
     */
    #[Override]
    public function validate($object)
    {
        $this->_validateTaxRows($object);

        $taxes = $object->getData($this->getAttribute()->getName());
        if (empty($taxes)) {
            return $this;
        }

        $dup = [];

        foreach ($taxes as $tax) {
            if (!empty($tax['delete'])) {
                continue;
            }

            $state = $tax['state'] ?? '*';
            $key1 = implode('-', [$tax['website_id'], $tax['country'], $state]);

            if (!empty($dup[$key1])) {
                Mage::throwException(
                    Mage::helper('catalog')->__('Duplicate website, country and state tax found.'),
                );
            }

            $dup[$key1] = 1;
        }

        return $this;
    }

    /**
     * Refuse tax rows with values the product editor cannot hold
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

        $this->_validateTaxRows($object);
        return parent::beforeSave($object);
    }

    /**
     * Check the rows that afterSave() stores: the website id must be an integer, and the state empty, "*" or a
     * numeric region id, which is all the product editor can post
     *
     * Rows unchanged since load are not checked, because afterSave() does not store them again.
     *
     * @throws Mage_Core_Exception
     */
    protected function _validateTaxRows(Varien_Object $object): void
    {
        $attributeCode = $this->getAttribute()->getName();
        $taxes = $object->getData($attributeCode);
        if (!is_array($taxes) || $taxes === $object->getOrigData($attributeCode)) {
            return;
        }

        foreach ($taxes as $tax) {
            if (!is_array($tax)) {
                $this->_throwInvalidTaxRow();
            }

            // Rows that afterSave() skips
            if ((bool) ($tax['delete'] ?? false)) {
                continue;
            }

            if (!(bool) ($tax['price'] ?? false)) {
                continue;
            }

            if (!(bool) ($tax['country'] ?? false)) {
                continue;
            }

            $state = $tax['state'] ?? '';
            if (!$this->_isUnsignedInt($tax['website_id'] ?? null)
                || !is_string($tax['country'])
                || ($state !== '' && $state !== '*' && !$this->_isUnsignedInt($state))
            ) {
                $this->_throwInvalidTaxRow();
            }
        }
    }

    /**
     * @param mixed $value
     */
    protected function _isUnsignedInt($value): bool
    {
        if (is_int($value)) {
            return $value >= 0;
        }

        return is_string($value) && ctype_digit($value);
    }

    /**
     * @throws Mage_Core_Exception
     */
    protected function _throwInvalidTaxRow(): never
    {
        throw Mage::exception(
            'Mage_Core',
            Mage::helper('weee')->__('A Fixed Product Tax row has an invalid website, country or state.'),
        );
    }

    /**
     * Assign WEEE taxes to product data
     *
     * @param  Mage_Catalog_Model_Product $object
     * @return $this
     */
    #[Override]
    public function afterLoad($object)
    {
        $data = $this->_getResource()->loadProductData($object, $this->getAttribute());

        foreach (array_keys($data) as $i) {
            if ($data[$i]['website_id'] == 0) {
                $rate = Mage::app()->getStore()->getBaseCurrency()->getRate(Mage::app()->getBaseCurrencyCode());
                if ($rate) {
                    $data[$i]['website_value'] = $data[$i]['value'] / $rate;
                } else {
                    unset($data[$i]);
                }
            } else {
                $data[$i]['website_value'] = $data[$i]['value'];
            }
        }

        $object->setData($this->getAttribute()->getName(), $data);
        return $this;
    }

    /**
     * @param  Mage_Catalog_Model_Product                               $object
     * @return $this|Mage_Catalog_Model_Product_Attribute_Backend_Price
     */
    #[Override]
    public function afterSave($object)
    {
        $orig = $object->getOrigData($this->getAttribute()->getName());
        $current = $object->getData($this->getAttribute()->getName());
        if ($orig == $current) {
            return $this;
        }

        $this->_getResource()->deleteProductData($object, $this->getAttribute());
        $taxes = $object->getData($this->getAttribute()->getName());

        if (!is_array($taxes)) {
            return $this;
        }

        foreach ($taxes as $tax) {
            if (empty($tax['price'])) {
                continue;
            }

            if (empty($tax['country'])) {
                continue;
            }

            if (!empty($tax['delete'])) {
                continue;
            }

            $state = isset($tax['state']) && $tax['state'] ? $tax['state'] : '*';

            $data = [];
            $data['website_id']   = $tax['website_id'];
            $data['country']      = $tax['country'];
            $data['state']        = $state;
            $data['value']        = $tax['price'];
            $data['attribute_id'] = $this->getAttribute()->getId();

            $this->_getResource()->insertProductData($object, $data);
        }

        return $this;
    }

    /**
     * @param  Varien_Object                                          $object
     * @return $this|Mage_Eav_Model_Entity_Attribute_Backend_Abstract
     */
    #[Override]
    public function afterDelete($object)
    {
        $this->_getResource()->deleteProductData($object, $this->getAttribute());
        return $this;
    }

    /**
     * @return string
     */
    #[Override]
    public function getTable()
    {
        return $this->_getResource()->getTable('weee/tax');
    }
}
