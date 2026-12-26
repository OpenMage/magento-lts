<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\AdminNotification\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage;
use Mage_AdminNotification_Model_Inbox as Subject;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\AdminNotification\Model\InboxTrait;

final class InboxTest extends OpenMageTest
{
    use InboxTrait;

    public const TITLE = 'PhpUnit test';

    public const URL = 'https://openmage.org';

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('adminnotification/inbox');
    }

    #[Group('Model')]
    #[DataProvider('provideGetSeverities')]
    public function testGetSeverities(null|array|string $expectedResult, ?int $severity): void
    {
        self::assertSame($expectedResult, self::$subject->getSeverities($severity));
    }

    #[Group('Model')]
    public function testLoadLatestNotice(bool $delete = false): void
    {
        $result = self::$subject->loadLatestNotice();
        self::assertInstanceOf(Subject::class, $result);
        if ($delete) {
            $result->delete();
        }
    }

    #[Group('Model')]
    public function testAdd(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->add(
            Subject::SEVERITY_CRITICAL,
            self::TITLE,
            [__METHOD__],
            self::URL,
        ));
        $this->testLoadLatestNotice(true);
    }

    #[Group('Model')]
    public function testAddException(): void
    {
        try {
            self::$subject->add(0, self::TITLE, __METHOD__);
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Wrong message type', $mageCoreException->getMessage());
        }
    }

    #[Group('Model')]
    public function testAddCritical(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addCritical(self::TITLE, __METHOD__));
        $this->testLoadLatestNotice(true);
    }

    #[Group('Model')]
    public function testAddMajor(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addMajor(self::TITLE, __METHOD__));
        $this->testLoadLatestNotice(true);
    }

    #[Group('Model')]
    public function testAddMinor(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addMinor(self::TITLE, __METHOD__));
        $this->testLoadLatestNotice(true);
    }

    #[Group('Model')]
    public function testAddNotice(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addNotice(self::TITLE, __METHOD__));
        $this->testLoadLatestNotice(true);
    }
}
