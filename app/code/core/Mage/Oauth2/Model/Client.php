<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * OAuth 2.0 client that obtains access tokens with the client_credentials grant
 *
 * @package    Mage_Oauth2
 *
 * @method Mage_Oauth2_Model_Resource_Client            _getResource()
 * @method null|int|string                              getAdminUserId()
 * @method string                                       getClientId()
 * @method Mage_Oauth2_Model_Resource_Client_Collection getCollection()
 * @method int|string                                   getIsActive()
 * @method string                                       getName()
 * @method Mage_Oauth2_Model_Resource_Client            getResource()
 * @method string                                       getSecretHash()
 * @method $this                                        setAdminUserId(null|int $value)
 * @method $this                                        setClientId(string $value)
 * @method $this                                        setIsActive(int $value)
 * @method $this                                        setName(string $value)
 * @method $this                                        setSecretHash(string $value)
 */
class Mage_Oauth2_Model_Client extends Mage_Core_Model_Abstract
{
    protected $_eventPrefix = 'oauth2_client';

    #[Override]
    protected function _construct()
    {
        $this->_init('oauth2/client');
    }

    public function loadByClientId(string $clientId): self
    {
        return $this->load($clientId, 'client_id');
    }

    /**
     * Replace the secret and return its plain value; only the hash is stored, so the caller must show it now
     */
    public function generateSecret(): string
    {
        $helper = $this->_getHelper();
        $secret = $helper->generateSecret();
        $this->setSecretHash($helper->hash($secret));

        return $secret;
    }

    public function verifySecret(#[SensitiveParameter] string $secret): bool
    {
        $hash = (string) $this->getSecretHash();

        return $hash !== '' && hash_equals($hash, $this->_getHelper()->hash($secret));
    }

    public function isActive(): bool
    {
        return (int) $this->getIsActive() === 1;
    }

    #[Override]
    protected function _beforeSave()
    {
        if ((int) $this->getId() === 0 && (string) $this->getClientId() === '') {
            $this->setClientId($this->_getHelper()->generateClientId());
        }

        if ((string) $this->getSecretHash() === '') {
            Mage::throwException($this->_getHelper()->__('The client has no secret.'));
        }

        if ($this->getAdminUserId() === '') {
            $this->setAdminUserId(null);
        }

        $this->setUpdatedAt(Varien_Date::now());

        return parent::_beforeSave();
    }

    /**
     * Tokens already issued stop working once the client is disabled, gets a new secret or acts as another admin
     */
    #[Override]
    protected function _afterSave()
    {
        if (!$this->isObjectNew()
            && (!$this->isActive()
                || $this->dataHasChangedFor('secret_hash')
                || $this->dataHasChangedFor('admin_user_id'))
        ) {
            $this->revokeTokens();
        }

        return parent::_afterSave();
    }

    public function revokeTokens(): int
    {
        /** @var Mage_Oauth2_Model_Resource_Token $tokenResource */
        $tokenResource = Mage::getResourceSingleton('oauth2/token');

        return $tokenResource->deleteByClient((int) $this->getId());
    }

    protected function _getHelper(): Mage_Oauth2_Helper_Data
    {
        /** @var Mage_Oauth2_Helper_Data $helper */
        $helper = Mage::helper('oauth2');

        return $helper;
    }
}
