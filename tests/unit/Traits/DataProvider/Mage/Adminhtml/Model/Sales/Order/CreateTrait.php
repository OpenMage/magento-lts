<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\Sales\Order;

use Generator;

trait CreateTrait
{
    /**
     * Quote fields the order comment must not set: record ids, store, customer, totals and state.
     *
     * @return Generator<string, array{string, mixed}>
     */
    public static function provideUnofferedCommentKeys(): Generator
    {
        yield 'quote id' => ['entity_id', '545'];
        yield 'store' => ['store_id', '2'];
        yield 'customer' => ['customer_id', '82'];
        yield 'guest flag' => ['customer_is_guest', '0'];
        yield 'active flag' => ['is_active', '1'];
        yield 'grand total' => ['grand_total', '0.01'];
        yield 'currency rate' => ['base_to_quote_rate', '100'];
        yield 'remote ip' => ['remote_ip', '127.0.0.1'];
        yield 'reserved order id' => ['reserved_order_id', '100000001'];
        yield 'gift message' => ['gift_message_id', '99'];
    }

    /**
     * Address fields a posted address must not set: record ids, links and totals.
     *
     * @return Generator<string, array{string, mixed}>
     */
    public static function provideUnofferedAddressKeys(): Generator
    {
        yield 'address id' => ['address_id', '2522'];
        yield 'quote id' => ['quote_id', '649'];
        yield 'customer id' => ['customer_id', '135'];
        yield 'grand total' => ['grand_total', '0.01'];
        yield 'shipping amount' => ['shipping_amount', '0'];
        yield 'shipping method' => ['shipping_method', 'freeshipping_freeshipping'];
        yield 'gift message' => ['gift_message_id', '99'];
    }

    /**
     * Payment fields the posted payment data must not set (Mage_Payment_Model_Method_Abstract::INTERNAL_INFO_KEYS).
     *
     * @return Generator<string, array{string, mixed}>
     */
    public static function provideInternalPaymentKeys(): Generator
    {
        yield 'payment id' => ['payment_id', '809'];
        yield 'quote payment id' => ['quote_payment_id', '809'];
        yield 'additional information' => ['additional_information', ['token' => 'EC-1']];
        yield 'additional data' => ['additional_data', 'x'];
        yield 'transaction id' => ['last_trans_id', 'T-1'];
        yield 'amount paid' => ['amount_paid', '100'];
    }

    /**
     * Customer id of the order, posted customer address id, whether it is kept. Customer 12 owns address 5, the
     * customer of address 77 is 13.
     *
     * @return Generator<string, array{int, mixed, bool}>
     */
    public static function provideSessionCustomerAddressIds(): Generator
    {
        yield 'own address' => [12, '5', true];
        yield 'own address as int' => [12, 5, true];
        yield 'address of another customer' => [12, '77', false];
        yield 'unknown address' => [12, '404', false];
        yield 'guest order' => [0, '5', false];
        yield 'not a number' => [12, 'abc', false];
        yield 'number with suffix' => [12, '5abc', false];
        yield 'negative number' => [12, '-5', false];
        yield 'array' => [12, ['5'], false];
    }

    /**
     * Whether a change asked for a recollection, whether the totals were collected since, whether they are collected.
     *
     * @return Generator<string, array{bool, bool, bool}>
     */
    public static function providePendingTotals(): Generator
    {
        yield 'recollection pending' => [true, false, true];
        yield 'collected since' => [true, true, false];
        yield 'no change' => [false, false, false];
    }

    /**
     * Session customer, edited order, reordered order; order item id, its order and the order's customer; whether
     * the sidebar may add the item to the order.
     *
     * @return Generator<string, array{int, int, int, int, int, int, bool}>
     */
    public static function provideSidebarOrderItems(): Generator
    {
        yield "item of the customer's order" => [12, 0, 0, 70, 500, 12, true];
        yield "item of another customer's order" => [12, 0, 0, 71, 501, 13, false];
        yield 'item of a guest order' => [12, 0, 0, 72, 502, 0, false];
        yield 'guest order for a guest session' => [0, 0, 0, 72, 502, 0, false];
        yield 'item of the edited guest order' => [0, 503, 0, 73, 503, 0, true];
        yield 'item of the reordered guest order' => [0, 0, 504, 74, 504, 0, true];
        yield 'item of another order during an edit' => [12, 503, 0, 75, 505, 13, false];
        yield 'unknown item' => [12, 0, 0, 0, 0, 0, false];
    }

    /**
     * Session customer, the customer's wishlist (0: none); wishlist item id and its wishlist; whether the sidebar
     * may use the item.
     *
     * @return Generator<string, array{int, int, int, int, bool}>
     */
    public static function provideSidebarWishlistItems(): Generator
    {
        yield "item of the customer's wishlist" => [12, 40, 7, 40, true];
        yield 'item of another wishlist' => [12, 40, 8, 41, false];
        yield 'unknown item' => [12, 40, 0, 0, false];
        yield 'guest session' => [0, 0, 7, 40, false];
        yield 'customer without a wishlist' => [12, 0, 9, 0, false];
    }

    /**
     * Session customer; comparison item id and its customer (0: a visitor's); whether the sidebar may remove it.
     *
     * @return Generator<string, array{int, int, int, bool}>
     */
    public static function provideSidebarCompareItems(): Generator
    {
        yield 'item of the customer' => [12, 9, 12, true];
        yield 'item of another customer' => [12, 9, 13, false];
        yield 'item of a visitor' => [12, 9, 0, false];
        yield 'visitor item for a guest session' => [0, 9, 0, false];
        yield 'unknown item' => [12, 0, 0, false];
    }

    /**
     * The step of an order edit that fails, and the steps taken up to the rollback.
     *
     * @return Generator<string, array{string, list<string>}>
     */
    public static function provideFailingOrderEditSteps(): Generator
    {
        $steps = ['begin', 'lock stock', 'defer void', 'cancel'];
        $submitted = [...$steps, 'submit'];

        yield 'stock not locked' => ['lock stock', ['begin', 'lock stock', 'rollback']];
        yield 'old order not cancelled' => ['cancel', [...$steps, 'rollback']];
        yield 'new order not placed' => ['submit', [...$submitted, 'rollback', 'void new payment']];
        yield 'old order not saved' => ['save old order', [...$submitted, 'save old order', 'rollback', 'void new payment']];
        yield 'new order not saved' => ['save new order', [...$submitted, 'save old order', 'save new order', 'rollback', 'void new payment']];
        yield 'commit failed' => ['commit', [...$submitted, 'save old order', 'save new order', 'commit', 'rollback', 'void new payment']];
    }
}
