<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Newsletter\Model\Resource\Queue;

use Generator;

trait CollectionTrait
{
    public static function provideAddOnlyForSendingFilterData(): Generator
    {
        yield 'mail enabled, recipient unsent' => [true, false, false];
        yield 'mail disabled, recipient unsent' => [false, true, false];
        yield 'mail disabled, recipient already sent' => [true, true, true];
    }
}
