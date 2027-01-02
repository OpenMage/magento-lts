<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Usa\Model\Shipping\Carrier;

use Generator;

trait DhlTrait
{
    /**
     * Both DHL carriers, with the street a rate request can carry
     */
    public static function provideSetRequestDestStreetData(): Generator
    {
        $streets = [
            'no street, as in a cart estimate' => ['', null],
            'two street lines' => ['1 Main StSuite 2', "1 Main St\nSuite 2"],
            'longer than 35 characters' => [str_repeat('a', 35), str_repeat('a', 40)],
        ];
        foreach (['usa/shipping_carrier_dhl', 'usa/shipping_carrier_dhl_international'] as $carrier) {
            foreach ($streets as $name => [$expected, $street]) {
                yield $carrier . ', ' . $name => [$carrier, $expected, $street];
            }
        }
    }
}
