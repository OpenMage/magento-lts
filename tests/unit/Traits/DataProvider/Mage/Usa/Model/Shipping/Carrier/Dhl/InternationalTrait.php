<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Usa\Model\Shipping\Carrier\Dhl;

use Generator;

trait InternationalTrait
{
    public static function provideSetRequestDestStreetData(): Generator
    {
        yield 'no street, as in a cart estimate' => ['', null];
        yield 'two street lines' => ['1 Main StSuite 2', "1 Main St\nSuite 2"];
        yield 'longer than 35 characters' => [str_repeat('a', 35), str_repeat('a', 40)];
    }
}
