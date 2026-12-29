<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model;

use Generator;

trait IpnTrait
{
    /**
     * Merchant email, IPN data, transaction IDs recorded for the order, whether the IPN is accepted
     */
    public static function provideVerifyOrderData(): Generator
    {
        $merchant = 'merchant@example.com';
        $recorded = ['RECORDED-AUTH'];

        yield 'no email, unknown transaction' => ['', ['txn_id' => 'OTHER-1'], $recorded, false];
        yield 'no email, unknown transaction and parent' => ['', ['txn_id' => 'OTHER-1', 'parent_txn_id' => 'OTHER-0'], $recorded, false];
        yield 'no email, no transaction ID' => ['', [], $recorded, false];
        yield 'no email, transaction ID not a string' => ['', ['txn_id' => ['RECORDED-AUTH']], $recorded, false];
        yield 'no email, no transaction recorded yet' => ['', ['txn_id' => 'OTHER-1'], [], false];
        yield 'no email, recorded transaction' => ['', ['txn_id' => 'RECORDED-AUTH'], $recorded, true];
        yield 'no email, recorded parent transaction' => ['', ['txn_id' => 'NEW-CAPTURE', 'parent_txn_id' => 'RECORDED-AUTH'], $recorded, true];
        yield 'email, other receiver' => [$merchant, ['business' => 'other@example.com', 'txn_id' => 'RECORDED-AUTH'], $recorded, false];
        yield 'email, other receiver_email' => [$merchant, ['receiver_email' => 'other@example.com'], $recorded, false];
        yield 'email, no receiver' => [$merchant, ['txn_id' => 'RECORDED-AUTH'], $recorded, false];
        yield 'email, business matches in another case' => [$merchant, ['business' => 'Merchant@Example.com', 'txn_id' => 'OTHER-1'], [], true];
        yield 'email, receiver_email matches' => [$merchant, ['receiver_email' => 'MERCHANT@example.com'], [], true];
    }

    /**
     * Merchant email, IPN data, PayPal profile ID stored for the recurring profile, whether the IPN is accepted
     */
    public static function provideVerifyRecurringProfileData(): Generator
    {
        $merchant = 'merchant@example.com';

        yield 'no email, other profile ID' => ['', ['recurring_payment_id' => 'I-OTHER'], 'I-STORED', false];
        yield 'no email, no profile ID' => ['', [], 'I-STORED', false];
        yield 'no email, profile without a PayPal ID' => ['', ['recurring_payment_id' => ''], '', false];
        yield 'no email, profile ID not a string' => ['', ['recurring_payment_id' => ['I-STORED']], 'I-STORED', false];
        yield 'no email, stored profile ID' => ['', ['recurring_payment_id' => 'I-STORED'], 'I-STORED', true];
        yield 'email, other receiver' => [$merchant, ['receiver_email' => 'other@example.com', 'recurring_payment_id' => 'I-STORED'], 'I-STORED', false];
        yield 'email, receiver matches' => [$merchant, ['receiver_email' => 'Merchant@example.com', 'recurring_payment_id' => 'I-OTHER'], 'I-STORED', true];
    }

    /**
     * Notified PayPal profile ID (the stored one is I-STORED, no merchant email), whether the payment is registered
     */
    public static function provideProcessRecurringProfileData(): Generator
    {
        yield 'other profile' => ['I-OTHER', false];
        yield 'stored profile' => ['I-STORED', true];
    }
}
