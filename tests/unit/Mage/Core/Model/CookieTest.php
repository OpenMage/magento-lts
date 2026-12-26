<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Core_Model_Cookie as Subject;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;

final class CookieTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('core/cookie');
    }

    #[Group('Model')]
    public function testSetStore(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setStore(null));
    }

    #[Group('Model')]
    public function testGetStore(): void
    {
        self::assertInstanceOf(Mage_Core_Model_Store::class, self::$subject->getStore());
    }

    #[Group('Model')]
    public function testGetDomain(): void
    {
        self::assertFalse(self::$subject->getDomain());
    }

    #[Group('Model')]
    public function testGetConfigDomain(): void
    {
        self::assertIsString(self::$subject->getConfigDomain());
    }

    #[Group('Model')]
    public function testGetPath(): void
    {
        self::assertIsString(self::$subject->getPath());
    }

    #[Group('Model')]
    public function testGetLifetime(): void
    {
        self::assertIsNumeric(self::$subject->getLifetime());
    }

    #[Group('Model')]
    public function testSetLifetime(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setLifetime(0));
    }

    #[Group('Model')]
    public function testGetHttponly(): void
    {
        self::assertIsBool(self::$subject->getHttponly());
    }

    #[Group('Model')]
    public function testGetSameSite(): void
    {
        self::assertIsString(self::$subject->getSameSite());
    }

    #[Group('Model')]
    public function testIsSecure(): void
    {
        self::assertIsBool(self::$subject->isSecure());
    }

    #[Group('Model')]
    public function testSet(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->set('test', 'value'));
    }

    #[Group('Model')]
    public function testRenew(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->renew('test'));
    }

    #[Group('Model')]
    public function testGet(): void
    {
        self::assertIsArray(self::$subject->get());
    }

    #[Group('Model')]
    public function testDelete(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->delete('test'));
    }
}
