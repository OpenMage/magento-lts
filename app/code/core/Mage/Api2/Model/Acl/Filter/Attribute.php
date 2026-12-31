<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Api2
 */
/**
 * API2 filter ACL attribute model
 *
 * @package    Mage_Api2
 *
 * @method Mage_Api2_Model_Resource_Acl_Filter_Attribute            _getResource()
 * @method Mage_Api2_Model_Resource_Acl_Filter_Attribute_Collection getCollection()
 * @method Mage_Api2_Model_Resource_Acl_Filter_Attribute            getResource()
 * @method Mage_Api2_Model_Resource_Acl_Filter_Attribute_Collection getResourceCollection()
 * @method $this                                                    setAllowedAttributes() setAllowedAttributes(string $attributes)
 * @method $this                                                    setOperation() setOperation(string $operation)
 * @method $this                                                    setResourceId() setResourceId(string $resource)
 * @method $this                                                    setUserType() setUserType(string $type)
 */
class Mage_Api2_Model_Acl_Filter_Attribute extends Mage_Core_Model_Abstract
{
    /**
     * Permissions model
     *
     * @var Mage_Api2_Model_Acl_Filter_Attribute_ResourcePermission
     */
    protected $_permissionModel;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('api2/acl_filter_attribute');
    }

    /**
     * Get pairs resources-permissions for current attribute
     *
     * @return Mage_Api2_Model_Acl_Filter_Attribute_ResourcePermission
     */
    public function getPermissionModel()
    {
        if ($this->_permissionModel == null) {
            $this->_permissionModel = Mage::getModel('api2/acl_filter_attribute_resourcePermission');
        }

        return $this->_permissionModel;
    }
    /**
     * @return null|string
     */
    public function getAllowedAttributes()
    {
        return $this->getDataByKey('allowed_attributes');
    }
    /**
     * @return null|string
     */
    public function getOperation()
    {
        return $this->getDataByKey('operation');
    }
    /**
     * @return null|string
     */
    public function getResourceId()
    {
        return $this->getDataByKey('resource_id');
    }
    /**
     * @return null|string
     */
    public function getUserType()
    {
        return $this->getDataByKey('user_type');
    }
}
