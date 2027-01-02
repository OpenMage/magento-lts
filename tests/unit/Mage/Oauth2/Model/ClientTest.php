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
use Mage_Core_Exception;
use Mage_Oauth2_Model_Client;
use Mage_Oauth2_Model_Token;
use OpenMage\Tests\Unit\Mage\Oauth2\FixtureTrait;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * @group Mage_Oauth2
 */
final class ClientTest extends OpenMageTest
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

    public function testOnlyTheSecretHashIsStored(): void
    {
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $this->client->getClientId());
        self::assertSame(hash('sha256', $this->clientSecret), $this->client->getSecretHash());
        self::assertTrue($this->client->verifySecret($this->clientSecret));
        self::assertFalse($this->client->verifySecret(''));
        self::assertFalse($this->client->verifySecret($this->client->getSecretHash()));
    }

    public function testSavingWithoutSecretFails(): void
    {
        /** @var Mage_Oauth2_Model_Client $client */
        $client = Mage::getModel('oauth2/client');
        $client->setName('No secret')->setAdminUserId((int) $this->adminUser->getId());

        $this->expectException(Mage_Core_Exception::class);
        $client->save();
    }

    public function testRenamingKeepsTokens(): void
    {
        $this->addToken();
        $this->client->setName('Renamed')->save();

        self::assertSame(1, $this->countTokens());
    }

    public function testDeactivatingRevokesTokens(): void
    {
        $this->addToken();
        $this->client->setIsActive(0)->save();

        self::assertSame(0, $this->countTokens());
    }

    public function testNewSecretRevokesTokens(): void
    {
        $this->addToken();
        $this->client->generateSecret();
        $this->client->save();

        self::assertSame(0, $this->countTokens());
    }

    public function testActingAsAnotherAdminRevokesTokens(): void
    {
        $this->addToken();
        $this->client->setAdminUserId(null)->save();

        self::assertSame(0, $this->countTokens());
    }

    public function testDeletingTheAdminUserDetachesTheClient(): void
    {
        $this->addToken();

        Mage::getModel('admin/user')->load($this->adminUser->getId())->delete();

        self::assertSame(0, $this->countTokens());
        self::assertNull(Mage::getModel('oauth2/client')->load($this->client->getId())->getAdminUserId());
    }

    private function addToken(): void
    {
        /** @var Mage_Oauth2_Model_Token $token */
        $token = Mage::getModel('oauth2/token');
        $token->setClientEntityId((int) $this->client->getId())
            ->setAdminUserId((int) $this->adminUser->getId())
            ->setTokenHash(hash('sha256', random_bytes(16)))
            ->setExpiresAt(Carbon::now()->getTimestamp() + 3600)
            ->save();
    }
}
