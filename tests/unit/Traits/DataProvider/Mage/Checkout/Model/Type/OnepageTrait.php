<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Type;

use Generator;
use Mage_Checkout_Model_Type_Onepage;
use Mage_Sales_Model_Quote;

trait OnepageTrait
{
    /**
     * @return Generator<string, array{array<string, int|string>, string}>
     */
    public static function provideQuoteData(): Generator
    {
        yield 'customer quote' => [
            ['customer_id' => 1],
            Mage_Sales_Model_Quote::CHECKOUT_METHOD_LOGIN_IN,
        ];
        yield 'register' => [
            ['checkout_method' => Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER],
            Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER,
        ];
        yield 'guest' => [
            ['checkout_method' => Mage_Checkout_Model_Type_Onepage::METHOD_GUEST],
            Mage_Checkout_Model_Type_Onepage::METHOD_GUEST,
        ];
    }

    public static function provideShippingMethods(): Generator
    {
        yield 'offered rate' => ['flatrate_flatrate', true];
        yield 'carrier error row' => ['tablerate_error', false];
        yield 'unknown rate' => ['ups_GND', false];
        yield 'empty' => ['', false];
    }

    public static function provideCheckoutMethods(): Generator
    {
        $invalid = 'Invalid data.';
        yield 'guest' => [Mage_Checkout_Model_Type_Onepage::METHOD_GUEST, true, null];
        yield 'register' => [Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER, true, null];
        yield 'register without guest checkout' => [Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER, false, null];
        yield 'guest without guest checkout' => [
            Mage_Checkout_Model_Type_Onepage::METHOD_GUEST,
            false,
            'Sorry, guest checkout is not enabled. Please try again or contact store owner.',
        ];
        yield 'unknown method' => ['x', true, $invalid];
        yield 'customer' => [Mage_Checkout_Model_Type_Onepage::METHOD_CUSTOMER, true, $invalid];
        yield 'login_in' => [Mage_Sales_Model_Quote::CHECKOUT_METHOD_LOGIN_IN, true, $invalid];
        yield 'different case' => ['Guest', true, $invalid];
        yield 'empty' => ['', true, $invalid];
        yield 'null' => [null, true, $invalid];
        yield 'array' => [['guest'], true, $invalid];
    }

    public static function provideValidateCheckoutMethod(): Generator
    {
        $guest = Mage_Checkout_Model_Type_Onepage::METHOD_GUEST;
        $register = Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER;

        // quote data, customer logged in, billing saved under, refused with goto section (null: accepted)
        yield 'guest, billing saved as guest' => [['checkout_method' => $guest], false, $guest, null];
        yield 'register, billing saved as register' => [['checkout_method' => $register], false, $register, null];
        yield 'logged-in customer' => [['customer_id' => 1], true, null, null];
        yield 'guest, billing saved as register' => [['checkout_method' => $guest], false, $register, 'billing'];
        yield 'register, billing saved as guest' => [['checkout_method' => $register], false, $guest, 'billing'];
        yield 'register, billing saved under an unknown method' => [['checkout_method' => $register], false, 'x', 'billing'];
        yield 'guest, billing not saved' => [['checkout_method' => $guest], false, null, 'billing'];
        yield 'guest, billing saved for another quote' => [
            ['checkout_method' => $guest],
            false,
            [7 => $guest],
            'billing',
        ];
        yield 'no method, billing saved without one' => [[], false, '', 'billing'];
        yield 'unknown method' => [['checkout_method' => 'x'], false, 'x', 'login'];
        yield 'customer quote, customer not logged in' => [['customer_id' => 1], false, 'login_in', 'login'];
    }

    public static function provideMinimumAmount(): Generator
    {
        // customer logged in, minimum amount reached
        yield 'guest, minimum reached' => [false, true];
        yield 'guest, below minimum' => [false, false];
        yield 'customer, minimum reached' => [true, true];
        yield 'customer, below minimum' => [true, false];
    }
}
