<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Oauth2\Model\Auth;

use Carbon\Carbon;
use Iterator;
use Mage;
use Mage_Api2_Exception;
use Mage_Api2_Model_Auth_Adapter;
use Mage_Api2_Model_Request;
use Mage_Api2_Model_Response;
use Mage_Oauth2_Model_Auth_Adapter as Subject;
use Mage_Oauth2_Model_Token;
use OpenMage\Tests\Unit\Mage\Oauth2\FixtureTrait;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * @group Mage_Oauth2
 */
final class AdapterTest extends OpenMageTest
{
    use FixtureTrait;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createFixtures();
        $this->subject = Mage::getModel('oauth2/auth_adapter');
    }

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_AUTHORIZATION']);
        $this->removeFixtures();
        parent::tearDown();
    }

    /**
     * @dataProvider provideAuthorizationHeaders
     */
    public function testIsApplicableToRequest(bool $expected, ?string $header): void
    {
        self::assertSame($expected, $this->subject->isApplicableToRequest($this->request($header)));
    }

    public static function provideAuthorizationHeaders(): Iterator
    {
        yield 'bearer' => [true, 'Bearer abc'];
        yield 'bearer, lower case scheme' => [true, 'bearer abc'];
        yield 'oauth 1.0a' => [false, 'OAuth oauth_token="abc"'];
        yield 'basic' => [false, 'Basic YWJjOmRlZg=='];
        yield 'no header' => [false, null];
    }

    public function testValidTokenAuthenticatesTheAdminUser(): void
    {
        $params = $this->subject->getUserParams($this->request('Bearer ' . $this->issueToken()));

        self::assertSame('admin', $params->type);
        self::assertSame((int) $this->adminUser->getId(), $params->id);
    }

    public function testApi2ResolvesBearerTokensThroughTheRegisteredAdapter(): void
    {
        /** @var Mage_Api2_Model_Auth_Adapter $chain */
        $chain = Mage::getModel('api2/auth_adapter');
        $params = $chain->getUserParams($this->request('Bearer ' . $this->issueToken()));

        self::assertSame('admin', $params->type);
        self::assertSame((int) $this->adminUser->getId(), $params->id);
    }

    public function testUnknownTokenIsRejected(): void
    {
        $this->assertRejected('Bearer ' . str_repeat('a', 43));
    }

    public function testEmptyTokenIsRejected(): void
    {
        $this->assertRejected('Bearer ');
    }

    public function testExpiredTokenIsRejected(): void
    {
        $this->assertRejected('Bearer ' . $this->issueToken(Carbon::now()->subSeconds(1)->getTimestamp()));
    }

    public function testTokenOfInactiveClientIsRejected(): void
    {
        $token = $this->issueToken();
        $this->setClientActiveWithoutRevoking(false);

        $this->assertRejected('Bearer ' . $token);
    }

    public function testTokenOfAdminWithoutRestRoleIsRejected(): void
    {
        $token = $this->issueToken();
        $this->connection()->delete(
            $this->table('api2/acl_user'),
            ['admin_id = ?' => (int) $this->adminUser->getId()],
        );

        $this->assertRejected('Bearer ' . $token);
    }

    public function testRejectionCarriesBearerChallenge(): void
    {
        /** @var Mage_Api2_Model_Response $response */
        $response = Mage::getSingleton('api2/response');
        $response->clearHeaders();

        $this->assertRejected('Bearer unknown');

        // Zend normalizes the name to Www-Authenticate; header names are case-insensitive
        $headers = array_change_key_case(array_column($response->getHeaders(), 'value', 'name'));
        self::assertSame('Bearer realm="api", error="invalid_token"', $headers['www-authenticate'] ?? null);
        $response->clearHeaders();
    }

    public function testTokenIsRejectedOverPlainHttpOutsideDeveloperMode(): void
    {
        $token = $this->issueToken();
        Mage::setIsDeveloperMode(false);

        $this->assertRejected('Bearer ' . $token);
    }

    private function issueToken(?int $expiresAt = null): string
    {
        $accessToken = bin2hex(random_bytes(16));

        /** @var Mage_Oauth2_Model_Token $token */
        $token = Mage::getModel('oauth2/token');
        $token->setClientEntityId((int) $this->client->getId())
            ->setAdminUserId((int) $this->adminUser->getId())
            ->setTokenHash(hash('sha256', $accessToken))
            ->setExpiresAt($expiresAt ?? Carbon::now()->getTimestamp() + 3600)
            ->save();

        return $accessToken;
    }

    /**
     * Bypasses the model so the token row stays, proving the lookup itself checks the client status
     */
    private function setClientActiveWithoutRevoking(bool $active): void
    {
        $this->connection()->update(
            $this->table('oauth2/client'),
            ['is_active' => (int) $active],
            ['entity_id = ?' => (int) $this->client->getId()],
        );
    }

    private function assertRejected(string $header): void
    {
        try {
            $this->subject->getUserParams($this->request($header));
        } catch (Mage_Api2_Exception $mageApi2Exception) {
            self::assertSame(401, $mageApi2Exception->getCode());
            return;
        }

        self::fail('The bearer token was expected to be rejected');
    }

    private function request(?string $authorization): Mage_Api2_Model_Request
    {
        if ($authorization === null) {
            unset($_SERVER['HTTP_AUTHORIZATION']);
        } else {
            $_SERVER['HTTP_AUTHORIZATION'] = $authorization;
        }

        return new Mage_Api2_Model_Request();
    }
}
