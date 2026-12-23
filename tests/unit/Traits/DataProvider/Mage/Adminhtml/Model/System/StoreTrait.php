<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\System;

use Generator;

trait StoreTrait
{
    /**
     * @return Generator<string, array<bool|int>, void, void>
     */
    public static function provideGetWebsiteOptionHash(): Generator
    {
        yield 'true' => [2, true];
        yield 'false' => [1, false];
    }

    /**
     * @return Generator<string, array<bool|int>, void, void>
     */
    public static function provideGetStoreOptionHash(): Generator
    {
        yield 'true' => [2, true];
        yield 'false' => [1, false];
    }

    /**
     * @return Generator<string, int[], void, void>
     */
    public static function provideStoreId(): Generator
    {
        yield 'valid' => [1];
        yield 'invalid' => [666];
    }

    /**
     * @return Generator<string, array<int, array<int>|int|string>, void, void>
     */
    public static function provideGetStoreNameWithWebsite(): Generator
    {
        yield 'array' => ['Main Website/Main Website Store/Default Store View', [1]];
        yield 'int' => ['Main Website/Main Website Store/Default Store View', 1];
    }

    /**
     * @return Generator<string, array<int, null|string>, void, void>
     */
    public static function provideReload(): Generator
    {
        yield 'null' => [null];
        yield 'website' => ['website'];
        yield 'group' => ['group'];
        yield 'store' => ['store'];
        yield 'invalid' => ['xxx'];
    }

    /**
     * @return Generator<string, array<int, array<int>|int|string>, void, void>
     */
    public static function provideGetStoreNamePath(): Generator
    {
        yield 'array' => ['Main Website/Main Website Store', [1]];
        yield 'int' => ['Main Website/Main Website Store', 1];
    }
}
