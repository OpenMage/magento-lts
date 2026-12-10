<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Api2
 */

/**
 * API2 attribute controller
 *
 * @package    Mage_Api2
 */
class Mage_Api2_Adminhtml_Api2_AttributeController extends Mage_Adminhtml_Controller_Action
{
    /**
     * ACL resource
     * @see Mage_Adminhtml_Controller_Action::_isAllowed()
     */
    public const ADMIN_RESOURCE = 'system/api/rest_attributes';

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _isAllowed(): bool
    {
        $action = strtolower($this->getRequest()->getActionName());
        $aclPath = match ($action) {
            'save' => self::ADMIN_RESOURCE . '/edit',
            default => self::ADMIN_RESOURCE,
        };

        return Mage::getSingleton('admin/session')->isAllowed($aclPath);
    }

    /**
     * Controller pre-dispatch method
     *
     * @return Mage_Adminhtml_Controller_Action
     */
    #[Override]
    public function preDispatch()
    {
        $this->_setForcedFormKeyActions(['save']);
        return parent::preDispatch();
    }

    /**
     * Show user types grid
     * @return void
     */
    public function indexAction()
    {
        $this->_title($this->__('System'))
             ->_title($this->__('Web Services'))
             ->_title($this->__('REST Attributes'));

        $this->loadLayout()->_setActiveMenu('system/api/rest_attributes');

        $this->_addBreadcrumb($this->__('Web services'), $this->__('Web services'))
            ->_addBreadcrumb($this->__('REST Attributes'), $this->__('REST Attributes'))
            ->_addBreadcrumb($this->__('Attributes'), $this->__('Attributes'));

        $this->renderLayout();
    }

    /**
     * Edit role
     * @return void
     */
    public function editAction()
    {
        $this->loadLayout()
            ->_setActiveMenu('system/api/rest_attributes');

        $type = $this->getRequest()->getParam('type');

        $userTypes = Mage_Api2_Model_Auth_User::getUserTypes();
        if (!isset($userTypes[$type])) {
            $this->_getSession()->addError($this->__('User type "%s" not found.', $type));
            $this->_redirect('*/*/');
            return;
        }

        $this->_title($this->__('System'))
            ->_title($this->__('Web Services'))
            ->_title($this->__('REST ACL Attributes'));

        $title = $this->__('Edit %s ACL attribute rules', $userTypes[$type]);
        $this->_title($title);
        $this->_addBreadcrumb($title, $title);

        $this->renderLayout();
    }

    /**
     * Save role
     * @return void
     */
    public function saveAction()
    {
        $request = $this->getRequest();

        $type = $request->getParam('type');

        $userTypes = Mage_Api2_Model_Auth_User::getUserTypes();
        if (!is_string($type) || !isset($userTypes[$type])) {
            $this->_getSession()->addError(
                $this->__('User type "%s" not found.', is_string($type) ? $type : ''),
            );
            $this->_redirect('*/*/');
            return;
        }

        $session = $this->_getSession();

        try {
            /** @var Mage_Api2_Model_Acl_Global_Rule_Tree $ruleTree */
            $ruleTree = Mage::getSingleton(
                'api2/acl_global_rule_tree',
                ['type' => Mage_Api2_Model_Acl_Global_Rule_Tree::TYPE_ATTRIBUTE],
            );

            /** @var Mage_Api2_Model_Acl_Filter_Attribute_ResourcePermission $permissions */
            $permissions = Mage::getModel('api2/acl_filter_attribute_resourcePermission');
            $postResources = $this->filterPostResources(
                $ruleTree->getPostResources(),
                $permissions->setFilterValue($type)->getResourcesPermissions(),
            );

            /** @var Mage_Api2_Model_Acl_Filter_Attribute $attribute */
            $attribute = Mage::getModel('api2/acl_filter_attribute');

            $collection = $attribute->getCollection();
            $collection->addFilterByUserType($type);

            /** @var Mage_Api2_Model_Acl_Filter_Attribute $model */
            foreach ($collection as $model) {
                $model->delete();
            }

            foreach ($postResources as $resourceId => $operations) {
                if (Mage_Api2_Model_Acl_Global_Rule::RESOURCE_ALL === $resourceId) {
                    $attribute->setUserType($type)
                        ->setResourceId($resourceId)
                        ->save();
                } else {
                    foreach ($operations as $operation => $attributes) {
                        $attribute->setId(null)
                            ->isObjectNew(true);

                        $attribute->setUserType($type)
                            ->setResourceId($resourceId)
                            ->setOperation($operation)
                            ->setAllowedAttributes(implode(',', array_keys($attributes)))
                            ->save();
                    }
                }
            }

            $session->addSuccess($this->__('The attribute rules were saved.'));
        } catch (Mage_Core_Exception $mageCoreException) {
            $session->addError($mageCoreException->getMessage());
        } catch (Exception $exception) {
            $session->addException($exception, $this->__('An error occurred while saving attribute rules.'));
        }

        $this->_redirect('*/*/edit', ['type' => $type]);
    }

    /**
     * Keep only the resources, operations and attributes that the edit page offers the user type
     *
     * Stored rules then match the page: attributes it does not offer (such as admin-only product attributes for
     * guests) are not saved. The REST ACL filter also ignores attributes that are not offered, for rules saved
     * before this check.
     *
     * @param  array<array-key, mixed>                                     $postResources see Mage_Api2_Model_Acl_Global_Rule_Tree::getPostResources()
     * @param  array<array-key, mixed>                                     $permissions   see Mage_Api2_Model_Acl_Filter_Attribute_ResourcePermission::getResourcesPermissions()
     * @return array<array-key, array<array-key, array<array-key, mixed>>> resource => operation => attribute code => value,
     *                                                                     and an empty "all" resource when all are allowed
     */
    protected function filterPostResources(array $postResources, array $permissions): array
    {
        $resources = [];
        foreach ($postResources as $resourceId => $operations) {
            if (Mage_Api2_Model_Acl_Global_Rule::RESOURCE_ALL === $resourceId) {
                $resources[$resourceId] = [];
                continue;
            }

            if (!is_array($operations)) {
                continue;
            }

            foreach ($operations as $operation => $attributes) {
                $offered = $permissions[$resourceId]['operations'][$operation]['attributes'] ?? null;
                if (!is_array($offered)) {
                    continue;
                }

                if (!is_array($attributes)) {
                    continue;
                }

                $resources[$resourceId][$operation] = array_intersect_key($attributes, $offered);
            }
        }

        return $resources;
    }
}
