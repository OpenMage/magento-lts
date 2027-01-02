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
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Model_Observer
{
    /**
     * Revoke the access tokens of an admin user who was deactivated or got a new password
     *
     * Deleting the admin user removes its tokens through the foreign key.
     */
    public function revokeTokensOfChangedAdmin(Varien_Event_Observer $observer): void
    {
        $user = $observer->getEvent()->getObject();
        if (!$user instanceof Mage_Admin_Model_User
            || (int) $user->getId() === 0
            || $user->isObjectNew()
        ) {
            return;
        }

        $deactivated = $user->getIsActive() !== null && (int) $user->getIsActive() !== 1;
        if (!$deactivated && !$user->dataHasChangedFor('password')) {
            return;
        }

        $this->_getTokenResource()->deleteByAdminUser((int) $user->getId());
    }

    /**
     * Cron job: drop expired access tokens
     */
    public function cleanExpiredTokens(): void
    {
        $this->_getTokenResource()->deleteExpired(Carbon::now()->getTimestamp());
    }

    protected function _getTokenResource(): Mage_Oauth2_Model_Resource_Token
    {
        /** @var Mage_Oauth2_Model_Resource_Token $resource */
        $resource = Mage::getResourceSingleton('oauth2/token');

        return $resource;
    }
}
