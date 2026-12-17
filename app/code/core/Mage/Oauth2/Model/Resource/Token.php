<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Model_Resource_Token extends Mage_Core_Model_Resource_Db_Abstract
{
    #[Override]
    protected function _construct()
    {
        $this->_init('oauth2/token', 'entity_id');
    }

    /**
     * Admin user ID of an unexpired token whose client is active and still acts as that admin, who still has a REST role
     */
    public function getAdminUserIdByTokenHash(string $tokenHash, int $now): ?int
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from(['token' => $this->getMainTable()], ['admin_user_id'])
            ->join(
                ['client' => $this->getTable('oauth2/client')],
                'client.entity_id = token.client_entity_id AND client.admin_user_id = token.admin_user_id',
                [],
            )
            // Without a REST role Mage_Api2_Model_Auth_User_Admin::getRole() fails with a 500 instead of a 401
            ->join(
                ['acl_user' => $this->getTable('api2/acl_user')],
                'acl_user.admin_id = token.admin_user_id',
                [],
            )
            ->where('token.token_hash = ?', $tokenHash)
            ->where('token.expires_at > ?', $now)
            ->where('client.is_active = ?', 1);

        $adminUserId = $adapter->fetchOne($select);

        return $adminUserId === false ? null : (int) $adminUserId;
    }

    public function deleteByClient(int $clientEntityId): int
    {
        return $this->_getWriteAdapter()->delete(
            $this->getMainTable(),
            ['client_entity_id = ?' => $clientEntityId],
        );
    }

    public function deleteByAdminUser(int $adminUserId): int
    {
        return $this->_getWriteAdapter()->delete(
            $this->getMainTable(),
            ['admin_user_id = ?' => $adminUserId],
        );
    }

    public function deleteExpired(int $now): int
    {
        return $this->_getWriteAdapter()->delete(
            $this->getMainTable(),
            ['expires_at <= ?' => $now],
        );
    }
}
