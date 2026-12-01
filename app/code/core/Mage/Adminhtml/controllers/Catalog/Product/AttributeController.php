<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Catalog product attribute controller
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Catalog_Product_AttributeController extends Mage_Adminhtml_Controller_Action
{
    protected $_entityTypeId;

    /**
     * ACL resource
     * @see Mage_Adminhtml_Controller_Action::_isAllowed()
     */
    public const ADMIN_RESOURCE = 'catalog/attributes/attributes';

    /**
     * List of tags from setting
     */
    public const XML_PATH_ALLOWED_TAGS = 'system/catalog/frontend/allowed_html_tags_list';

    /**
     * Get list of allowed text formatted as array
     *
     * @return array
     */
    protected function _getAllowedTags()
    {
        return explode(',', Mage::getStoreConfig(self::XML_PATH_ALLOWED_TAGS));
    }

    #[Override]
    public function preDispatch()
    {
        $this->_setForcedFormKeyActions('delete');
        parent::preDispatch();
        $this->_entityTypeId = Mage::getModel('eav/entity')->setType(Mage_Catalog_Model_Product::ENTITY)->getTypeId();
        return $this;
    }

    protected function _initAction()
    {
        $this->_title($this->__('Catalog'))
             ->_title($this->__('Attributes'))
             ->_title($this->__('Manage Attributes'));

        if ($this->getRequest()->getParam('popup')) {
            $this->loadLayout('popup');
        } else {
            $this->loadLayout()
                ->_setActiveMenu('catalog/attributes/attributes')
                ->_addBreadcrumb(Mage::helper('catalog')->__('Catalog'), Mage::helper('catalog')->__('Catalog'))
                ->_addBreadcrumb(
                    Mage::helper('catalog')->__('Manage Product Attributes'),
                    Mage::helper('catalog')->__('Manage Product Attributes'),
                )
            ;
        }

        return $this;
    }

    /**
     * @return void
     */
    public function indexAction()
    {
        $this->_initAction()
            ->_addContent($this->getLayout()->createBlock('adminhtml/catalog_product_attribute'))
            ->renderLayout();
    }

    /**
     * @return void
     */
    public function newAction()
    {
        $this->_forward('edit');
    }

    /**
     * @return void
     */
    public function editAction()
    {
        $id = $this->getRequest()->getParam('attribute_id');
        $model = Mage::getModel('catalog/resource_eav_attribute')
            ->setEntityTypeId($this->_entityTypeId);
        if ($id) {
            $model->load($id);

            if (!$model->getId()) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('catalog')->__('This attribute no longer exists'),
                );
                $this->_redirect('*/*/');
                return;
            }

            // entity type check
            if ($model->getEntityTypeId() != $this->_entityTypeId) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('catalog')->__('This attribute cannot be edited.'),
                );
                $this->_redirect('*/*/');
                return;
            }
        }

        // set entered data if was error when we do save
        $data = Mage::getSingleton('adminhtml/session')->getAttributeData(true);
        if (!empty($data)) {
            $model->addData($data);
        }

        Mage::register('entity_attribute', $model);

        $this->_initAction();

        $this->_title($id ? $model->getName() : $this->__('New Attribute'));

        $item = $id ? Mage::helper('catalog')->__('Edit Product Attribute')
                    : Mage::helper('catalog')->__('New Product Attribute');

        $this->_addBreadcrumb($item, $item);

        $this->getLayout()->getBlock('attribute_edit_js')
            ->setIsPopup((bool) $this->getRequest()->getParam('popup'));

        $this->renderLayout();
    }

    /**
     * @return void
     */
    public function validateAction()
    {
        $response = new Varien_Object();
        $response->setError(false);

        $attributeCode  = $this->getRequest()->getParam('attribute_code');
        $attributeId    = $this->getRequest()->getParam('attribute_id');
        $attribute = Mage::getModel('catalog/resource_eav_attribute')
            ->loadByCode($this->_entityTypeId, $attributeCode);

        if ($attribute->getId() && !$attributeId) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('catalog')->__('Attribute with the same code already exists'),
            );
            $this->_initLayoutMessages('adminhtml/session');
            $response->setError(true);
            $response->setMessage($this->getLayout()->getMessagesBlock()->getGroupedHtml());
        }

        $this->getResponse()->setBody($response->toJson());
    }

    /**
     * Filter post data
     *
     * @param  array $data
     * @return array
     */
    protected function _filterPostData($data)
    {
        if ($data) {
            /** @var Mage_Catalog_Helper_Data $helperCatalog */
            $helperCatalog = Mage::helper('catalog');
            //labels
            $data['frontend_label'] = (array) $data['frontend_label'];
            foreach ($data['frontend_label'] as & $value) {
                if ($value) {
                    $value = $helperCatalog->stripTags($value);
                }
            }

            if (!empty($data['option']) && !empty($data['option']['value']) && is_array($data['option']['value'])) {
                $allowableTags = isset($data['is_html_allowed_on_front']) && $data['is_html_allowed_on_front']
                    ? sprintf('<%s>', implode('><', $this->_getAllowedTags())) : null;
                foreach ($data['option']['value'] as $key => $values) {
                    foreach ($values as $storeId => $storeLabel) {
                        $data['option']['value'][$key][$storeId]
                            = $helperCatalog->stripTags($storeLabel, $allowableTags);
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Remove the posted keys that the form does not choose
     *
     * The attribute id comes from the save URL. The entity type and user-defined flag are set by saveAction(),
     * and the backend type and table and the model classes are derived from the input type or kept as stored
     * (Mage_Catalog_Model_Resource_Eav_Attribute::PROTECTED_PROPERTIES). The code and input type are kept: they
     * are validated for a new attribute and replaced by the stored ones on edit. The attribute set and group come
     * from the set and group parameters, which saveAction() checks.
     *
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function _removeProtectedData(array $data)
    {
        $protected = array_diff(
            Mage_Catalog_Model_Resource_Eav_Attribute::PROTECTED_PROPERTIES,
            ['attribute_code', 'frontend_input'],
        );
        $protected = [...$protected, 'attribute_group_id', 'attribute_set_id', 'entity_attribute_id'];

        return array_diff_key($data, array_flip($protected));
    }

    /**
     * Whether an attribute group belongs to the given product attribute set
     *
     * @param  mixed $setId
     * @param  mixed $groupId
     * @return bool
     */
    protected function _isProductAttributeGroup($setId, $groupId)
    {
        if (!is_numeric($setId) || !is_numeric($groupId)) {
            return false;
        }

        $group = $this->_loadAttributeGroup((int) $groupId);
        if ($group->getId() === null || (int) $group->getAttributeSetId() !== (int) $setId) {
            return false;
        }

        $set = $this->_loadAttributeSet((int) $setId);
        return $set->getId() !== null && (int) $set->getEntityTypeId() === (int) $this->_entityTypeId;
    }

    /**
     * @return Mage_Eav_Model_Entity_Attribute_Set
     */
    protected function _loadAttributeSet(int $setId)
    {
        return Mage::getModel('eav/entity_attribute_set')->load($setId);
    }

    /**
     * @return Mage_Eav_Model_Entity_Attribute_Group
     */
    protected function _loadAttributeGroup(int $groupId)
    {
        return Mage::getModel('eav/entity_attribute_group')->load($groupId);
    }

    /**
     * @return void
     */
    public function saveAction()
    {
        $data = $this->getRequest()->getPost();
        if ($data) {
            /** @var Mage_Adminhtml_Model_Session $session */
            $session = $this->_getSession();
            $data = $this->_removeProtectedData($data);

            $redirectBack   = $this->getRequest()->getParam('back', false);
            /** @var Mage_Catalog_Model_Entity_Attribute $model */
            $model = Mage::getModel('catalog/resource_eav_attribute');
            /** @var Mage_Catalog_Helper_Product $helper */
            $helper = Mage::helper('catalog/product');

            $id = $this->getRequest()->getParam('attribute_id');
            $attributeId = 0;

            //validate attribute_code
            if (isset($data['attribute_code'])) {
                /** @var Mage_Core_Helper_Validate $validator */
                $validator = Mage::helper('core/validate');
                if ($validator->validateRegex(
                    value: $data['attribute_code'],
                    pattern: '/^(?!event$)[a-z][a-z_0-9]{1,254}$/D',
                )->count() > 0) {
                    $session->addError(
                        Mage::helper('catalog')->__('Attribute code is invalid. Please use only letters (a-z), numbers (0-9) or underscore(_) in this field, first character should be a letter. Do not use "event" for an attribute code.'),
                    );
                    $this->_redirect('*/*/edit', ['attribute_id' => $id, '_current' => true]);
                    return;
                }
            }

            //validate frontend_input
            if (isset($data['frontend_input'])) {
                /** @var Mage_Eav_Model_Adminhtml_System_Config_Source_Inputtype_Validator $validatorInputType */
                $validatorInputType = Mage::getModel('eav/adminhtml_system_config_source_inputtype_validator');
                if (!$validatorInputType->isValid($data['frontend_input'])) {
                    foreach ($validatorInputType->getMessages() as $message) {
                        $session->addError($message);
                    }

                    $this->_redirect('*/*/edit', ['attribute_id' => $id, '_current' => true]);
                    return;
                }
            }

            if ($id) {
                $model->load($id);

                if (!$model->getId()) {
                    $session->addError(
                        Mage::helper('catalog')->__('This Attribute no longer exists'),
                    );
                    $this->_redirect('*/*/');
                    return;
                }

                // entity type check
                if ($model->getEntityTypeId() != $this->_entityTypeId) {
                    $session->addError(
                        Mage::helper('catalog')->__('This attribute cannot be updated.'),
                    );
                    $session->setAttributeData($data);
                    $this->_redirect('*/*/');
                    return;
                }

                $attributeId = (int) $model->getId();
                $data['backend_model'] = $model->getBackendModel();
                $data['attribute_code'] = $model->getAttributeCode();
                $data['is_user_defined'] = $model->getIsUserDefined();
                $data['frontend_input'] = $model->getFrontendInput();
            } else {
                /**
                 * @todo add to helper and specify all relations for properties
                 */
                $data['source_model'] = $helper->getAttributeSourceModelByInputType($data['frontend_input']);
                $data['backend_model'] = $helper->getAttributeBackendModelByInputType($data['frontend_input']);
            }

            if (!isset($data['is_configurable'])) {
                $data['is_configurable'] = 0;
            }

            if (!isset($data['is_filterable'])) {
                $data['is_filterable'] = 0;
            }

            if (!isset($data['is_filterable_in_search'])) {
                $data['is_filterable_in_search'] = 0;
            }

            if (!$model->getBackendType() && (is_null($model->getIsUserDefined()) || $model->getIsUserDefined() != 0)) {
                $data['backend_type'] = $model->getBackendTypeByInput($data['frontend_input']);
            }

            $defaultValueField = $model->getDefaultValueByInput($data['frontend_input']);
            if ($defaultValueField) {
                $data['default_value'] = $this->getRequest()->getParam($defaultValueField);
            }

            if (!isset($data['apply_to'])) {
                $data['apply_to'] = [];
            }

            if ($model) {
                $data['entity_type_id'] = $model->getEntityTypeId();
            }

            //filter
            $data = $this->_filterPostData($data);
            $model->addData($data);

            if (!$id) {
                $data['entity_type_id'] = $this->_entityTypeId;
                $model->setEntityTypeId($this->_entityTypeId);
                $model->setIsUserDefined(1);
            }

            // the attribute saved must be the one the save URL names, or a new one
            if ((int) $model->getId() !== $attributeId) {
                $session->addError(
                    Mage::helper('catalog')->__('This attribute cannot be updated.'),
                );
                $this->_redirect('*/*/');
                return;
            }

            $setId = $this->getRequest()->getParam('set');
            $groupId = $this->getRequest()->getParam('group');
            if ($setId && $groupId) {
                // For creating product attribute on product page we need specify attribute set and group
                if (!$this->_isProductAttributeGroup($setId, $groupId)) {
                    $session->addError(
                        Mage::helper('catalog')->__('The attribute group does not belong to a product attribute set.'),
                    );
                    $session->setAttributeData($data);
                    $this->_redirect('*/*/edit', ['attribute_id' => $id, '_current' => true]);
                    return;
                }

                $model->setAttributeSetId((int) $setId);
                $model->setAttributeGroupId((int) $groupId);
            }

            try {
                $model->save();
                $session->addSuccess(
                    Mage::helper('catalog')->__('The product attribute has been saved.'),
                );

                /**
                 * Clear translation cache because attribute labels are stored in translation
                 */
                Mage::app()->cleanCache([Mage_Core_Model_Translate::CACHE_TAG]);
                $session->setAttributeData(false);
                if ($this->getRequest()->getParam('popup')) {
                    $this->_redirect('adminhtml/catalog_product/addAttribute', [
                        'id'       => $this->getRequest()->getParam('product'),
                        'attribute' => $model->getId(),
                        '_current' => true,
                    ]);
                } elseif ($redirectBack) {
                    $this->_redirect('*/*/edit', ['attribute_id' => $model->getId(),'_current' => true]);
                } else {
                    $this->_redirect('*/*/', []);
                }

                return;
            } catch (Exception $exception) {
                $session->addError($exception->getMessage());
                $session->setAttributeData($data);
                $this->_redirect('*/*/edit', ['attribute_id' => $id, '_current' => true]);
                return;
            }
        }

        $this->_redirect('*/*/');
    }

    /**
     * @return void
     */
    public function deleteAction()
    {
        if ($id = $this->getRequest()->getParam('attribute_id')) {
            $model = Mage::getModel('catalog/resource_eav_attribute');

            // entity type check
            $model->load($id);
            if ($model->getEntityTypeId() != $this->_entityTypeId || !$model->getIsUserDefined()) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('catalog')->__('This attribute cannot be deleted.'),
                );
                $this->_redirect('*/*/');
                return;
            }

            try {
                $model->delete();
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    Mage::helper('catalog')->__('The product attribute has been deleted.'),
                );
                $this->_redirect('*/*/');
                return;
            } catch (Exception $exception) {
                Mage::getSingleton('adminhtml/session')->addError($exception->getMessage());
                $this->_redirect('*/*/edit', ['attribute_id' => $this->getRequest()->getParam('attribute_id')]);
                return;
            }
        }

        Mage::getSingleton('adminhtml/session')->addError(
            Mage::helper('catalog')->__('Unable to find an attribute to delete.'),
        );
        $this->_redirect('*/*/');
    }
}
