<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Page\Block;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage_Page_Block_Switch as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class SwitchTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = new Subject();
    }

    #[Group('Block')]
    public function testGetCurrentWebsiteId(): void
    {
        self::assertIsInt(self::$subject->getCurrentWebsiteId());
    }

    #[Group('Block')]
    public function testGetCurrentGroupId(): void
    {
        self::assertIsInt(self::$subject->getCurrentGroupId());
    }

    #[Group('Block')]
    public function testGetCurrentStoreId(): void
    {
        self::assertIsInt(self::$subject->getCurrentStoreId());
    }

    #[Group('Block')]
    public function testGetCurrentStoreCode(): void
    {
        self::assertIsString(self::$subject->getCurrentStoreCode());
    }

    #[Group('Block')]
    public function testGetRawGroups(): void
    {
        self::assertIsArray(self::$subject->getRawGroups());
    }

    //    public function testGetRawStores(): void
    //    {
    //        $this->assertIsArray(self::$subject->getRawStores());
    //    }
    //    public function testGetGroups(): void
    //    {
    //        $this->assertIsArray(self::$subject->getGroups());
    //    }
    //    public function testGetStores(): void
    //    {
    //        $this->assertIsArray(self::$subject->getStores());
    //    }
    #[Group('Block')]
    public function testIsStoreInUrl(): void
    {
        self::assertIsBool(self::$subject->isStoreInUrl());
    }
}
