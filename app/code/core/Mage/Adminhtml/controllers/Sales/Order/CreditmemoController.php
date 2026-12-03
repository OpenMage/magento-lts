<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml sales order creditmemo controller
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Sales_Order_CreditmemoController extends Mage_Adminhtml_Controller_Sales_Creditmemo
{
    /**
     * Get requested items qtys and return to stock flags
     */
    protected function _getItemData()
    {
        $data = $this->getRequest()->getParam('creditmemo');
        if (!$data) {
            $data = Mage::getSingleton('adminhtml/session')->getFormData(true);
        }

        return $data['items'] ?? [];
    }

    /**
     * Check if creditmeno can be created for order
     * @param  Mage_Sales_Model_Order $order
     * @return bool
     */
    protected function _canCreditmemo($order)
    {
        /**
         * Check order existing
         */
        if (!$order->getId()) {
            $this->_getSession()->addError($this->__('The order no longer exists.'));
            return false;
        }

        /**
         * Check creditmemo create availability
         */
        if (!$order->canCreditmemo()) {
            $this->_getSession()->addError($this->__('Cannot create credit memo for the order.'));
            return false;
        }

        return true;
    }

    /**
     * Initialize requested invoice instance
     * @param  Mage_Sales_Model_Order               $order
     * @return false|Mage_Sales_Model_Order_Invoice
     */
    protected function _initInvoice($order)
    {
        $invoiceId = $this->getRequest()->getParam('invoice_id');
        if ($invoiceId) {
            $invoice = Mage::getModel('sales/order_invoice')
                ->load($invoiceId)
                ->setOrder($order);
            if ($invoice->getId()) {
                return $invoice;
            }
        }

        return false;
    }

    /**
     * Initialize creditmemo model instance
     *
     * @return false|Mage_Sales_Model_Order_Creditmemo
     * @throws Mage_Core_Exception
     */
    protected function _initCreditmemo($update = false)
    {
        $this->_title($this->__('Sales'))->_title($this->__('Credit Memos'));

        $creditmemo = false;
        $creditmemoId = $this->getRequest()->getParam('creditmemo_id');
        $orderId = $this->getRequest()->getParam('order_id');
        if ($creditmemoId) {
            $creditmemo = Mage::getModel('sales/order_creditmemo')->load($creditmemoId);
            if (!$creditmemo->getId()) {
                $this->_getSession()->addError($this->__('The credit memo no longer exists.'));
                return false;
            }
        } elseif ($orderId) {
            // _isAllowed() reads the request the same way; this guards every other caller
            if (!$this->_isCreateAllowed()) {
                $this->_getSession()->addError($this->__('Access denied.'));
                return false;
            }

            $data   = $this->getRequest()->getParam('creditmemo');
            $order  = Mage::getModel('sales/order')->load($orderId);
            $invoice = $this->_initInvoice($order);

            if (!$this->_canCreditmemo($order)) {
                return false;
            }

            $savedData = $this->_getItemData();

            $qtys = [];
            $backToStock = [];
            foreach ($savedData as $orderItemId => $itemData) {
                if (isset($itemData['qty'])) {
                    $qtys[$orderItemId] = $itemData['qty'];
                }

                if (isset($itemData['back_to_stock'])) {
                    $backToStock[$orderItemId] = true;
                }
            }

            $data['qtys'] = $qtys;

            $service = Mage::getModel('sales/service_order', $order);
            $creditmemo = $invoice ? $service->prepareInvoiceCreditmemo($invoice, $data) : $service->prepareCreditmemo($data);

            /**
             * Process back to stock flags
             */
            foreach ($creditmemo->getAllItems() as $creditmemoItem) {
                $orderItem = $creditmemoItem->getOrderItem();
                $parentId = $orderItem->getParentItemId();
                if (isset($backToStock[$orderItem->getId()])) {
                    $creditmemoItem->setBackToStock(true);
                } elseif ($orderItem->getParentItem() && isset($backToStock[$parentId]) && $backToStock[$parentId]) {
                    $creditmemoItem->setBackToStock(true);
                } elseif (empty($savedData)) {
                    $creditmemoItem->setBackToStock(Mage::helper('cataloginventory')->isAutoReturnEnabled());
                } else {
                    $creditmemoItem->setBackToStock(false);
                }
            }
        }

        $args = ['creditmemo' => $creditmemo, 'request' => $this->getRequest()];
        Mage::dispatchEvent('adminhtml_sales_order_creditmemo_register_before', $args);

        Mage::register('current_creditmemo', $creditmemo);
        return $creditmemo;
    }

    /**
     * Save creditmemo and related order, invoice in one transaction
     * @param  Mage_Sales_Model_Order_Creditmemo $creditmemo
     * @return $this
     * @throws Exception
     */
    protected function _saveCreditmemo($creditmemo)
    {
        $transactionSave = Mage::getModel('core/resource_transaction')
            ->addObject($creditmemo)
            ->addObject($creditmemo->getOrder());
        if ($creditmemo->getInvoice()) {
            $transactionSave->addObject($creditmemo->getInvoice());
        }

        $transactionSave->save();

        return $this;
    }

    /**
     * creditmemo information page
     * @return void
     */
    #[Override]
    public function viewAction()
    {
        $creditmemo = $this->_initCreditmemo();
        if ($creditmemo) {
            $this->_title(sprintf('#%s', $creditmemo->getIncrementId()));

            $this->loadLayout();

            /** @var Mage_Adminhtml_Block_Sales_Order_Creditmemo_View $block */
            $block = $this->getLayout()->getBlock('sales_creditmemo_view');
            $block->updateBackButtonUrl($this->getRequest()->getParam('come_from'));

            $this->_setActiveMenu('sales/creditmemo')
                ->renderLayout();
        } else {
            $this->_redirect('*/*');
        }
    }

    /**
     * Start create creditmemo action
     * @return void
     */
    public function startAction()
    {
        /**
         * Clear old values for creditmemo qty's
         */
        $this->_redirect('*/*/new', ['_current' => true]);
    }

    /**
     * creditmemo create page
     * @return void
     */
    public function newAction()
    {
        if ($creditmemo = $this->_initCreditmemo()) {
            if ($creditmemo->getInvoice()) {
                $this->_title($this->__('New Memo for #%s', $creditmemo->getInvoice()->getIncrementId()));
            } else {
                $this->_title($this->__('New Memo'));
            }

            if ($comment = Mage::getSingleton('adminhtml/session')->getCommentText(true)) {
                $creditmemo->setCommentText($comment);
            }

            $this->loadLayout()
                ->_setActiveMenu('sales/creditmemo')
                ->renderLayout();
        } else {
            $this->_forward('noRoute');
        }
    }

    /**
     * Update items qty action
     * @return void
     */
    public function updateQtyAction()
    {
        try {
            $this->_initCreditmemo(true);
            $this->loadLayout();
            $response = $this->getLayout()->getBlock('order_items')->toHtml();
        } catch (Mage_Core_Exception $mageCoreException) {
            $response = [
                'error'     => true,
                'message'   => $mageCoreException->getMessage(),
            ];
            $response = Mage::helper('core')->jsonEncode($response);
        } catch (Exception) {
            $response = [
                'error'     => true,
                'message'   => $this->__("Cannot update the item's quantity."),
            ];
            $response = Mage::helper('core')->jsonEncode($response);
        }

        $this->getResponse()->setBody($response);
    }

    /**
     * Save creditmemo
     * We can save only new creditmemo. Existing creditmemos are not editable
     * @return void
     */
    public function saveAction()
    {
        $data = $this->getRequest()->getPost('creditmemo');
        if (!empty($data['comment_text'])) {
            Mage::getSingleton('adminhtml/session')->setCommentText($data['comment_text']);
        }

        try {
            $creditmemo = $this->_initCreditmemo();
            if ($creditmemo) {
                if (($creditmemo->getGrandTotal() <= 0) && (!$creditmemo->getAllowZeroGrandTotal())) {
                    Mage::throwException(
                        $this->__("Credit memo's total must be positive."),
                    );
                }

                $comment = '';
                if (!empty($data['comment_text'])) {
                    $creditmemo->addComment(
                        $data['comment_text'],
                        isset($data['comment_customer_notify']),
                        isset($data['is_visible_on_front']),
                    );
                    if (isset($data['comment_customer_notify'])) {
                        $comment = $data['comment_text'];
                    }
                }

                if (isset($data['do_refund'])) {
                    $creditmemo->setRefundRequested(true);
                }

                if (isset($data['do_offline'])) {
                    $creditmemo->setOfflineRequested((bool) (int) $data['do_offline']);
                }

                $creditmemo->register();
                if (!empty($data['send_email'])) {
                    $creditmemo->setEmailSent(true);
                }

                $creditmemo->getOrder()->setCustomerNoteNotify(!empty($data['send_email']));
                $this->_saveCreditmemo($creditmemo);
                $creditmemo->sendEmail(!empty($data['send_email']), $comment);
                $this->_getSession()->addSuccess($this->__('The credit memo has been created.'));
                Mage::getSingleton('adminhtml/session')->getCommentText(true);
                $this->_redirect('*/sales_order/view', ['order_id' => $creditmemo->getOrderId()]);
                return;
            }

            $this->_forward('noRoute');
            return;
        } catch (Mage_Core_Exception $mageCoreException) {
            $this->_getSession()->addError($mageCoreException->getMessage());
            Mage::getSingleton('adminhtml/session')->setFormData($data);
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_getSession()->addError($this->__('Cannot save the credit memo.'));
        }

        $this->_redirect('*/*/new', ['_current' => true]);
    }

    /**
     * Cancel creditmemo action
     * @return void
     */
    public function cancelAction()
    {
        $creditmemo = $this->_initCreditmemo();
        if ($creditmemo) {
            try {
                if (!$creditmemo->canCancel()) {
                    Mage::throwException(Mage::helper('sales')->__('Credit memo cannot be canceled.'));
                }

                $creditmemo->cancel();
                $this->_saveCreditmemo($creditmemo);
                $this->_getSession()->addSuccess($this->__('The credit memo has been canceled.'));
            } catch (Mage_Core_Exception $mageCoreException) {
                $this->_getSession()->addError($mageCoreException->getMessage());
            } catch (Exception) {
                $this->_getSession()->addError($this->__('Unable to cancel the credit memo.'));
            }

            $this->_redirect('*/*/view', ['creditmemo_id' => $creditmemo->getId()]);
        } else {
            $this->_forward('noRoute');
        }
    }

    /**
     * Void creditmemo action
     * @return void
     */
    public function voidAction()
    {
        $creditmemo = $this->_initCreditmemo();
        if ($creditmemo) {
            try {
                if (!$creditmemo->canVoid()) {
                    Mage::throwException(Mage::helper('sales')->__('Credit memo cannot be voided.'));
                }

                $creditmemo->void();
                $this->_saveCreditmemo($creditmemo);
                $this->_getSession()->addSuccess($this->__('The credit memo has been voided.'));
            } catch (Mage_Core_Exception $mageCoreException) {
                $this->_getSession()->addError($mageCoreException->getMessage());
            } catch (Exception) {
                $this->_getSession()->addError($this->__('Unable to void the credit memo.'));
            }

            $this->_redirect('*/*/view', ['creditmemo_id' => $creditmemo->getId()]);
        } else {
            $this->_forward('noRoute');
        }
    }

    /**
     * Add comment to creditmemo history
     * @return void
     */
    public function addCommentAction()
    {
        try {
            $this->getRequest()->setParam(
                'creditmemo_id',
                $this->getRequest()->getParam('id'),
            );
            $data = $this->getRequest()->getPost('comment');
            if (empty($data['comment'])) {
                Mage::throwException($this->__('The Comment Text field cannot be empty.'));
            }

            // Without a credit memo id _initCreditmemo() would prepare a new credit memo from the order
            $creditmemo = (int) $this->getRequest()->getParam('id') > 0 ? $this->_initCreditmemo() : false;
            if (!$creditmemo instanceof Mage_Sales_Model_Order_Creditmemo) {
                Mage::throwException($this->__('The credit memo no longer exists.'));
            }

            $creditmemo->addComment(
                $data['comment'],
                isset($data['is_customer_notified']),
                isset($data['is_visible_on_front']),
            );
            $creditmemo->getCommentsCollection()->save();
            $creditmemo->sendUpdateEmail(!empty($data['is_customer_notified']), $data['comment']);

            $this->loadLayout();
            $response = $this->getLayout()->getBlock('creditmemo_comments')->toHtml();
        } catch (Mage_Core_Exception $mageCoreException) {
            $response = [
                'error'     => true,
                'message'   => $mageCoreException->getMessage(),
            ];
            $response = Mage::helper('core')->jsonEncode($response);
        } catch (Exception) {
            $response = [
                'error'     => true,
                'message'   => $this->__('Cannot add new comment.'),
            ];
            $response = Mage::helper('core')->jsonEncode($response);
        }

        $this->getResponse()->setBody($response);
    }

    /**
     * Decides if we need to create dummy invoice item or not
     * for example we don't need create dummy parent if all
     * children are not in process
     *
     * @param  Mage_Sales_Model_Order_Item $item
     * @param  array                       $qtys
     * @return bool
     */
    #[Deprecated(message: 'after 1.4, Mage_Sales_Model_Service_Order used')]
    protected function _needToAddDummy($item, $qtys)
    {
        if ($item->getHasChildren()) {
            foreach ($item->getChildrenItems() as $child) {
                if (isset($qtys[$child->getId()])
                    && isset($qtys[$child->getId()]['qty'])
                    && $qtys[$child->getId()]['qty'] > 0
                ) {
                    return true;
                }
            }

            return false;
        }

        if ($item->getParentItem()) {
            return isset($qtys[$item->getParentItem()->getId()])
                && isset($qtys[$item->getParentItem()->getId()]['qty'])
                && $qtys[$item->getParentItem()->getId()]['qty'] > 0;
        }

        return false;
    }

    /**
     * Create pdf for current creditmemo
     * @return void
     */
    #[Override]
    public function printAction()
    {
        $this->_initCreditmemo();
        parent::printAction();
    }

    /**
     * Creating, cancelling and voiding a credit memo need the Credit Memos order action that
     * shows its button, on top of the Credit Memos permission every action needs
     *
     * Without a credit memo id the actions prepare a new credit memo from the order, which is
     * creating one. addComment takes the credit memo id from its id param. Viewing, printing,
     * emailing and commenting on an existing credit memo need only the Credit Memos permission.
     */
    #[Override]
    protected function _isAllowed(): bool
    {
        if (!parent::_isAllowed()) {
            return false;
        }

        $request = $this->getRequest();
        $action = strtolower($request->getActionName());
        $creditmemoId = (int) $request->getParam($action === 'addcomment' ? 'id' : 'creditmemo_id');
        if (in_array($action, ['start', 'new', 'updateqty', 'save', 'cancel', 'void'], true)
            || ($creditmemoId === 0 && (int) $request->getParam('order_id') > 0)
        ) {
            return $this->_isCreateAllowed();
        }

        return true;
    }

    /**
     * Whether the current admin may create, cancel or void a credit memo
     */
    protected function _isCreateAllowed(): bool
    {
        return Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/creditmemo');
    }
}
