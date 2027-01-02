<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_SalesRule
 */

/**
 * Capture the amounts from the regular tax collectors before any cart rule changes the price of delivery.
 */
class Mage_SalesRule_Model_Quote_CartAmounts extends Mage_Sales_Model_Quote_Address_Total_Abstract
{
    public const DATA_KEY = 'salesrule_cart_amounts';

    #[Override]
    public function collect(Mage_Sales_Model_Quote_Address $address): static
    {
        $amounts = $address->getData(self::DATA_KEY);
        if ($amounts === null) {
            return $this;
        }

        // WEEE can clear the inclusive subtotal and add a separate fee to the exclusive one.
        if ($this->getCode() === 'salesrule_subtotal') {
            $address->setData(self::DATA_KEY, $amounts + [
                'base_subtotal' => $address->getBaseSubtotal(),
                'base_subtotal_incl_tax' => $address->getBaseSubtotalInclTax(),
            ]);
            return $this;
        }

        $amounts['base_shipping_amount'] = $address->getBaseShippingAmount();
        $amounts['base_shipping_incl_tax'] = $address->getBaseShippingInclTax();
        $address->setData(self::DATA_KEY, $amounts);

        $validator = Mage::getSingleton('salesrule/validator');
        if ($validator->hasPendingFreeShipping()) {
            $this->collectPromotionalRates($address, $amounts['shipping_method']);
        }
        $validator->finishFreeShipping($address, $amounts['shipping_method'] !== (string) $address->getShippingMethod());

        return $this;
    }

    private function collectPromotionalRates(Mage_Sales_Model_Quote_Address $address, string $selectedMethod): void
    {
        $collectors = $address->getTotalCollector()->getCollectors();
        $regularMethod = $address->getShippingMethod();
        // A method offered only by a promotion can be missing from the regular rates.
        if (!$regularMethod && $selectedMethod !== '') {
            $address->setShippingMethod($selectedMethod);
        }
        if (!$collectors['freeshipping']->applyFreeShipping($address, $this->_getAddressItems($address))
            || $address->getQuote()->isVirtual()
        ) {
            $address->setShippingMethod($regularMethod);
            return;
        }

        $address->setCollectShippingRates(true);
        $collectors['shipping']->collect($address);
        ($collectors['tax_shipping'] ?? null)?->collect($address);

        // The promotional rates cannot serve as the starting price next time, even if the coupon is gone.
        $address->setCollectShippingRates(true);
    }
}
