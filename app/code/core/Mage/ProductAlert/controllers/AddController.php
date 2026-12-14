<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ProductAlert
 */

/**
 * ProductAlert controller
 *
 * @package    Mage_ProductAlert
 */
class Mage_ProductAlert_AddController extends Mage_Core_Controller_Front_Action
{
    /**
     * @return $this
     */
    #[Override]
    public function preDispatch()
    {
        parent::preDispatch();

        if (!Mage::getSingleton('customer/session')->authenticate($this)) {
            $this->setFlag('', 'no-dispatch', true);
            if (!Mage::getSingleton('customer/session')->getBeforeUrl()) {
                Mage::getSingleton('customer/session')->setBeforeUrl($this->_getRefererUrl());
            }
        }

        return $this;
    }

    /**
     * Add product price alert subscription
     *
     * Requires the form key, which Mage_ProductAlert_Helper_Data::getSaveUrl() puts in the URL.
     *
     * @return void
     */
    public function priceAction()
    {
        $session = Mage::getSingleton('catalog/session');
        if (!$this->_validateFormKey()) {
            $session->addError($this->__('Unable to update the alert subscription.'));
            $this->_redirectReferer();
            return;
        }

        $backUrl    = $this->getRequest()->getParam(Mage_Core_Controller_Front_Action::PARAM_NAME_URL_ENCODED);
        $productId  = (int) $this->getRequest()->getParam('product_id');
        if (!$backUrl || !$productId) {
            $this->_redirect('/');
            return;
        }

        /** @var Mage_Catalog_Model_Product $product */
        $product = Mage::getModel('catalog/product')->load($productId);
        if (!$product->getId()) {
            $session->addError($this->__('Not enough parameters.'));
            if ($this->_isUrlInternal($backUrl)) {
                $this->_redirectUrl($backUrl);
            } else {
                $this->_redirect('/');
            }

            return;
        }

        try {
            $model  = Mage::getModel('productalert/price')
                ->setCustomerId(Mage::getSingleton('customer/session')->getId())
                ->setProductId($product->getId())
                ->setPrice($product->getFinalPrice())
                ->setWebsiteId(Mage::app()->getStore()->getWebsiteId());
            $model->save();
            $session->addSuccess($this->__('The alert subscription has been saved.'));
        } catch (Exception $exception) {
            $session->addException($exception, $this->__('Unable to update the alert subscription.'));
        }

        $this->_redirectReferer();
    }

    /**
     * Add product stock alert subscription
     *
     * Requires the form key, which Mage_ProductAlert_Helper_Data::getSaveUrl() puts in the URL.
     *
     * @return void
     */
    public function stockAction()
    {
        /** @var Mage_Catalog_Model_Session $session */
        $session = Mage::getSingleton('catalog/session');
        if (!$this->_validateFormKey()) {
            $session->addError($this->__('Unable to update the alert subscription.'));
            $this->_redirectReferer();
            return;
        }

        $backUrl    = $this->getRequest()->getParam(Mage_Core_Controller_Front_Action::PARAM_NAME_URL_ENCODED);
        $productId  = (int) $this->getRequest()->getParam('product_id');
        if (!$backUrl || !$productId) {
            $this->_redirect('/');
            return;
        }

        /** @var Mage_Catalog_Model_Product $product */
        $product = Mage::getModel('catalog/product')->load($productId);

        if (!$product->getId()) {
            $session->addError($this->__('Not enough parameters.'));
            if ($this->_isUrlInternal($backUrl)) {
                $this->_redirectUrl($backUrl);
            } else {
                $this->_redirect('/');
            }

            return;
        }

        try {
            $model = Mage::getModel('productalert/stock')
                ->setCustomerId(Mage::getSingleton('customer/session')->getId())
                ->setProductId($product->getId())
                ->setWebsiteId(Mage::app()->getStore()->getWebsiteId());
            $model->save();
            $session->addSuccess($this->__('Alert subscription has been saved.'));
        } catch (Exception $exception) {
            $session->addException($exception, $this->__('Unable to update the alert subscription.'));
        }

        $this->_redirectReferer();
    }
}
