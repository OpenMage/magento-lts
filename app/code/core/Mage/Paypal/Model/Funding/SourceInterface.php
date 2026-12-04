<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

declare(strict_types=1);

use PaypalServerSdkLib\Models\Payer;
use PaypalServerSdkLib\Models\PaymentSource;

/**
 * Builds the PayPal order's payment_source for a funding source registered under
 * global/paypal/funding_sources/<code>/payment_source_model.
 */
interface Mage_Paypal_Model_Funding_SourceInterface
{
    /**
     * @return null|PaymentSource null leaves the payment source to PayPal
     */
    public function buildPaymentSource(
        Mage_Sales_Model_Quote $quote,
        ?Payer $payer,
        ?string $shippingPreference
    ): ?PaymentSource;
}
