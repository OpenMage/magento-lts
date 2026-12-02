<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Api;

use Generator;
use Mage_Checkout_Model_Cart_Customer_Api;
use Mage_Checkout_Model_Cart_Customer_Api_V2;
use Mage_Checkout_Model_Cart_Payment_Api;
use Mage_Checkout_Model_Cart_Payment_Api_V2;

trait ResourceTrait
{
    public static function providePrepareRequestData(): Generator
    {
        $payment = Mage_Checkout_Model_Cart_Payment_Api::class;
        $paymentV2 = Mage_Checkout_Model_Cart_Payment_Api_V2::class;
        $entity = ['po_number' => 'PO-1', 'method' => 'purchaseorder', 'cc_cid' => null, 'cc_owner' => null, 'cc_number' => null, 'cc_type' => null, 'cc_exp_year' => null, 'cc_exp_month' => null];

        yield 'payment data' => [$payment, '_preparePaymentData', ['method' => 'checkmo'], ['method' => 'checkmo']];
        yield 'payment data with empty fields' => [$payment, '_preparePaymentData', ['method' => 'checkmo', 'cc_type' => null], ['method' => 'checkmo', 'cc_type' => null]];
        yield 'payment, empty array' => [$payment, '_preparePaymentData', [], []];
        yield 'payment, list of payment data' => [$payment, '_preparePaymentData', [['method' => 'checkmo']], []];
        yield 'payment, list of method codes' => [$payment, '_preparePaymentData', ['checkmo'], []];
        yield 'payment, null at key 0' => [$payment, '_preparePaymentData', [null], [null]];
        yield 'payment, string' => [$payment, '_preparePaymentData', 'checkmo', []];
        yield 'payment v2 entity' => [$paymentV2, '_preparePaymentData', (object) $entity, $entity];
        yield 'payment v2 empty entity' => [$paymentV2, '_preparePaymentData', (object) [], []];

        $customer = Mage_Checkout_Model_Cart_Customer_Api::class;
        $customerV2 = Mage_Checkout_Model_Cart_Customer_Api_V2::class;
        $address = ['mode' => 'billing', 'firstname' => 'Api', 'country_id' => 'US'];

        yield 'address list' => [$customer, '_prepareCustomerAddressData', [$address], [$address]];
        yield 'address, single address not in a list' => [$customer, '_prepareCustomerAddressData', $address, null];
        yield 'address, empty array' => [$customer, '_prepareCustomerAddressData', [], null];
        yield 'address, list starting at key 1' => [$customer, '_prepareCustomerAddressData', [1 => $address], null];
        yield 'address, list with null first' => [$customer, '_prepareCustomerAddressData', [null, $address], null];
        yield 'address, string' => [$customer, '_prepareCustomerAddressData', 'billing', null];
        yield 'address v2 list' => [$customerV2, '_prepareCustomerAddressData', [(object) $address], [$address]];
        yield 'address v2 empty list' => [$customerV2, '_prepareCustomerAddressData', [], null];
        yield 'address v2 empty entities' => [$customerV2, '_prepareCustomerAddressData', [(object) []], null];
    }
}
