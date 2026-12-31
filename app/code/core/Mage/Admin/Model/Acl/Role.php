<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */
/**
 * User acl role
 *
 * @package    Mage_Admin
 *
 * @method Mage_Admin_Model_Resource_Acl_Role            _getResource()
 * @method Mage_Admin_Model_Resource_Acl_Role_Collection getCollection()
 * @method Mage_Admin_Model_Resource_Acl_Role            getResource()
 * @method Mage_Admin_Model_Resource_Acl_Role_Collection getResourceCollection()
 * @method $this                                         setParentId(int $value)
 * @method $this                                         setRoleName(string $value)
 * @method $this                                         setRoleType(string $value)
 * @method $this                                         setSortOrder(int $value)
 * @method $this                                         setTreeLevel(int $value)
 * @method $this                                         setUserId(int $value)
 */
class Mage_Admin_Model_Acl_Role extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->_init('admin/acl_role');
    }
    /**
     * @return null|int
     */
    public function getParentId()
    {
        return $this->getDataByKey('parent_id');
    }
    /**
     * @return null|string
     */
    public function getRoleName()
    {
        return $this->getDataByKey('role_name');
    }
    /**
     * @return null|string
     */
    public function getRoleType()
    {
        return $this->getDataByKey('role_type');
    }
    /**
     * @return null|int
     */
    public function getSortOrder()
    {
        return $this->getDataByKey('sort_order');
    }
    /**
     * @return null|int
     */
    public function getTreeLevel()
    {
        return $this->getDataByKey('tree_level');
    }
    /**
     * @return null|int
     */
    public function getUserId()
    {
        return $this->getDataByKey('user_id');
    }
}
