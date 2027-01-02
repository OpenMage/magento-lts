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
use Mage_Core_Controller_Request_Http;
use Mage_Oauth2_Exception;
use Mage_Oauth2_Model_Server as Subject;
use OpenMage\Tests\Unit\Mage\Oauth2\FixtureTrait;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * @group Mage_Oauth2
 */
final class ServerTest extends OpenMageTest
{
    use FixtureTrait;

    private Subject $subject;

    /**
     * @var array<string, mixed>
     */
    private array $post;

    protected function setUp(): void
    {
        parent::setUp();
        // Request::setPost() writes into $_POST
        $this->post = $_POST;
        $this->createFixtures();
        $this->subject = Mage::getModel('oauth2/server');
    }

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REQUEST_METHOD'], $_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']);
        $_POST = $this->post;
        $this->removeFixtures();
        parent::tearDown();
    }

    public function testIssuesTokenForCredentialsInBody(): void
    {
        $result = $this->subject->issueToken($this->request([
            'grant_type'    => 'client_credentials',
            'client_id'     => $this->client->getClientId(),
            'client_secret' => $this->clientSecret,
        ]));

        self::assertSame('Bearer', $result['token_type']);
        self::assertSame(4 * 3600, $result['expires_in']);
        self::assertSame(43, strlen($result['access_token']));
        self::assertFalse($this->subject->usedBasicAuth());

        $adapter = $this->connection();
        $row = $adapter->fetchRow(
            $adapter->select()
                ->from($this->table('oauth2/token'))
                ->where('client_entity_id = ?', (int) $this->client->getId()),
        );

        self::assertSame(hash('sha256', $result['access_token']), $row['token_hash']);
        self::assertSame((int) $this->adminUser->getId(), (int) $row['admin_user_id']);
        self::assertEqualsWithDelta(Carbon::now()->getTimestamp() + 4 * 3600, (int) $row['expires_at'], 5);
    }

    public function testIssuesTokenForHttpBasicCredentials(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . base64_encode(
            urlencode($this->client->getClientId()) . ':' . urlencode($this->clientSecret),
        );

        $result = $this->subject->issueToken($this->request(['grant_type' => 'client_credentials']));

        self::assertSame('Bearer', $result['token_type']);
        self::assertTrue($this->subject->usedBasicAuth());
        self::assertSame(1, $this->countTokens());
    }

    public function testDecodesServerParsedBasicCredentials(): void
    {
        $_SERVER['PHP_AUTH_USER'] = urlencode($this->client->getClientId());
        $_SERVER['PHP_AUTH_PW'] = urlencode($this->clientSecret);

        $result = $this->subject->issueToken($this->request(['grant_type' => 'client_credentials']));

        self::assertSame('Bearer', $result['token_type']);
        self::assertTrue($this->subject->usedBasicAuth());
    }

    public function testRejectsBothClientAuthenticationMethods(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . base64_encode($this->client->getClientId() . ':' . $this->clientSecret);

        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_REQUEST, 400, [
            'grant_type'    => 'client_credentials',
            'client_secret' => $this->clientSecret,
        ]);
    }

    public function testRejectsWrongSecret(): void
    {
        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_CLIENT, 401, [
            'grant_type'    => 'client_credentials',
            'client_id'     => $this->client->getClientId(),
            'client_secret' => $this->clientSecret . 'x',
        ]);
        self::assertSame(0, $this->countTokens());
    }

    public function testRejectsWrongSecretInBasicAuthWithChallengeFlag(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic ' . base64_encode($this->client->getClientId() . ':wrong');

        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_CLIENT, 401, ['grant_type' => 'client_credentials']);
        self::assertTrue($this->subject->usedBasicAuth());
    }

    public function testRejectsUnknownClient(): void
    {
        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_CLIENT, 401, [
            'grant_type'    => 'client_credentials',
            'client_id'     => 'unknown',
            'client_secret' => $this->clientSecret,
        ]);
    }

    public function testRejectsMissingCredentials(): void
    {
        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_CLIENT, 401, ['grant_type' => 'client_credentials']);
    }

    public function testRejectsInactiveClient(): void
    {
        $this->client->setIsActive(0)->save();

        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_CLIENT, 401, $this->validParams());
    }

    public function testRejectsGetRequest(): void
    {
        $request = $this->request($this->validParams());
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $this->assertRequestFails(Mage_Oauth2_Exception::INVALID_REQUEST, 400, $request);
    }

    public function testRejectsPlainHttpOutsideDeveloperMode(): void
    {
        Mage::setIsDeveloperMode(false);

        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_REQUEST, 400, $this->validParams());
    }

    public function testRejectsMissingGrantType(): void
    {
        $params = $this->validParams();
        unset($params['grant_type']);

        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_REQUEST, 400, $params);
    }

    public function testRejectsOtherGrantTypes(): void
    {
        $this->assertOauthError(
            Mage_Oauth2_Exception::UNSUPPORTED_GRANT_TYPE,
            400,
            ['grant_type' => 'password'] + $this->validParams(),
        );
    }

    public function testRejectsScope(): void
    {
        $this->assertOauthError(Mage_Oauth2_Exception::INVALID_SCOPE, 400, ['scope' => 'products'] + $this->validParams());
    }

    public function testRejectsInactiveAdminUser(): void
    {
        Mage::getModel('admin/user')->load($this->adminUser->getId())->setIsActive(0)->save();

        $this->assertOauthError(Mage_Oauth2_Exception::UNAUTHORIZED_CLIENT, 400, $this->validParams());
    }

    public function testRejectsAdminUserWithoutRestRole(): void
    {
        $this->connection()->delete(
            $this->table('api2/acl_user'),
            ['admin_id = ?' => (int) $this->adminUser->getId()],
        );

        $this->assertOauthError(Mage_Oauth2_Exception::UNAUTHORIZED_CLIENT, 400, $this->validParams());
    }

    /**
     * @return array<string, string>
     */
    private function validParams(): array
    {
        return [
            'grant_type'    => 'client_credentials',
            'client_id'     => $this->client->getClientId(),
            'client_secret' => $this->clientSecret,
        ];
    }

    /**
     * @param array<string, string> $post
     */
    private function request(array $post): Mage_Core_Controller_Request_Http
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $request = new Mage_Core_Controller_Request_Http();
        $request->setPost($post);

        return $request;
    }

    /**
     * @param array<string, string> $post
     */
    private function assertOauthError(string $error, int $status, array $post): void
    {
        $this->assertRequestFails($error, $status, $this->request($post));
    }

    private function assertRequestFails(string $error, int $status, Mage_Core_Controller_Request_Http $request): void
    {
        try {
            $this->subject->issueToken($request);
        } catch (Mage_Oauth2_Exception $mageOauth2Exception) {
            self::assertSame([$error, $status], [$mageOauth2Exception->getError(), $mageOauth2Exception->getHttpStatus()]);
            return;
        }

        self::fail('The token request was expected to fail with ' . $error);
    }
}
