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

trait OnepageTrait
{
    public static function provideShippingMethods(): Generator
    {
        yield 'offered rate' => ['flatrate_flatrate', true];
        yield 'carrier error row' => ['tablerate_error', false];
        yield 'unknown rate' => ['ups_GND', false];
        yield 'empty' => ['', false];
    }
}
