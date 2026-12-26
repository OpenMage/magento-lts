<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Oauth2\Model;

use Carbon\Carbon;
use Mage;
use Mage_Admin_Model_User;
use Mage_Oauth2_Model_Observer as Subject;
use Mage_Oauth2_Model_Token;
use OpenMage\Tests\Unit\Mage\Oauth2\FixtureTrait;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * @group Mage_Oauth2
 */
final class ObserverTest extends OpenMageTest
{
    use FixtureTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createFixtures();
    }

    protected function tearDown(): void
    {
        $this->removeFixtures();
        parent::tearDown();
    }

    public function testDeactivatingTheAdminUserRevokesTokens(): void
    {
        $this->addToken(Carbon::now()->getTimestamp() + 3600);
        $this->loadAdminUser()->setIsActive(0)->save();

        self::assertSame(0, $this->countTokens());
    }

    public function testNewAdminPasswordRevokesTokens(): void
    {
        $this->addToken(Carbon::now()->getTimestamp() + 3600);
        $this->loadAdminUser()->setNewPassword('Pw2-' . bin2hex(random_bytes(8)))->save();

        self::assertSame(0, $this->countTokens());
    }

    public function testOtherAdminChangesKeepTokens(): void
    {
        $this->addToken(Carbon::now()->getTimestamp() + 3600);
        $this->loadAdminUser()->setFirstname('Changed')->save();

        self::assertSame(1, $this->countTokens());
    }

    public function testCleanupDropsExpiredTokensOnly(): void
    {
        $this->addToken(Carbon::now()->getTimestamp() + 3600);
        $this->addToken(Carbon::now()->subSeconds(1)->getTimestamp());

        /** @var Subject $observer */
        $observer = Mage::getModel('oauth2/observer');
        $observer->cleanExpiredTokens();

        self::assertSame(1, $this->countTokens());
    }

    private function loadAdminUser(): Mage_Admin_Model_User
    {
        return Mage::getModel('admin/user')->load($this->adminUser->getId());
    }

    private function addToken(int $expiresAt): void
    {
        /** @var Mage_Oauth2_Model_Token $token */
        $token = Mage::getModel('oauth2/token');
        $token->setClientEntityId((int) $this->client->getId())
            ->setAdminUserId((int) $this->adminUser->getId())
            ->setTokenHash(hash('sha256', random_bytes(16)))
            ->setExpiresAt($expiresAt)
            ->save();
    }
}
