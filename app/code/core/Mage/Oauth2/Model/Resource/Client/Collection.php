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
 *
 * @extends Mage_Core_Model_Resource_Db_Collection_Abstract<Mage_Oauth2_Model_Client>
 */
class Mage_Oauth2_Model_Resource_Client_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    #[Override]
    protected function _construct()
    {
        $this->_init('oauth2/client');
    }

    /**
     * Add the username of the admin user each client acts as
     *
     * @return $this
     */
    public function joinAdminUsername(): self
    {
        $this->getSelect()->joinLeft(
            ['admin_user' => $this->getTable('admin/user')],
            'admin_user.user_id = main_table.admin_user_id',
            ['admin_username' => 'admin_user.username'],
        );

        return $this;
    }
}
