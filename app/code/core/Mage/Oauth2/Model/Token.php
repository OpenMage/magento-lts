<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * OAuth 2.0 access token; only the SHA-256 hash of the bearer value is stored
 *
 * @package    Mage_Oauth2
 *
 * @method Mage_Oauth2_Model_Resource_Token            _getResource()
 * @method int|string                                  getAdminUserId()
 * @method int|string                                  getClientEntityId()
 * @method Mage_Oauth2_Model_Resource_Token_Collection getCollection()
 * @method int|string                                  getExpiresAt()
 * @method Mage_Oauth2_Model_Resource_Token            getResource()
 * @method string                                      getTokenHash()
 * @method $this                                       setAdminUserId(int $value)
 * @method $this                                       setClientEntityId(int $value)
 * @method $this                                       setExpiresAt(int $value)
 * @method $this                                       setTokenHash(string $value)
 */
class Mage_Oauth2_Model_Token extends Mage_Core_Model_Abstract
{
    protected $_eventPrefix = 'oauth2_token';

    #[Override]
    protected function _construct()
    {
        $this->_init('oauth2/token');
    }
}
