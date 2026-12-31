<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */
/**
 * Admin Roles Model
 *
 * @package    Mage_Admin
 *
 * @method Mage_Admin_Model_Resource_Roles            _getResource()
 * @method Mage_Admin_Model_Resource_Roles_Collection getCollection()
 * @method Mage_Admin_Model_Resource_Roles            getResource()
 * @method Mage_Admin_Model_Resource_Roles_Collection getResourceCollection()
 * @method $this                                      setParentId(int $value)
 * @method $this                                      setRoleName(string $value)
 * @method $this                                      setRoleType(string $value)
 * @method $this                                      setSortOrder(int $value)
 * @method $this                                      setTreeLevel(int $value)
 * @method $this                                      setUserId(int $value)
 */
class Mage_Admin_Model_Roles extends Mage_Core_Model_Abstract
{
    /**
     * @var string
     */
    protected $_eventPrefix = 'admin_roles';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('admin/roles');
    }

    /**
     * Retrieve users collection
     *
     * @return Mage_Admin_Model_Resource_Roles_User_Collection
     */
    public function getUsersCollection()
    {
        return Mage::getResourceModel('admin/roles_user_collection');
    }

    /**
     * Return tree of acl resources
     *
     * @return false|Varien_Simplexml_Element
     */
    public function getResourcesTree()
    {
        return $this->_buildResourcesArray(null, null, null, null, true);
    }

    /**
     * Return list of acl resources
     *
     * @return array
     */
    public function getResourcesList()
    {
        return $this->_buildResourcesArray();
    }

    /**
     * Return list of acl resources in 2D format
     *
     * @return array
     */
    public function getResourcesList2D()
    {
        return $this->_buildResourcesArray(null, null, null, true);
    }

    /**
     * Return users for role
     *
     * @return string[]
     * @throws Mage_Core_Exception
     */
    public function getRoleUsers()
    {
        return $this->getResource()->getRoleUsers($this);
    }

    /**
     * Build resources array process
     *
     * @param  null|string                                                  $parentName
     * @param  null|int                                                     $level
     * @param  null|mixed                                                   $represent2Darray
     * @param  bool                                                         $rawNodes
     * @param  string                                                       $module
     * @return ($rawNodes is true ? false|Varien_Simplexml_Element : array)
     */
    protected function _buildResourcesArray(
        ?Varien_Simplexml_Element $resource = null,
        $parentName = null,
        $level = 0,
        $represent2Darray = null,
        $rawNodes = false,
        $module = 'adminhtml'
    ) {
        static $result;
        if (is_null($resource)) {
            $resource = Mage::getSingleton('admin/config')->getAdminhtmlConfig()->getNode('acl/resources');
            $resourceName = null;
            $level = -1;
        } else {
            $resourceName = $parentName;
            if ($resource->hasChildren() && $resource->getName() !== 'children') {
                $resourceName = (is_null($parentName) ? '' : $parentName . '/') . $resource->getName();

                //assigning module for its' children nodes
                if ($resource->getAttribute('module')) {
                    $module = (string) $resource->getAttribute('module');
                }

                if ($rawNodes) {
                    $resource->addAttribute('aclpath', $resourceName);
                    $resource->addAttribute('module_c', $module);
                }

                if (is_null($represent2Darray)) {
                    $result[$resourceName]['name']  = Mage::helper($module)->__((string) $resource->title); /** @phpstan-ignore offsetAssign.dimType */
                    $result[$resourceName]['level'] = $level;
                } else {
                    $result[] = $resourceName;
                }
            }
        }

        //check children and run recursion if they exists
        $children = $resource->children();
        foreach ($children as $key => $child) {
            if ((string) $child->disabled === '1') {
                $resource->{$key} = null;
                continue;
            }

            $this->_buildResourcesArray($child, $resourceName, $level + 1, $represent2Darray, $rawNodes, $module);
        }

        if ($rawNodes) {
            return $resource;
        }

        return $result ?? [];
    }
    /**
     * @return null|string
     */
    public function getName()
    {
        return $this->getDataByKey('name');
    }
    /**
     * @return null|int
     */
    public function getParentId()
    {
        return $this->getDataByKey('parent_id');
    }
    /**
     * @return null|int
     */
    public function getPid()
    {
        return $this->getDataByKey('pid');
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
