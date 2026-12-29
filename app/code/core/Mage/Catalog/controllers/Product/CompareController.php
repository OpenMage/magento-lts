<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Catalog compare controller
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Product_CompareController extends Mage_Core_Controller_Front_Action
{
    /**
     * Action list where need check enabled cookie
     *
     * @var array
     */
    protected $_cookieCheckActions = ['add'];

    /**
     * Customer id
     *
     * @var null|int
     */
    protected $_customerId = null;

    /**
     * Show the comparison list
     *
     * Products listed in the "items" parameter are added to the list only with the form key, which
     * Mage_Catalog_Helper_Product_Compare::getListUrl() puts in the URL.
     *
     * @return void
     */
    public function indexAction()
    {
        $items = $this->getRequest()->getParam('items');

        if ($beforeUrl = $this->getRequest()->getParam(self::PARAM_NAME_URL_ENCODED)) {
            Mage::getSingleton('catalog/session')
                ->setBeforeCompareUrl(Mage::helper('core')->urlDecodeAndEscape($beforeUrl));
        }

        if ($items) {
            if ($this->_validateFormKey()) {
                $items = explode(',', $items);
                $list = Mage::getSingleton('catalog/product_compare_list');
                $list->addProducts($items);
            }

            $this->_redirect('*/*/*');
            return;
        }

        $this->loadLayout();
        $this->renderLayout();
    }

    /**
     * Add item to compare list
     * @return void
     */
    public function addAction()
    {
        if (!$this->_validateFormKey()) {
            $this->_redirectReferer();
            return;
        }

        $productId = (int) $this->getRequest()->getParam('product');
        if ($this->isProductAvailable($productId)
            && (Mage::getSingleton('log/visitor')->getId() || Mage::getSingleton('customer/session')->isLoggedIn())
        ) {
            $product = Mage::getModel('catalog/product')
                ->setStoreId(Mage::app()->getStore()->getId())
                ->load($productId);

            if ($product->getId()/* && !$product->isSuper()*/) {
                Mage::getSingleton('catalog/product_compare_list')->addProduct($product);
                Mage::getSingleton('catalog/session')->addSuccess(
                    $this->__('The product %s has been added to comparison list.', Mage::helper('core')->escapeHtml($product->getName())),
                );
                Mage::dispatchEvent('catalog_product_compare_add_product', ['product' => $product]);
            }

            Mage::helper('catalog/product_compare')->calculate();
        }

        $this->_redirectReferer();
    }

    /**
     * Remove item from compare list
     *
     * Requires the form key, which Mage_Catalog_Helper_Product_Compare::getRemoveUrl() puts in the URL.
     *
     * @return void
     */
    public function removeAction()
    {
        if (!$this->_validateFormKey()) {
            Mage::getSingleton('catalog/session')->addError(
                Mage::helper('core')->__('Invalid form key. Please refresh the page.'),
            );
            if (!(bool) $this->getRequest()->getParam('isAjax', false)) {
                $this->_redirectReferer();
            }

            return;
        }

        $productId = (int) $this->getRequest()->getParam('product');
        if ($this->isProductAvailable($productId)) {
            $product = Mage::getModel('catalog/product')
                ->setStoreId(Mage::app()->getStore()->getId())
                ->load($productId);

            if ($product->getId()) {
                /** @var Mage_Catalog_Model_Product_Compare_Item $item */
                $item = Mage::getModel('catalog/product_compare_item');
                if (Mage::getSingleton('customer/session')->isLoggedIn()) {
                    $item->addCustomerData(Mage::getSingleton('customer/session')->getCustomer());
                } elseif ($this->_customerId) {
                    $item->addCustomerData(
                        Mage::getModel('customer/customer')->load($this->_customerId),
                    );
                } else {
                    $item->addVisitorId(Mage::getSingleton('log/visitor')->getId());
                }

                $item->loadByProduct($product);

                if ($item->getId()) {
                    $item->delete();
                    Mage::getSingleton('catalog/session')->addSuccess(
                        $this->__('The product %s has been removed from comparison list.', $product->getName()),
                    );
                    Mage::dispatchEvent('catalog_product_compare_remove_product', ['product' => $item]);
                    Mage::helper('catalog/product_compare')->calculate();
                }
            }
        }

        if (!$this->getRequest()->getParam('isAjax', false)) {
            $this->_redirectReferer();
        }
    }

    /**
     * Remove all items from comparison list
     *
     * Requires the form key, which Mage_Catalog_Helper_Product_Compare::getClearListUrl() puts in the URL.
     *
     * @return void
     */
    public function clearAction()
    {
        if (!$this->_validateFormKey()) {
            Mage::getSingleton('catalog/session')->addError(
                $this->__('An error occurred while clearing comparison list.'),
            );
            $this->_redirectReferer();
            return;
        }

        $items = Mage::getResourceModel('catalog/product_compare_item_collection');

        if (Mage::getSingleton('customer/session')->isLoggedIn()) {
            $items->setCustomerId(Mage::getSingleton('customer/session')->getCustomerId());
        } elseif ($this->_customerId) {
            $items->setCustomerId($this->_customerId);
        } else {
            $items->setVisitorId(Mage::getSingleton('log/visitor')->getId());
        }

        /** @var Mage_Catalog_Model_Session $session */
        $session = Mage::getSingleton('catalog/session');

        try {
            $items->clear();
            $session->addSuccess($this->__('The comparison list was cleared.'));
            Mage::helper('catalog/product_compare')->calculate();
        } catch (Mage_Core_Exception $mageCoreException) {
            $session->addError($mageCoreException->getMessage());
        } catch (Exception $exception) {
            $session->addException($exception, $this->__('An error occurred while clearing comparison list.'));
        }

        $this->_redirectReferer();
    }

    /**
     * Setter for customer id
     *
     * @param  int   $id
     * @return $this
     */
    public function setCustomerId($id)
    {
        $this->_customerId = $id;
        return $this;
    }

    /**
     * Check if product is available
     *
     * @param  int  $productId
     * @return bool
     */
    public function isProductAvailable($productId)
    {
        return Mage::getModel('catalog/product')->load($productId)->isAvailable();
    }
}
