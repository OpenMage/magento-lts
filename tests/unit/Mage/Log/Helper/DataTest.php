<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Log\Helper;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage;
use Mage_Log_Helper_Data as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Log\Helper\DataTrait;

final class DataTest extends OpenMageTest
{
    use DataTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('log/data');
    }

    #[Group('Helper')]
    public function testIsVisitorLogEnabled(): void
    {
        self::assertTrue(self::$subject->isVisitorLogEnabled());
    }

    #[Group('Helper')]
    public function testIsLogEnabled(): void
    {
        self::assertFalse(self::$subject->isLogEnabled());
    }

    #[Group('Helper')]
    public function testIsLogDisabled(): void
    {
        self::assertFalse(self::$subject->isLogDisabled());
    }

    #[Group('Helper')]
    #[DataProvider('provideIsLogFileExtensionValid')]
    public function testIsLogFileExtensionValid(bool $expectedResult, string $file): void
    {
        self::assertSame($expectedResult, self::$subject->isLogFileExtensionValid($file));
    }
}
