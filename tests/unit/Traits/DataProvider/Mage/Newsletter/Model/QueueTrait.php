<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Newsletter\Model;

use Generator;

trait QueueTrait
{
    public static function provideSendPerSubscriberData(): Generator
    {
        yield 'no stores, mail enabled' => [true, null, [], []];
        yield 'no stores, mail disabled' => [false, null, [], [null]];
        yield 'two stores, mail enabled' => [true, null, [1, 2], []];
        yield 'two stores, mail disabled in one' => [true, [2], [1, 2], [2]];
        yield 'two stores, mail disabled in both' => [false, null, [1, 2], [1, 2]];
    }
}
