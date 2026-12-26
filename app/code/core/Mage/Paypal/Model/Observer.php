<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

declare(strict_types=1);

/**
 * PayPal event observers
 */
class Mage_Paypal_Model_Observer
{
    /**
     * Refuse to convert a quote into an order when PayPal is the selected
     * method but PayPal has not charged or authorized it yet.
     *
     * The REST flow (Placement) records the PayPal capture or authorization
     * on the quote payment before placing the order. Third-party checkouts
     * (one-step checkouts and the like) can submit the quote directly through
     * the generic sales service, which would otherwise create an unpaid order
     * that looks paid. A created PayPal order alone is not enough: the buyer
     * may never have approved it.
     *
     * Observes: sales_model_service_quote_submit_before
     */
    public function requirePaypalOrderReference(Varien_Event_Observer $observer): void
    {
        $quote = $observer->getEvent()->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return;
        }

        $payment = $quote->getPayment();
        if ($payment->getMethod() !== 'paypal') {
            return;
        }

        $helper = Mage::getSingleton('paypal/helper');
        if (!$helper->hasRecordedPaypalCharge($payment)) {
            Mage::throwException(
                Mage::helper('paypal')->__('Please complete the PayPal payment before placing the order.'),
            );
        }

        // The quote may have changed since the charge was recorded, and any checkout can submit it from here.
        $rawDetails = (array) $payment->getAdditionalInformation(Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS);
        $isAuthorize = ($rawDetails['capture_id'] ?? '') === '';
        $helper->validateProcessedPaymentForQuote($quote, $isAuthorize, $helper->getQuotePaypalOrderId($quote));
    }
}
