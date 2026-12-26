<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Helper;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Adminhtml_Helper_Data as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class DataTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('adminhtml/data');
    }

    #[IgnoreDeprecations]
    #[Group('Helper')]
    public function testGetPageHelpUrl(): void
    {
        self::assertNull(self::$subject->getPageHelpUrl());
    }

    #[IgnoreDeprecations]
    #[Group('Helper')]
    public function testSetPageHelpUrl(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->setPageHelpUrl());
    }

    #[IgnoreDeprecations]
    #[Group('Helper')]
    public function testAddPageHelpUrl(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->addPageHelpUrl(null));
    }

    #[Group('Helper')]
    public function testGetUrl(): void
    {
        self::assertIsString(Subject::getUrl());
    }

    #[Group('Helper')]
    public function testGetCustomAdminUrl(): void
    {
        self::assertIsString(Subject::getCustomAdminUrl());
    }

    #[Group('Helper')]
    public function testGetCurrentUserId(): void
    {
        self::assertFalse(self::$subject->getCurrentUserId());
    }

    #[Group('Helper')]
    public function testPrepareFilterString(): void
    {
        self::assertIsArray(self::$subject->prepareFilterString(''));
    }

    #[Group('Helper')]
    public function testDecodeFilter(): void
    {
        $string = '';
        self::$subject->decodeFilter($string);
        self::assertSame('', $string);
    }

    #[Group('Helper')]
    public function testIsEnabledSecurityKeyUrl(): void
    {
        self::assertTrue(self::$subject->isEnabledSecurityKeyUrl());
    }
}
