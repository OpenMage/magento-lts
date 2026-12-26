<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * Active admin users who have a REST role, the only users a client can act as
 *
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Model_Source_AdminUser
{
    /**
     * @return array<int, string> user ID => "username (REST role)"
     */
    public function toOptionHash(): array
    {
        /** @var Mage_Admin_Model_Resource_User_Collection $users */
        $users = Mage::getResourceModel('admin/user_collection');
        $users->addFieldToFilter('main_table.is_active', 1)
            ->setOrder('main_table.username', Varien_Data_Collection::SORT_ORDER_ASC);
        $users->getSelect()
            ->join(
                ['acl_user' => $users->getTable('api2/acl_user')],
                'acl_user.admin_id = main_table.user_id',
                [],
            )
            ->join(
                ['acl_role' => $users->getTable('api2/acl_role')],
                'acl_role.entity_id = acl_user.role_id',
                ['api2_role_name' => 'acl_role.role_name'],
            );

        $options = [];
        foreach ($users as $user) {
            $options[(int) $user->getId()] = sprintf('%s (%s)', $user->getUsername(), $user->getData('api2_role_name'));
        }

        return $options;
    }

    /**
     * @return list<array{value: int|string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => Mage::helper('oauth2')->__('-- Please Select --')]];
        foreach ($this->toOptionHash() as $id => $label) {
            $options[] = ['value' => $id, 'label' => $label];
        }

        return $options;
    }
}
