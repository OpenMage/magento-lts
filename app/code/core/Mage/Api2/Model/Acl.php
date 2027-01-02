<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Api2
 */

/**
 * API User ACL model
 *
 * @package    Mage_Api2
 */
class Mage_Api2_Model_Acl extends Zend_Acl
{
    /**
     * REST ACL roles collection
     *
     * @var Mage_Api2_Model_Resource_Acl_Global_Role_Collection
     */
    protected $_rolesCollection;

    /**
     * API2 config model instance
     *
     * @var Mage_Api2_Model_Config
     */
    protected $_config;

    /**
     * Resource type of request
     *
     * @var string
     */
    protected $_resourceType;

    /**
     * Operation of request
     *
     * @var string
     */
    protected $_operation;

    /**
     * @param array $options
     */
    public function __construct($options)
    {
        if (!isset($options['resource_type']) || empty($options['resource_type'])) {
            throw new Exception("Passed parameter 'resource_type' is wrong.");
        }

        if (!isset($options['operation']) || empty($options['operation'])) {
            throw new Exception("Passed parameter 'operation' is wrong.");
        }

        $this->_resourceType = $options['resource_type'];
        $this->_operation = $options['operation'];

        $this->_setResources();
        $this->_setRoles();
        $this->_setRules();
    }

    /**
     * Retrieve REST ACL roles collection
     *
     * @return Mage_Api2_Model_Resource_Acl_Global_Role_Collection
     */
    protected function _getRolesCollection()
    {
        if ($this->_rolesCollection === null) {
            $this->_rolesCollection = Mage::getResourceModel('api2/acl_global_role_collection');
        }

        return $this->_rolesCollection;
    }

    /**
     * Retrieve API2 config model instance
     *
     * @return Mage_Api2_Model_Config
     */
    protected function _getConfig()
    {
        if ($this->_config === null) {
            $this->_config = Mage::getModel('api2/config');
        }

        return $this->_config;
    }

    /**
     * Retrieve resources types and set into ACL
     *
     * @return $this
     */
    protected function _setResources()
    {
        foreach ($this->_getConfig()->getResourcesTypes() as $type) {
            $this->addResource($type);
        }

        return $this;
    }

    /**
     * Retrieve roles from DB and set into ACL
     *
     * @return $this
     */
    protected function _setRoles()
    {
        /** @var Mage_Api2_Model_Acl_Global_Role $role */
        foreach ($this->_getRolesCollection() as $role) {
            $this->addRole($role->getId());
        }

        return $this;
    }

    /**
     * Retrieve rules data from DB and inject it into ACL
     *
     * @return $this
     */
    protected function _setRules()
    {
        /** @var Mage_Api2_Model_Resource_Acl_Global_Rule_Collection $rulesCollection */
        $rulesCollection = Mage::getResourceModel('api2/acl_global_rule_collection');

        /** @var Mage_Api2_Model_Acl_Global_Rule $rule */
        foreach ($rulesCollection as $rule) {
            if (Mage_Api2_Model_Acl_Global_Rule::RESOURCE_ALL === $rule->getResourceId()) {
                if (in_array($rule->getRoleId(), Mage_Api2_Model_Acl_Global_Role::getSystemRoles())) {
                    /** @var Mage_Api2_Model_Acl_Global_Role $role */
                    $role = $this->_getRolesCollection()->getItemById($rule->getRoleId());
                    $privileges = $this->_getConfig()->getResourceUserPrivileges(
                        $this->_resourceType,
                        $role->getConfigNodeName(),
                    );

                    if (!array_key_exists($this->_operation, $privileges)) {
                        continue;
                    }
                }

                $this->allow($rule->getRoleId());
            } elseif ($this->isRuleOffered($rule)) {
                $this->allow($rule->getRoleId(), $rule->getResourceId(), $rule->getPrivilege());
            }
        }

        return $this;
    }

    /**
     * Check that a rule of the Guest or Customer role grants a privilege that api2.xml gives that user type
     *
     * The REST Roles page offers these roles only those privileges, so a stored rule outside them is ignored, as
     * the "all resources" rule above already is. Admin roles are not limited by api2.xml.
     */
    protected function isRuleOffered(Mage_Api2_Model_Acl_Global_Rule $rule): bool
    {
        if (!in_array((int) $rule->getRoleId(), Mage_Api2_Model_Acl_Global_Role::getSystemRoles(), true)) {
            return true;
        }

        /** @var Mage_Api2_Model_Acl_Global_Role $role */
        $role = $this->_getRolesCollection()->getItemById($rule->getRoleId());
        $privileges = $this->_getConfig()->getResourceUserPrivileges(
            (string) $rule->getResourceId(),
            $role->getConfigNodeName(),
        );

        return (bool) ($privileges[(string) $rule->getPrivilege()] ?? false);
    }

    /**
     * Adds a Role having an identifier unique to the registry
     * OVERRIDE to allow numeric roles identifiers
     *
     * @param  int                                  $roleId  Role identifier
     * @param  array|string|Zend_Acl_Role_Interface $parents
     * @return Zend_Acl                             Provides a fluent interface
     */
    #[Override]
    public function addRole($roleId, $parents = null)
    {
        if (!is_numeric($roleId)) {
            throw new Exception('Invalid role identifier');
        }

        return parent::addRole((string) $roleId);
    }
}
