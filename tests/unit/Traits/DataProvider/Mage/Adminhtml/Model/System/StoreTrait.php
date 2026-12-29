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
    public static function provideGetStoreValuesForForm(): Generator
    {
        yield 'no empty, no all' => [2, false, false];
        yield 'empty, no all' => [3, true, false];
        yield 'no empty, all' => [3, false, true];
        yield 'empty, all' => [4, true, true];
    }

    /**
     * @return Generator<string, array<bool|int|int[]>, void, void>
     */
    public static function provideGetStoresStructure(): Generator
    {
        $storeIds = [1, 6661];
        $groupIds = [1, 6662];
        $websiteIds = [1, 6663];
        yield 'no all' => [1, false, $storeIds, $groupIds, $websiteIds];
        yield 'all' => [2, true, $storeIds, $groupIds, $websiteIds];
    }

    /**
     * @return Generator<string, array<bool|int>, void, void>
     */
    public static function provideGetWebsiteValuesForForm(): Generator
    {
        yield 'no empty, no all' => [1, false, false];
        yield 'empty, no all' => [2, true, false];
        yield 'no empty, all' => [2, false, true];
        yield 'empty, all' => [3, true, true];
    }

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
