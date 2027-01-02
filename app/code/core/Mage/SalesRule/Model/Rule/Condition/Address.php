<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_SalesRule
 */

/**
 * Class Mage_SalesRule_Model_Rule_Condition_Address
 *
 * @package    Mage_SalesRule
 *
 * @method $this setAttributeOption(array $attributes)
 */
class Mage_SalesRule_Model_Rule_Condition_Address extends Mage_Rule_Model_Condition_Abstract
{
    public const SUBTOTAL_INCL_TAX = 'base_subtotal_incl_tax';
    public const CART_TOTAL_EXCL_TAX = 'base_cart_total_excl_tax';
    public const CART_TOTAL_INCL_TAX = 'base_cart_total_incl_tax';

    public function isCartAmount(): bool
    {
        return in_array($this->getAttribute(), [
            self::SUBTOTAL_INCL_TAX,
            self::CART_TOTAL_EXCL_TAX,
            self::CART_TOTAL_INCL_TAX,
        ], true);
    }

    /**
     * @return $this|Mage_Rule_Model_Condition_Abstract
     */
    #[Override]
    public function loadAttributeOptions()
    {
        $attributes = [
            'base_subtotal' => Mage::helper('salesrule')->__('Subtotal'),
            self::SUBTOTAL_INCL_TAX => Mage::helper('salesrule')->__('Subtotal (Incl. Tax)'),
            self::CART_TOTAL_EXCL_TAX => Mage::helper('salesrule')->__('Cart Total (Excl. Tax)'),
            self::CART_TOTAL_INCL_TAX => Mage::helper('salesrule')->__('Cart Total (Incl. Tax)'),
            'total_qty' => Mage::helper('salesrule')->__('Total Items Quantity'),
            'weight' => Mage::helper('salesrule')->__('Total Weight'),
            'payment_method' => Mage::helper('salesrule')->__('Payment Method'),
            'shipping_method' => Mage::helper('salesrule')->__('Shipping Method'),
            'postcode' => Mage::helper('salesrule')->__('Shipping Postcode'),
            'region' => Mage::helper('salesrule')->__('Shipping Region'),
            'region_id' => Mage::helper('salesrule')->__('Shipping State/Province'),
            'country_id' => Mage::helper('salesrule')->__('Shipping Country'),
        ];

        $this->setAttributeOption($attributes);

        return $this;
    }

    /**
     * @return Varien_Data_Form_Element_Abstract
     */
    #[Override]
    public function getAttributeElement()
    {
        $element = parent::getAttributeElement();
        $element->setShowAsText(true);
        return $element;
    }

    /**
     * @return string
     */
    #[Override]
    public function getInputType()
    {
        return match ($this->getAttribute()) {
            'base_subtotal', 'weight', 'total_qty' => 'numeric',
            'shipping_method', 'payment_method', 'country_id', 'region_id' => 'select',
            default => $this->isCartAmount() ? 'numeric' : 'string',
        };
    }

    /**
     * @return string
     */
    #[Override]
    public function getValueElementType()
    {
        return match ($this->getAttribute()) {
            'shipping_method', 'payment_method', 'country_id', 'region_id' => 'select',
            default => 'text',
        };
    }

    /**
     * @return array|mixed
     */
    #[Override]
    public function getValueSelectOptions()
    {
        if (!$this->hasData('value_select_options')) {
            $options = match ($this->getAttribute()) {
                'country_id' => Mage::getModel('adminhtml/system_config_source_country')
                    ->toOptionArray(),
                'region_id' => Mage::getModel('adminhtml/system_config_source_allregion')
                    ->toOptionArray(),
                'shipping_method' => Mage::getModel('adminhtml/system_config_source_shipping_allmethods')
                    ->toOptionArray(),
                'payment_method' => Mage::getModel('adminhtml/system_config_source_payment_allmethods')
                    ->toOptionArray(),
                default => [],
            };
            $this->setData('value_select_options', $options);
        }

        return $this->getDataByKey('value_select_options');
    }

    /**
     * Validate Address Rule Condition
     *
     * @param Mage_Sales_Model_Quote_Address $object
     * @inheritDoc
     */
    #[Override]
    public function validate(Varien_Object $object)
    {
        $address = $object;
        if (!$address instanceof Mage_Sales_Model_Quote_Address) {
            if ($object->getQuote()->isVirtual()) {
                $address = $object->getQuote()->getBillingAddress();
            } else {
                $address = $object->getQuote()->getShippingAddress();
            }
        }

        /**
         * Read the method from the quote payment on every validation, without copying it to the address,
         * where it would outlive a later change of the method in the same request
         */
        if ($this->getAttribute() == 'payment_method' && ! $address->hasPaymentMethod()) {
            return $this->validateAttribute($object->getQuote()->getPayment()->getMethod());
        }

        if ($this->isCartAmount()) {
            return $this->validateCartAmount($address);
        }

        return parent::validate($address);
    }

    private function validateCartAmount(Mage_Sales_Model_Quote_Address $address): bool
    {
        // A direct validation outside totals collection can use the address's own amounts.
        $amounts = $address->getData(Mage_SalesRule_Model_Quote_CartAmounts::DATA_KEY) ?? $address->getData();
        $attribute = $this->getAttribute();
        $includeTax = $attribute !== self::CART_TOTAL_EXCL_TAX;
        $amount = $amounts[$includeTax ? 'base_subtotal_incl_tax' : 'base_subtotal'] ?? null;
        $threshold = $this->getValueParsed();
        if (is_string($threshold)) {
            $threshold = str_replace(',', '.', $threshold);
        }
        if ($amount === null || !is_numeric($threshold) || !is_finite((float) $threshold)) {
            return false;
        }

        if ($attribute !== self::SUBTOTAL_INCL_TAX) {
            $amount += $amounts[$includeTax ? 'base_shipping_incl_tax' : 'base_shipping_amount'] ?? 0;
        }

        $this->setValueParsed((float) $threshold);
        return $this->validateAttribute($address->getQuote()->getStore()->roundPrice($amount));
    }
}
