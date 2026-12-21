<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Service;

use Generator;

trait QuoteMinimumOrderAmountTrait
{
    public static function provideMinimumOrderAmount(): Generator
    {
        // minimum reached, super mode, multishipping, admin store, refused
        yield 'minimum reached' => [true, false, false, false, false];
        yield 'below the minimum' => [false, false, false, false, true];
        yield 'below the minimum, order created by an admin' => [false, true, false, false, false];
        yield 'below the minimum, multishipping' => [false, false, true, false, false];
        yield 'below the minimum, placed in the admin store (API)' => [false, false, false, true, false];
    }
}
