<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\AdminNotification\Helper;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_AdminNotification_Helper_Data as Subject;
use Mage_AdminNotification_Model_Inbox;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class DataTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('adminnotification/data');
    }

    #[Group('Helper')]
    public function testGetLatestNotice(): void
    {
        self::assertInstanceOf(Mage_AdminNotification_Model_Inbox::class, self::$subject->getLatestNotice());
    }

    #[Group('Helper')]
    public function testGetUnreadNoticeCount(): void
    {
        self::assertIsInt(self::$subject->getUnreadNoticeCount(99));
    }

    #[IgnoreDeprecations]
    #[Group('Helper')]
    public function testGetPopupObjectUrl(): void
    {
        self::assertSame('', self::$subject->getPopupObjectUrl());
    }
}
