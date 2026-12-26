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

trait CartTrait
{
    /**
     * Each case: the currency, the quote item data, the PayPal item expected.
     *
     * @return Generator<string, array{string, array<string, mixed>, array{name: string, quantity: string, unit: string}}>
     */
    public static function provideItems(): Generator
    {
        yield 'row splits into equal units' => [
            'USD',
            ['name' => 'Shirt', 'qty' => 2.0, 'row_total' => 20.0, 'tax_amount' => 2.0],
            ['name' => 'Shirt', 'quantity' => '2', 'unit' => '10.00'],
        ];
        yield 'decimal quantity' => [
            'USD',
            ['name' => 'Rice', 'qty' => 1.5, 'row_total' => 15.0, 'tax_amount' => 1.5],
            ['name' => 'Rice x1.5', 'quantity' => '1', 'unit' => '15.00'],
        ];
        yield 'quantity below one' => [
            'USD',
            ['name' => 'Rope', 'qty' => 0.25, 'row_total' => 1.0, 'tax_amount' => 0.0],
            ['name' => 'Rope x0.25', 'quantity' => '1', 'unit' => '1.00'],
        ];
        yield 'row total that no unit price multiplies to' => [
            'USD',
            ['name' => 'Pen', 'qty' => 3.0, 'row_total' => 37.04, 'tax_amount' => 0.0],
            ['name' => 'Pen x3', 'quantity' => '1', 'unit' => '37.04'],
        ];
        yield 'row tax that does not split stays off the item' => [
            'USD',
            ['name' => 'Cup', 'qty' => 2.0, 'row_total' => 20.0, 'tax_amount' => 1.65],
            ['name' => 'Cup', 'quantity' => '2', 'unit' => '10.00'],
        ];
        yield 'zero-decimal currency' => [
            'JPY',
            ['name' => 'Tea', 'qty' => 2.0, 'row_total' => 1000.0, 'tax_amount' => 100.0],
            ['name' => 'Tea', 'quantity' => '2', 'unit' => '500'],
        ];
        yield 'zero-decimal currency that does not split' => [
            'JPY',
            ['name' => 'Tea', 'qty' => 3.0, 'row_total' => 1000.0, 'tax_amount' => 0.0],
            ['name' => 'Tea x3', 'quantity' => '1', 'unit' => '1000'],
        ];
        yield 'long name keeps its quantity' => [
            'USD',
            ['name' => str_repeat('a', 130), 'qty' => 1.5, 'row_total' => 3.0, 'tax_amount' => 0.0],
            ['name' => str_repeat('a', 122) . ' x1.5', 'quantity' => '1', 'unit' => '3.00'],
        ];
    }
}
