<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\System;

use Mage;
use Mage_Adminhtml_Model_System_Store as Subject;
use Mage_Core_Model_Store;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\System\StoreTrait;

final class StoreTest extends OpenMageTest
{
    use StoreTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('adminhtml/system_store');
    }

    /**
     * @dataProvider provideGetStoreValuesForForm
     * @group Model
     */
    public function testGetStoreValuesForForm(int $expected, bool $empty = false, bool $all = false): void
    {
        $result = self::$subject->getStoreValuesForForm($empty, $all);
        self::assertIsArray($result);
        self::assertCount($expected, $result);
    }

    /**
     * @dataProvider provideGetStoresStructure
     * @param array<int> $storeIds
     * @param array<int> $groupIds
     * @param array<int> $websiteIds
     * @group Model
     */
    public function testGetStoresStructure(
        int $expected,
        bool $isAll = false,
        array $storeIds = [],
        array $groupIds = [],
        array $websiteIds = []
    ): void {
        $result = self::$subject->getStoresStructure($isAll, $storeIds, $groupIds, $websiteIds);
        self::assertIsArray($result);
        self::assertCount($expected, $result);
    }

    /**
     * @dataProvider provideGetWebsiteValuesForForm
     * @group Model
     */
    public function testGetWebsiteValuesForForm(int $expected, bool $empty = false, bool $all = false): void
    {
        $result = self::$subject->getWebsiteValuesForForm($empty, $all);
        self::assertIsArray($result);
        self::assertCount($expected, $result);
    }

    /**
     * @dataProvider provideGetWebsiteOptionHash
     * @group Model
     */
    public function testGetWebsiteOptionHash(int $expected, bool $withDefault = false, string $attribute = 'name'): void
    {
        $result = self::$subject->getWebsiteOptionHash($withDefault, $attribute);
        self::assertIsArray($result);
        self::assertCount($expected, $result);
    }

    /**
     * @dataProvider provideGetStoreOptionHash
     * @group Model
     */
    public function testGetStoreOptionHash(int $expected, bool $withDefault = false, string $attribute = 'name'): void
    {
        $result = self::$subject->getStoreOptionHash($withDefault, $attribute);
        self::assertIsArray($result);
        self::assertCount($expected, $result);
    }

    /**
     * @group Model
     */
    public function testGetStoreGroupOptionHash(string $attribute = 'name'): void
    {
        $result = self::$subject->getStoreGroupOptionHash($attribute);
        self::assertIsArray($result);
        self::assertCount(1, $result);
    }

    /**
     * @dataProvider provideStoreId
     * @group Model
     */
    public function testGetWebsiteName(int $storeId): void
    {
        $result = self::$subject->getWebsiteName($storeId);
        if ($storeId === 666) {
            self::assertNull($result);
        } else {
            self::assertSame('Main Website', $result);
        }
    }

    /**
     * @dataProvider provideStoreId
     * @group Model
     */
    public function testGetGroupName(int $storeId): void
    {
        $result = self::$subject->getGroupName($storeId);
        if ($storeId === 666) {
            self::assertNull($result);
        } else {
            self::assertSame('Main Website Store', $result);
        }
    }

    /**
     * @dataProvider provideStoreId
     * @group Model
     */
    public function testGetStoreName(int $storeId): void
    {
        $result = self::$subject->getStoreName($storeId);
        if ($storeId === 666) {
            self::assertNull($result);
        } else {
            self::assertSame('Default Store View', $result);
        }
    }

    /**
     * @dataProvider provideStoreId
     * @group Model
     */
    public function testGetStoreData(int $storeId): void
    {
        $result = self::$subject->getStoreData($storeId);
        if ($storeId === 666) {
            self::assertNull($result);
        } else {
            self::assertInstanceOf(Mage_Core_Model_Store::class, $result);
        }
    }

    /**
     * @dataProvider provideGetStoreNameWithWebsite
     * @param int|int[] $storeId
     * @group Model
     */
    public function testGetStoreNameWithWebsite(string $expected, array|int $storeId): void
    {
        $result = self::$subject->getStoreNameWithWebsite($storeId);
        self::assertIsString($result);
        self::assertSame($expected, $result);
    }

    /**
     * @group Model
     */
    public function testGetWebsiteCollection(): void
    {
        self::assertIsArray(self::$subject->getWebsiteCollection());
    }

    /**
     * @group Model
     */
    public function testGetGroupCollection(): void
    {
        self::assertIsArray(self::$subject->getGroupCollection());
    }

    /**
     * @group Model
     */
    public function testGetStoreCollection(): void
    {
        self::assertIsArray(self::$subject->getStoreCollection());
    }

    /**
     * @dataProvider provideReload
     * @group Model
     */
    public function testReload(?string $type = null): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->reload($type));
    }

    /**
     * @dataProvider provideGetStoreNamePath
     * @param int|int[] $storeId
     * @group Model
     */
    public function testGetStoreNamePath(string $expected, array|int $storeId): void
    {
        $result = self::$subject->getStoreNamePath($storeId);
        self::assertIsString($result);
        self::assertSame($expected, $result);
    }

    /**
     * @group Model
     */
    public function testSetIsAdminScopeAllowed(): void
    {
        $result = self::$subject->setIsAdminScopeAllowed(self::$subject->getIsAdminScopeAllowed());
        self::assertInstanceOf(Subject::class, $result);
    }
}
