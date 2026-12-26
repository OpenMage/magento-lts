<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

use Carbon\Carbon;

/**
 * Token endpoint for the client_credentials grant (RFC 6749, section 4.4)
 *
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Model_Server
{
    public const GRANT_TYPE_CLIENT_CREDENTIALS = 'client_credentials';

    public const TOKEN_TYPE = 'Bearer';

    /**
     * Whether the client sent HTTP Basic credentials, so a 401 must carry a Basic challenge
     */
    protected bool $_usedBasicAuth = false;

    /**
     * @return array{access_token: string, token_type: string, expires_in: int}
     * @throws Mage_Oauth2_Exception
     */
    public function issueToken(Zend_Controller_Request_Http $request): array
    {
        $helper = $this->_getHelper();

        if (!$request->isPost()) {
            throw new Mage_Oauth2_Exception(
                Mage_Oauth2_Exception::INVALID_REQUEST,
                $helper->__('The token endpoint accepts POST requests only.'),
            );
        }

        if (!$helper->isTransportAllowed()) {
            throw new Mage_Oauth2_Exception(
                Mage_Oauth2_Exception::INVALID_REQUEST,
                $helper->__('The token endpoint accepts HTTPS requests only.'),
            );
        }

        [$clientId, $clientSecret] = $this->_getClientCredentials($request);

        $grantType = (string) $request->getPost('grant_type', '');
        if ($grantType === '') {
            throw new Mage_Oauth2_Exception(
                Mage_Oauth2_Exception::INVALID_REQUEST,
                $helper->__('The grant_type parameter is missing.'),
            );
        }

        if ($grantType !== self::GRANT_TYPE_CLIENT_CREDENTIALS) {
            throw new Mage_Oauth2_Exception(
                Mage_Oauth2_Exception::UNSUPPORTED_GRANT_TYPE,
                $helper->__('Only the client_credentials grant type is supported.'),
            );
        }

        if ((string) $request->getPost('scope', '') !== '') {
            throw new Mage_Oauth2_Exception(
                Mage_Oauth2_Exception::INVALID_SCOPE,
                $helper->__('Scopes are not supported; the API role of the admin user defines the permissions.'),
            );
        }

        $client = $this->_authenticateClient($clientId, $clientSecret);
        $adminUserId = $this->_getAuthorizedAdminUserId($client);

        $accessToken = $helper->generateSecret();
        $lifetime = $helper->getTokenLifetime();

        /** @var Mage_Oauth2_Model_Token $token */
        $token = Mage::getModel('oauth2/token');
        $token->setClientEntityId((int) $client->getId())
            ->setAdminUserId($adminUserId)
            ->setTokenHash($helper->hash($accessToken))
            ->setExpiresAt(Carbon::now()->getTimestamp() + $lifetime)
            ->save();

        return [
            'access_token' => $accessToken,
            'token_type'   => self::TOKEN_TYPE,
            'expires_in'   => $lifetime,
        ];
    }

    public function usedBasicAuth(): bool
    {
        return $this->_usedBasicAuth;
    }

    /**
     * Client authentication by HTTP Basic or by request body; using both is an error (RFC 6749, section 2.3)
     *
     * @return array{0: string, 1: string}
     * @throws Mage_Oauth2_Exception
     */
    protected function _getClientCredentials(Zend_Controller_Request_Http $request): array
    {
        $helper = $this->_getHelper();
        $basic = $this->_parseBasicAuthorization($request);
        $bodyId = (string) $request->getPost('client_id', '');
        $bodySecret = (string) $request->getPost('client_secret', '');

        if ($basic !== null) {
            $this->_usedBasicAuth = true;
            if ($bodySecret !== '') {
                throw new Mage_Oauth2_Exception(
                    Mage_Oauth2_Exception::INVALID_REQUEST,
                    $helper->__('Send the client credentials either in the Authorization header or in the request body, not both.'),
                );
            }

            return $basic;
        }

        if ($bodyId === '' || $bodySecret === '') {
            throw new Mage_Oauth2_Exception(
                Mage_Oauth2_Exception::INVALID_CLIENT,
                $helper->__('Client authentication failed.'),
                401,
            );
        }

        return [$bodyId, $bodySecret];
    }

    /**
     * @return null|array{0: string, 1: string}
     */
    protected function _parseBasicAuthorization(Zend_Controller_Request_Http $request): ?array
    {
        $header = (string) $request->getHeader('Authorization');
        if (strncasecmp($header, 'Basic ', 6) === 0) {
            $decoded = base64_decode(trim(substr($header, 6)), true);
            if ($decoded === false || !str_contains($decoded, ':')) {
                return ['', ''];
            }

            [$id, $secret] = explode(':', $decoded, 2);

            // RFC 6749, section 2.3.1: both parts are form-urlencoded before the Base64 step
            return [urldecode($id), urldecode($secret)];
        }

        $user = $request->getServer('PHP_AUTH_USER');
        if (is_string($user) && $user !== '') {
            // Same decoding as the header branch: the server only undid the Base64 step
            return [urldecode($user), urldecode((string) $request->getServer('PHP_AUTH_PW', ''))];
        }

        return null;
    }

    /**
     * @throws Mage_Oauth2_Exception
     */
    protected function _authenticateClient(string $clientId, #[SensitiveParameter] string $clientSecret): Mage_Oauth2_Model_Client
    {
        /** @var Mage_Oauth2_Model_Client $client */
        $client = Mage::getModel('oauth2/client');
        if ($clientId !== '') {
            $client->loadByClientId($clientId);
        }

        if ((int) $client->getId() === 0 || !$client->isActive() || !$client->verifySecret($clientSecret)) {
            throw new Mage_Oauth2_Exception(
                Mage_Oauth2_Exception::INVALID_CLIENT,
                $this->_getHelper()->__('Client authentication failed.'),
                401,
            );
        }

        return $client;
    }

    /**
     * The client acts as an active admin user who has a REST role; that role decides what the token may do
     *
     * @throws Mage_Oauth2_Exception
     */
    protected function _getAuthorizedAdminUserId(Mage_Oauth2_Model_Client $client): int
    {
        $adminUserId = (int) $client->getAdminUserId();

        /** @var Mage_Admin_Model_User $adminUser */
        $adminUser = Mage::getModel('admin/user');
        if ($adminUserId > 0) {
            $adminUser->load($adminUserId);
        }

        /** @var Mage_Api2_Model_Resource_Acl_Global_Role_Collection $roles */
        $roles = Mage::getResourceModel('api2/acl_global_role_collection');
        $roles->addFilterByAdminId($adminUserId);

        if ((int) $adminUser->getId() === 0 || (int) $adminUser->getIsActive() !== 1 || $roles->getSize() === 0) {
            throw new Mage_Oauth2_Exception(
                Mage_Oauth2_Exception::UNAUTHORIZED_CLIENT,
                $this->_getHelper()->__('The client is not linked to an active admin user with a REST role.'),
            );
        }

        return $adminUserId;
    }

    protected function _getHelper(): Mage_Oauth2_Helper_Data
    {
        /** @var Mage_Oauth2_Helper_Data $helper */
        $helper = Mage::helper('oauth2');

        return $helper;
    }
}
