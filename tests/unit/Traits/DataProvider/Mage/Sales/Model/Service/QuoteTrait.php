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

trait QuoteTrait
{
    public static function providePaymentMethodTotals(): Generator
    {
        // order total, method's minimum and maximum order total, super mode, accepted
        yield 'no limits' => [1000.0, '', '', false, true];
        yield 'within limits' => [50.0, '10', '100', false, true];
        yield 'at the maximum' => [100.0, '10', '100', false, true];
        yield 'above the maximum' => [150.0, '10', '100', false, false];
        yield 'below the minimum' => [5.0, '10', '100', false, false];
        yield 'zero total, method is not free' => [0.0, '', '', false, false];
        yield 'above the maximum, admin order' => [150.0, '10', '100', true, true];
    }
}
