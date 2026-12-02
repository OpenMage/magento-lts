<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogSearch\Model;

use Generator;

trait AdvancedTrait
{
    public static function provideAddFiltersPriceCurrencyData(): Generator
    {
        yield 'base currency' => ['$1.00 - $100.00', 'USD'];
        yield 'currency the store does not offer' => ['1 - 100', 'XYZ'];
        yield 'currency given as an array' => ['1 - 100', ['USD']];
    }
}
