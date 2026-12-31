<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Api
 */
/**
 * @package    Mage_Api
 *
 * @method Mage_Api_Model_Resource_Rules            _getResource()
 * @method Mage_Api_Model_Resource_Rules            getResource()
 * @method Mage_Api_Model_Resource_Rules_Collection getResourceCollection()
 * @method $this                                    setAssertId(int $value)
 * @method $this                                    setPermission(string $value)
 * @method $this                                    setPrivileges(string $value)
 * @method $this                                    setResourceId(string $value)
 * @method $this                                    setRoleId(int $value)
 * @method $this                                    setRoleType(string $value)
 */
class Mage_Api_Model_Rules extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('api/rules');
    }

    /**
     * @return $this
     */
    public function update()
    {
        $this->getResource()->update($this);
        return $this;
    }

    /**
     * @return Mage_Api_Model_Resource_Permissions_Collection
     */
    #[Override]
    public function getCollection()
    {
        return Mage::getResourceModel('api/permissions_collection');
    }

    /**
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function saveRel()
    {
        $this->getResource()->saveRel($this);
        return $this;
    }
    /**
     * @return null|int
     */
    public function getAssertId()
    {
        return $this->getDataByKey('assert_id');
    }
    /**
     * @return null|string
     */
    public function getPermission()
    {
        return $this->getDataByKey('permission');
    }
    /**
     * @return null|string
     */
    public function getPrivileges()
    {
        return $this->getDataByKey('privileges');
    }
    /**
     * @return null|string
     */
    public function getResourceId()
    {
        return $this->getDataByKey('resource_id');
    }
    /**
     * @return null|int
     */
    public function getRoleId()
    {
        return $this->getDataByKey('role_id');
    }
    /**
     * @return null|string
     */
    public function getRoleType()
    {
        return $this->getDataByKey('role_type');
    }
}
