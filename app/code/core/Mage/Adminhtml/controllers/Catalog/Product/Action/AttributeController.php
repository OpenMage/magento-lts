<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml catalog product action attribute update controller
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Catalog_Product_Action_AttributeController extends Mage_Adminhtml_Controller_Action
{
    /**
     * ACL resource
     * @see Mage_Adminhtml_Controller_Action::_isAllowed()
     */
    public const ADMIN_RESOURCE = 'catalog/update_attributes';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        // Define module dependent translate
        $this->setUsedModuleName('Mage_Catalog');
    }

    /**
     * @return void
     */
    public function editAction()
    {
        if (!$this->_validateProducts()) {
            return;
        }

        $this->loadLayout();
        $this->renderLayout();
    }

    /**
     * Update product attributes
     * @return void
     */
    public function saveAction()
    {
        if (!$this->_validateProducts()) {
            return;
        }

        /* Collect Data */
        $inventoryData      = $this->getRequest()->getParam('inventory', []);
        $attributesData     = $this->getRequest()->getParam('attributes', []);
        $websiteRemoveData  = $this->getRequest()->getParam('remove_website_ids', []);
        $websiteAddData     = $this->getRequest()->getParam('add_website_ids', []);
        $attributeName      = '';

        /* Prepare inventory data item options (use config settings) */
        foreach (Mage::helper('cataloginventory')->getConfigItemOptions() as $option) {
            if (isset($inventoryData[$option]) && !isset($inventoryData['use_config_' . $option])) {
                $inventoryData['use_config_' . $option] = 0;
            }
        }

        try {
            if ($attributesData) {
                $dateFormat = Mage::app()->getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
                $storeId    = $this->_getHelper()->getSelectedStoreId();
                $data       = new Varien_Object();

                foreach ($attributesData as $attributeCode => $value) {
                    $attribute = Mage::getSingleton('eav/config')
                        ->getAttribute(Mage_Catalog_Model_Product::ENTITY, $attributeCode);
                    if (!$attribute->getAttributeId()) {
                        unset($attributesData[$attributeCode]);
                        continue;
                    }

                    $data->setData($attributeCode, $value);
                    $attributeName = $attribute->getFrontendLabel();
                    $attribute->getBackend()->validate($data);
                    if ($attribute->getBackendType() == 'datetime') {
                        if (!empty($value)) {
                            $filterInput    = new Zend_Filter_LocalizedToNormalized([
                                'date_format' => $dateFormat,
                            ]);
                            $filterInternal = new Zend_Filter_NormalizedToLocalized([
                                'date_format' => Varien_Date::DATE_INTERNAL_FORMAT,
                            ]);
                            $value = $filterInternal->filter($filterInput->filter($value));
                        } else {
                            $value = null;
                        }

                        $attributesData[$attributeCode] = $value;
                    } elseif ($attribute->getFrontendInput() == 'multiselect') {
                        // Check if 'Change' checkbox has been checked by admin for this attribute
                        $isChanged = (bool) $this->getRequest()->getPost($attributeCode . '_checkbox');
                        if (!$isChanged) {
                            unset($attributesData[$attributeCode]);
                            continue;
                        }

                        if (is_array($value)) {
                            $value = implode(',', $value);
                        }

                        $attributesData[$attributeCode] = $value;
                    }
                }

                Mage::getSingleton('catalog/product_action')
                    ->updateAttributes($this->_getHelper()->getProductIds(), $attributesData, $storeId);
            }

            if ($inventoryData) {
                /** @var Mage_CatalogInventory_Model_Stock_Item $stockItem */
                $stockItem = Mage::getModel('cataloginventory/stock_item');
                $stockItem->setProcessIndexEvents(false);
                $stockItemSaved = false;
                $changedProductIds = [];

                foreach ($this->_getHelper()->getProductIds() as $productId) {
                    $stockItem->setData([]);
                    $stockItem->loadByProduct($productId)
                        ->setProductId($productId);

                    $stockDataChanged = false;
                    foreach ($inventoryData as $key => $val) {
                        $stockItem->setDataUsingMethod($key, $val);
                        if ($stockItem->dataHasChangedFor($key)) {
                            $stockDataChanged = true;
                        }
                    }

                    if ($stockDataChanged) {
                        $stockItem->save();
                        $stockItemSaved = true;
                        $changedProductIds[] = $productId;
                    }
                }

                if ($stockItemSaved) {
                    Mage::getSingleton('index/indexer')->indexEvents(
                        Mage_CatalogInventory_Model_Stock_Item::ENTITY,
                        Mage_Index_Model_Event::TYPE_SAVE,
                    );

                    Mage::dispatchEvent('catalog_product_stock_item_mass_change', [
                        'products' => $changedProductIds,
                    ]);
                }
            }

            if ($websiteAddData || $websiteRemoveData) {
                /** @var Mage_Catalog_Model_Product_Action $actionModel */
                $actionModel = Mage::getSingleton('catalog/product_action');
                $productIds  = $this->_getHelper()->getProductIds();

                if ($websiteRemoveData) {
                    $actionModel->updateWebsites($productIds, $websiteRemoveData, 'remove');
                }

                if ($websiteAddData) {
                    $actionModel->updateWebsites($productIds, $websiteAddData, 'add');
                }

                Mage::dispatchEvent('catalog_product_to_website_change', [
                    'products' => $productIds,
                ]);

                $notice = Mage::getConfig()->getNode('adminhtml/messages/website_chnaged_indexers/label');
                if ($notice) {
                    $this->_getSession()->addNotice($this->__((string) $notice, $this->getUrl('adminhtml/process/list')));
                }
            }

            $this->_getSession()->addSuccess(
                $this->__('Total of %d record(s) were updated', count($this->_getHelper()->getProductIds())),
            );
        } catch (Mage_Eav_Model_Entity_Attribute_Exception $mageEavModelEntityAttributeException) {
            $this->_getSession()->addError($attributeName . ': ' . $mageEavModelEntityAttributeException->getMessage());
        } catch (Mage_Core_Exception $mageCoreException) {
            $this->_getSession()->addError($mageCoreException->getMessage());
        } catch (Throwable $throwable) {
            Mage::logException($throwable);
            $this->_getSession()->addError($this->__('An error occurred while updating the product(s) attributes.'));
        }

        $this->_redirect('*/catalog_product/', ['store' => $this->_getHelper()->getSelectedStoreId()]);
    }

    /**
     * Validate selection of products for massupdate
     *
     * @return bool
     */
    protected function _validateProducts()
    {
        $error = false;
        $productIds = $this->_getHelper()->getProductIds();
        if (!is_array($productIds)) {
            $error = $this->__('Please select products for attributes update');
        } elseif (!Mage::getModel('catalog/product')->isProductsHasSku($productIds)) {
            $error = $this->__('Some of the processed products have no SKU value defined. Please fill it prior to performing operations on these products.');
        }

        if ($error) {
            $this->_getSession()->addError($error);
            $this->_redirect('*/catalog_product/', ['_current' => true]);
        }

        return !$error;
    }

    /**
     * Retrieve data manipulation helper
     *
     * @return Mage_Adminhtml_Helper_Catalog_Product_Edit_Action_Attribute
     */
    #[Override]
    protected function _getHelper()
    {
        return Mage::helper('adminhtml/catalog_product_edit_action_attribute');
    }

    /**
     * Attributes validation action
     * @return void
     */
    public function validateAction()
    {
        $response = new Varien_Object();
        $response->setError(false);

        $attributesData = $this->getRequest()->getParam('attributes', []);
        $data = new Varien_Object();

        try {
            if ($attributesData) {
                foreach ($attributesData as $attributeCode => $value) {
                    $attribute = Mage::getSingleton('eav/config')
                        ->getAttribute('catalog_product', $attributeCode);
                    if (!$attribute->getAttributeId()) {
                        unset($attributesData[$attributeCode]);
                        continue;
                    }

                    $data->setData($attributeCode, $value);
                    $attribute->getBackend()->validate($data);
                }
            }
        } catch (Mage_Eav_Model_Entity_Attribute_Exception $mageEavModelEntityAttributeException) {
            $response->setError(true);
            $response->setAttribute($mageEavModelEntityAttributeException->getAttributeCode());
            // varienForm inserts the message as HTML; purify it like session messages.
            $response->setMessage(Mage::getSingleton('core/purifier_message')->purify($mageEavModelEntityAttributeException->getMessage()));
        } catch (Mage_Core_Exception $mageCoreException) {
            $response->setError(true);
            $response->setMessage(Mage::getSingleton('core/purifier_message')->purify($mageCoreException->getMessage()));
        } catch (Exception $exception) {
            $this->_getSession()->addException($exception, $this->__('An error occurred while updating the product(s) attributes.'));
            $this->_initLayoutMessages('adminhtml/session');
            $response->setError(true);
            $response->setMessage($this->getLayout()->getMessagesBlock()->getGroupedHtml());
        }

        $this->getResponse()->setBody($response->toJson());
    }
}
