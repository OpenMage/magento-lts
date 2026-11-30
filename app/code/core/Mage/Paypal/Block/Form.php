<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

declare(strict_types=1);

/**
 * PayPal payment form block
 */
class Mage_Paypal_Block_Form extends Mage_Payment_Block_Form
{
    /**
     * Initializes the block by setting the payment template.
     */
    #[Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('paypal/payment.phtml');
    }

    /**
     * Settings for rendering the PayPal SDK v6 buttons at checkout.
     *
     * @return array<string, mixed>
     */
    public function getSdkConfig(): array
    {
        $billingAddress = $this->getQuote()?->getBillingAddress();
        $config = Mage::helper('paypal')->getConfig()->getSdkConfig(
            Mage_Paypal_Model_Config::PAGE_TYPE_CHECKOUT,
            $this->getCurrencyCode(),
            $this->getAmount(),
            null,
            $billingAddress instanceof Mage_Sales_Model_Quote_Address ? (string) $billingAddress->getCountryId() : null,
        );
        // Prefills the name field of a local payment method
        $config['payerName'] = $billingAddress instanceof Mage_Sales_Model_Quote_Address
            ? trim($billingAddress->getFirstname() . ' ' . $billingAddress->getLastname())
            : '';

        return $config;
    }

    /**
     * Retrieves the grand total amount from the current quote.
     */
    public function getAmount(): float
    {
        return (float) $this->getQuote()?->getGrandTotal();
    }

    /**
     * Checkout hands the method its quote through the payment info instance.
     */
    public function getQuote(): ?Mage_Sales_Model_Quote
    {
        $info = $this->getMethod()->getInfoInstance();
        $quote = $info instanceof Mage_Sales_Model_Quote_Payment ? $info->getQuote() : null;

        return $quote instanceof Mage_Sales_Model_Quote ? $quote : null;
    }

    /**
     * Retrieves the currency code for the current store.
     */
    public function getCurrencyCode(): string
    {
        return Mage::app()->getStore()->getCurrentCurrencyCode();
    }
}
