<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogRule\Model\Resource;

use Generator;

trait RuleTrait
{
    /**
     * From and To date as days from today, or the empty value the rule has
     */
    public static function provideRuleDates(): Generator
    {
        yield 'no dates' => [null, null];
        yield 'empty dates' => ['', ''];
        yield 'From date only' => [-10, null];
        yield 'To date only' => [null, 30];
        yield 'From and To date' => [-10, 30];
    }
}
