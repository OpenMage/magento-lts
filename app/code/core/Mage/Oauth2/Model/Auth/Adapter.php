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
 * REST API authentication by OAuth 2.0 bearer token (RFC 6750)
 *
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Model_Auth_Adapter extends Mage_Api2_Model_Auth_Adapter_Abstract
{
    protected const SCHEME = 'Bearer ';

    /**
     * Mage_Api2_Model_Auth reads the result as $params->type and $params->id, so it stays a stdClass
     *
     * @return stdClass
     * @throws Mage_Api2_Exception
     */
    #[Override]
    public function getUserParams(Mage_Api2_Model_Request $request)
    {
        $helper = $this->_getHelper();

        if (!$helper->isTransportAllowed()) {
            $this->_challenge('invalid_request');
            throw new Mage_Api2_Exception(
                $helper->__('Bearer tokens are accepted over HTTPS only.'),
                Mage_Api2_Model_Server::HTTP_UNAUTHORIZED,
            );
        }

        $accessToken = trim(substr((string) $request->getHeader('Authorization'), strlen(self::SCHEME)));

        /** @var Mage_Oauth2_Model_Resource_Token $tokenResource */
        $tokenResource = Mage::getResourceSingleton('oauth2/token');
        $adminUserId = $accessToken === ''
            ? null
            : $tokenResource->getAdminUserIdByTokenHash($helper->hash($accessToken), Carbon::now()->getTimestamp());

        if ($adminUserId === null) {
            $this->_challenge('invalid_token');
            throw new Mage_Api2_Exception(
                $helper->__('The access token is invalid or has expired.'),
                Mage_Api2_Model_Server::HTTP_UNAUTHORIZED,
            );
        }

        return (object) ['type' => Mage_Api2_Model_Auth_User_Admin::USER_TYPE, 'id' => $adminUserId];
    }

    /**
     * @return bool
     */
    #[Override]
    public function isApplicableToRequest(Mage_Api2_Model_Request $request)
    {
        return strncasecmp((string) $request->getHeader('Authorization'), self::SCHEME, strlen(self::SCHEME)) === 0;
    }

    /**
     * RFC 6750, section 3: a 401 carries a Bearer challenge so clients can tell an expired token from other errors
     */
    protected function _challenge(string $error): void
    {
        /** @var Mage_Api2_Model_Response $response */
        $response = Mage::getSingleton('api2/response');
        $response->setHeader('WWW-Authenticate', sprintf('Bearer realm="api", error="%s"', $error), true);
    }

    protected function _getHelper(): Mage_Oauth2_Helper_Data
    {
        /** @var Mage_Oauth2_Helper_Data $helper */
        $helper = Mage::helper('oauth2');

        return $helper;
    }
}
