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

trait MultishippingTrait
{
    public static function provideRefusedShippingItems(): Generator
    {
        $address = 'Please check shipping address information.';
        $qty = 'Please specify a valid quantity for each item.';

        yield 'address of another customer' => [[[11 => ['qty' => 10, 'address' => 8]], [11 => ['qty' => 1, 'address' => 7]]], $address];
        yield 'no address' => [[[11 => ['qty' => 1]]], $address];
        yield 'address id that is not a number' => [[[11 => ['qty' => 1, 'address' => '7 OR 1']]], $address];
        yield 'child item of a bundle' => [[[12 => ['qty' => 5, 'address' => 7]], [11 => ['qty' => 1, 'address' => 7]]], $address];
        yield 'negative quantity' => [[[11 => ['qty' => -5, 'address' => 7]], [11 => ['qty' => 6, 'address' => 7]]], $qty];
        yield 'fractional quantity' => [[[11 => ['qty' => '1.5', 'address' => 7]]], $qty];
        yield 'quantity that is not a number' => [[[11 => ['qty' => '1abc', 'address' => 7]]], $qty];
        yield 'quantity array' => [[[11 => ['qty' => [1], 'address' => 7]]], $qty];
        yield 'row that is not an array' => [[[11 => 'x']], $address];
    }

    public static function providePaymentMethodTotals(): Generator
    {
        // order total (the method's maximum is 100), accepted
        yield 'within the maximum' => [80.0, true];
        yield 'above the maximum' => [150.0, false];
    }
}
