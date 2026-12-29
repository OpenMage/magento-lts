<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Tag
 */

/**
 * Tag Frontend controller
 *
 * @package    Mage_Tag
 */
class Mage_Tag_IndexController extends Mage_Core_Controller_Front_Action
{
    /**
     * Saving tag and relation between tag, customer, product and store
     *
     * Requires the form key, which Mage_Tag_Block_Product_List::getFormAction() puts in the form's URL.
     *
     * @return void
     * @throws Mage_Core_Exception
     */
    public function saveAction()
    {
        $customerSession = Mage::getSingleton('customer/session');
        if (!$customerSession->authenticate($this)) {
            return;
        }

        if (!$this->_validateFormKey()) {
            Mage::getSingleton('catalog/session')->addError($this->__('Unable to save tag(s).'));
            $this->_redirectReferer();
            return;
        }

        $tagName    = (string) $this->getRequest()->getQuery('productTagName');
        $productId  = (int) $this->getRequest()->getParam('product');

        if (strlen($tagName) && $productId) {
            $session = Mage::getSingleton('catalog/session');
            $product = Mage::getModel('catalog/product')
                ->load($productId);
            if (!$product->getId()) {
                $session->addError($this->__('Unable to save tag(s).'));
            } else {
                try {
                    $customerId = $customerSession->getCustomerId();
                    $storeId = Mage::app()->getStore()->getId();

                    $tagModel = Mage::getModel('tag/tag');

                    // added tag relation statuses
                    $counter = [
                        Mage_Tag_Model_Tag::ADD_STATUS_NEW => [],
                        Mage_Tag_Model_Tag::ADD_STATUS_EXIST => [],
                        Mage_Tag_Model_Tag::ADD_STATUS_SUCCESS => [],
                        Mage_Tag_Model_Tag::ADD_STATUS_REJECTED => [],
                    ];

                    $tagNamesArr = $this->_cleanTags($this->_extractTags($tagName));
                    foreach ($tagNamesArr as $tagName) {
                        // unset previously added tag data
                        $tagModel->unsetData()
                            ->loadByName($tagName);

                        if (!$tagModel->getId()) {
                            $tagModel->setName($tagName)
                                ->setFirstCustomerId($customerId)
                                ->setFirstStoreId($storeId)
                                ->setStatus($tagModel->getPendingStatus())
                                ->save();
                        }

                        $relationStatus = $tagModel->saveRelation($productId, $customerId, $storeId);
                        $counter[$relationStatus][] = $tagName;
                    }

                    $this->_fillMessageBox($counter);
                } catch (Exception $exception) {
                    Mage::logException($exception);
                    $session->addError($this->__('Unable to save tag(s).'));
                }
            }
        }

        $this->_redirectReferer();
    }

    /**
     * Checks inputted tags on the correctness of symbols and split string to array of tags
     *
     * @param  string $tagNamesInString
     * @return array
     */
    protected function _extractTags($tagNamesInString)
    {
        return explode("\n", preg_replace("/(\'(.*?)\')|(\s+)/i", "$1\n", $tagNamesInString));
    }

    /**
     * Clears the tag from the separating characters.
     *
     * @return array
     */
    protected function _cleanTags(array $tagNamesArr)
    {
        foreach (array_keys($tagNamesArr) as $key) {
            $tagNamesArr[$key] = trim($tagNamesArr[$key], "'");
            $tagNamesArr[$key] = trim($tagNamesArr[$key]);
            if ($tagNamesArr[$key] == '') {
                unset($tagNamesArr[$key]);
            }
        }

        return $tagNamesArr;
    }

    /**
     * Fill Message Box by success and notice messages about results of user actions.
     *
     * @param array $counter
     */
    protected function _fillMessageBox($counter)
    {
        $session = Mage::getSingleton('catalog/session');
        $helper = Mage::helper('core');

        if (count($counter[Mage_Tag_Model_Tag::ADD_STATUS_NEW])) {
            $session->addSuccess(
                $this->__('%s tag(s) have been accepted for moderation.', count($counter[Mage_Tag_Model_Tag::ADD_STATUS_NEW])),
            );
        }

        if (count($counter[Mage_Tag_Model_Tag::ADD_STATUS_EXIST])) {
            foreach ($counter[Mage_Tag_Model_Tag::ADD_STATUS_EXIST] as $tagName) {
                $session->addNotice(
                    $this->__('Tag "%s" has already been added to the product.', $helper->escapeHtml($tagName)),
                );
            }
        }

        if (count($counter[Mage_Tag_Model_Tag::ADD_STATUS_SUCCESS])) {
            foreach ($counter[Mage_Tag_Model_Tag::ADD_STATUS_SUCCESS] as $tagName) {
                $session->addSuccess(
                    $this->__('Tag "%s" has been added to the product.', $helper->escapeHtml($tagName)),
                );
            }
        }

        if (count($counter[Mage_Tag_Model_Tag::ADD_STATUS_REJECTED])) {
            foreach ($counter[Mage_Tag_Model_Tag::ADD_STATUS_REJECTED] as $tagName) {
                $session->addNotice(
                    $this->__('Tag "%s" has been rejected by administrator.', $helper->escapeHtml($tagName)),
                );
            }
        }
    }
}
