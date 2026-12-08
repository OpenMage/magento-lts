<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml sales order edit controller
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Sales_Order_InvoiceController extends Mage_Adminhtml_Controller_Sales_Invoice
{
    /**
     * Get requested items qty's from request
     */
    protected function _getItemQtys()
    {
        $data = $this->getRequest()->getParam('invoice');
        return $data['items'] ?? [];
    }

    /**
     * Initialize invoice model instance
     *
     * @return false|Mage_Sales_Model_Order_Invoice
     * @throws Mage_Core_Exception
     */
    protected function _initInvoice($update = false)
    {
        $this->_title($this->__('Sales'))->_title($this->__('Invoices'));

        $invoice = false;
        $invoiceId = $this->getRequest()->getParam('invoice_id');
        $orderId = $this->getRequest()->getParam('order_id');
        if ($invoiceId) {
            $invoice = Mage::getModel('sales/order_invoice')->load($invoiceId);
            if (!$invoice->getId()) {
                $this->_getSession()->addError($this->__('The invoice no longer exists.'));
                return false;
            }
        } elseif ($orderId) {
            // _isAllowed() reads the request the same way; this guards every other caller
            if (!$this->_isCreateAllowed()) {
                $this->_getSession()->addError($this->__('Access denied.'));
                return false;
            }

            $order = Mage::getModel('sales/order')->load($orderId);
            /**
             * Check order existing
             */
            if (!$order->getId()) {
                $this->_getSession()->addError($this->__('The order no longer exists.'));
                return false;
            }

            /**
             * Check invoice create availability
             */
            if (!$order->canInvoice()) {
                $this->_getSession()->addError($this->__('The order does not allow creating an invoice.'));
                return false;
            }

            $savedQtys = $this->_getItemQtys();
            $invoice = Mage::getModel('sales/service_order', $order)->prepareInvoice($savedQtys);
            if (!$invoice->getTotalQty()) {
                Mage::throwException($this->__('Cannot create an invoice without products.'));
            }
        }

        Mage::register('current_invoice', $invoice);
        return $invoice;
    }

    /**
     * Save data for invoice and related order
     *
     * @param  Mage_Sales_Model_Order_Invoice $invoice
     * @return $this
     * @throws Exception
     */
    protected function _saveInvoice($invoice)
    {
        $invoice->getOrder()->setIsInProcess(true);
        Mage::getModel('core/resource_transaction')
            ->addObject($invoice)
            ->addObject($invoice->getOrder())
            ->save();

        return $this;
    }

    /**
     * Prepare shipment
     *
     * @param  Mage_Sales_Model_Order_Invoice        $invoice
     * @return false|Mage_Sales_Model_Order_Shipment
     * @throws Exception
     * @throws Mage_Core_Exception
     */
    protected function _prepareShipment($invoice)
    {
        $savedQtys = $this->_getItemQtys();
        $shipment = Mage::getModel('sales/service_order', $invoice->getOrder())->prepareShipment($savedQtys);
        if (!$shipment->getTotalQty()) {
            return false;
        }

        $shipment->register();
        $tracks = $this->getRequest()->getPost('tracking');
        if ($tracks) {
            foreach ($tracks as $data) {
                $track = Mage::getModel('sales/order_shipment_track')
                    ->addData($data);
                $shipment->addTrack($track);
            }
        }

        return $shipment;
    }

    /**
     * Invoice information page
     *
     * @return void
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function viewAction()
    {
        $invoice = $this->_initInvoice();
        if ($invoice) {
            $this->_title(sprintf('#%s', $invoice->getIncrementId()));

            $this->loadLayout()
                ->_setActiveMenu('sales/invoice');

            /** @var Mage_Adminhtml_Block_Sales_Order_Invoice_View $block */
            $block = $this->getLayout()->getBlock('sales_invoice_view');
            $block->updateBackButtonUrl($this->getRequest()->getParam('come_from'));

            $this->renderLayout();
        } else {
            $this->_forward('noRoute');
        }
    }

    /**
     * Start create invoice action
     * @return void
     */
    public function startAction()
    {
        /**
         * Clear old values for invoice qty's
         */
        $this->_getSession()->getInvoiceItemQtys(true);
        $this->_redirect('*/*/new', ['order_id' => $this->getRequest()->getParam('order_id')]);
    }

    /**
     * Invoice create page
     *
     * @return void
     * @throws Mage_Core_Exception
     */
    public function newAction()
    {
        $invoice = $this->_initInvoice();
        if ($invoice) {
            $this->_title($this->__('New Invoice'));

            if ($comment = Mage::getSingleton('adminhtml/session')->getCommentText(true)) {
                $invoice->setCommentText($comment);
            }

            $this->loadLayout()
                ->_setActiveMenu('sales/invoice')
                ->renderLayout();
        } else {
            $this->_redirect('*/sales_order/view', ['order_id' => $this->getRequest()->getParam('order_id')]);
        }
    }

    /**
     * Update items qty action
     * @return void
     */
    public function updateQtyAction()
    {
        try {
            $invoice = $this->_initInvoice(true);
            // Save invoice comment text in current invoice object in order to display it in corresponding view
            $invoiceRawData = $this->getRequest()->getParam('invoice');
            $invoiceRawCommentText = $invoiceRawData['comment_text'];
            $invoice->setCommentText($invoiceRawCommentText);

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
                'message'   => $this->__('Cannot update item quantity.'),
            ];
            $response = Mage::helper('core')->jsonEncode($response);
        }

        $this->getResponse()->setBody($response);
    }

    /**
     * Save invoice
     * We can save only new invoice. Existing invoices are not editable
     * @return void
     */
    public function saveAction()
    {
        $data = $this->_filterInvoiceData((array) $this->getRequest()->getPost('invoice'));
        $orderId = $this->getRequest()->getParam('order_id');

        if (!empty($data['comment_text'])) {
            Mage::getSingleton('adminhtml/session')->setCommentText($data['comment_text']);
        }

        try {
            $invoice = $this->_initInvoice();
            if ($invoice) {
                if (!empty($data['capture_case'])) {
                    $invoice->setRequestedCaptureCase($data['capture_case']);
                }

                if (!empty($data['comment_text'])) {
                    $invoice->addComment(
                        $data['comment_text'],
                        isset($data['comment_customer_notify']),
                        isset($data['is_visible_on_front']),
                    );
                }

                $invoice->register();

                if (!empty($data['send_email'])) {
                    $invoice->setEmailSent(true);
                }

                $invoice->getOrder()->setCustomerNoteNotify(!empty($data['send_email']));
                $invoice->getOrder()->setIsInProcess(true);

                $transactionSave = Mage::getModel('core/resource_transaction')
                    ->addObject($invoice)
                    ->addObject($invoice->getOrder());
                $shipment = false;
                if (!empty($data['do_shipment']) || (int) $invoice->getOrder()->getForcedDoShipmentWithInvoice()) {
                    $shipment = $this->_prepareShipment($invoice);
                    if ($shipment) {
                        $shipment->setEmailSent($invoice->getEmailSent());
                        $transactionSave->addObject($shipment);
                    }
                }

                $transactionSave->save();

                if (!empty($data['do_shipment'])) {
                    $this->_getSession()->addSuccess($this->__('The invoice and shipment have been created.'));
                } else {
                    $this->_getSession()->addSuccess($this->__('The invoice has been created.'));
                }

                // send invoice/shipment emails
                $comment = '';
                if (isset($data['comment_customer_notify'])) {
                    $comment = $data['comment_text'];
                }

                try {
                    $invoice->sendEmail(!empty($data['send_email']), $comment);
                } catch (Exception $exception) {
                    Mage::logException($exception);
                    $this->_getSession()->addError($this->__('Unable to send the invoice email.'));
                }

                if ($shipment) {
                    try {
                        $shipment->sendEmail(!empty($data['send_email']));
                    } catch (Exception $exception) {
                        Mage::logException($exception);
                        $this->_getSession()->addError($this->__('Unable to send the shipment email.'));
                    }
                }

                Mage::getSingleton('adminhtml/session')->getCommentText(true);
                $this->_redirect('*/sales_order/view', ['order_id' => $orderId]);
            } else {
                $this->_redirect('*/*/new', ['order_id' => $orderId]);
            }

            return;
        } catch (Mage_Core_Exception $mageCoreException) {
            $this->_getSession()->addError($mageCoreException->getMessage());
        } catch (Exception $exception) {
            $this->_getSession()->addError($this->__('Unable to save the invoice.'));
            Mage::logException($exception);
        }

        $this->_redirect('*/*/new', ['order_id' => $orderId]);
    }

    /**
     * Capture invoice action
     *
     * @return void
     * @throws Mage_Core_Exception
     */
    public function captureAction()
    {
        if ($invoice = $this->_initInvoice()) {
            try {
                if (!$invoice->canCapture()) {
                    Mage::throwException(Mage::helper('sales')->__('Invoice cannot be captured.'));
                }

                $invoice->capture();
                $this->_saveInvoice($invoice);
                $this->_getSession()->addSuccess($this->__('The invoice has been captured.'));
            } catch (Mage_Core_Exception $mageCoreException) {
                $this->_getSession()->addError($mageCoreException->getMessage());
            } catch (Exception) {
                $this->_getSession()->addError($this->__('Invoice capturing error.'));
            }

            $this->_redirect('*/*/view', ['invoice_id' => $invoice->getId()]);
        } else {
            $this->_forward('noRoute');
        }
    }

    /**
     * Cancel invoice action
     *
     * @return void
     * @throws Mage_Core_Exception
     */
    public function cancelAction()
    {
        if ($invoice = $this->_initInvoice()) {
            try {
                if (!$invoice->canCancel()) {
                    Mage::throwException(Mage::helper('sales')->__('Invoice cannot be canceled.'));
                }

                $invoice->cancel();
                $this->_saveInvoice($invoice);
                $this->_getSession()->addSuccess($this->__('The invoice has been canceled.'));
            } catch (Mage_Core_Exception $mageCoreException) {
                $this->_getSession()->addError($mageCoreException->getMessage());
            } catch (Exception) {
                $this->_getSession()->addError($this->__('Invoice canceling error.'));
            }

            $this->_redirect('*/*/view', ['invoice_id' => $invoice->getId()]);
        } else {
            $this->_forward('noRoute');
        }
    }

    /**
     * Void invoice action
     *
     * @return void
     * @throws Mage_Core_Exception
     */
    public function voidAction()
    {
        if ($invoice = $this->_initInvoice()) {
            try {
                if (!$invoice->canVoid()) {
                    Mage::throwException(Mage::helper('sales')->__('Invoice cannot be voided.'));
                }

                $invoice->void();
                $this->_saveInvoice($invoice);
                $this->_getSession()->addSuccess($this->__('The invoice has been voided.'));
            } catch (Mage_Core_Exception $mageCoreException) {
                $this->_getSession()->addError($mageCoreException->getMessage());
            } catch (Exception) {
                $this->_getSession()->addError($this->__('Invoice voiding error.'));
            }

            $this->_redirect('*/*/view', ['invoice_id' => $invoice->getId()]);
        } else {
            $this->_forward('noRoute');
        }
    }

    /**
     * @return void
     */
    public function addCommentAction()
    {
        try {
            $this->getRequest()->setParam('invoice_id', $this->getRequest()->getParam('id'));
            $data = $this->getRequest()->getPost('comment');
            if (empty($data['comment'])) {
                Mage::throwException($this->__('The Comment Text field cannot be empty.'));
            }

            // Without an invoice id _initInvoice() would prepare a new invoice from the order
            $invoice = (int) $this->getRequest()->getParam('id') > 0 ? $this->_initInvoice() : false;
            if (!$invoice instanceof Mage_Sales_Model_Order_Invoice) {
                Mage::throwException($this->__('The invoice no longer exists.'));
            }

            $invoice->addComment(
                $data['comment'],
                isset($data['is_customer_notified']),
                isset($data['is_visible_on_front']),
            );
            $invoice->sendUpdateEmail(!empty($data['is_customer_notified']), $data['comment']);
            $invoice->save();

            $this->loadLayout();
            $response = $this->getLayout()->getBlock('invoice_comments')->toHtml();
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
     * @throws Mage_Core_Exception
     */
    #[Deprecated(message: 'after 1.4, Mage_Sales_Model_Service_Order used')]
    protected function _needToAddDummy($item, $qtys)
    {
        if ($item->getHasChildren()) {
            foreach ($item->getChildrenItems() as $child) {
                if (isset($qtys[$child->getId()]) && $qtys[$child->getId()] > 0) {
                    return true;
                }
            }

            return false;
        }

        if ($item->getParentItem()) {
            return isset($qtys[$item->getParentItem()->getId()]) && $qtys[$item->getParentItem()->getId()] > 0;
        }

        return false;
    }

    /**
     * Decides if we need to create dummy shipment item or not
     * for example we don't need create dummy parent if all
     * children are not in process
     *
     * @param  Mage_Sales_Model_Order_Item $item
     * @param  array                       $qtys
     * @return bool
     * @throws Mage_Core_Exception
     */
    #[Deprecated(message: 'after 1.4, Mage_Sales_Model_Service_Order used')]
    protected function _needToAddDummyForShipment($item, $qtys)
    {
        if ($item->getHasChildren()) {
            foreach ($item->getChildrenItems() as $child) {
                if ($child->getIsVirtual()) {
                    continue;
                }

                if (isset($qtys[$child->getId()]) && $qtys[$child->getId()] > 0) {
                    return true;
                }
            }

            return $item->isShipSeparately();
        }

        if ($item->getParentItem()) {
            if ($item->getIsVirtual()) {
                return false;
            }

            return isset($qtys[$item->getParentItem()->getId()]) && $qtys[$item->getParentItem()->getId()] > 0;
        }

        return false;
    }

    /**
     * Create pdf for current invoice
     *
     * @return void
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function printAction()
    {
        $this->_initInvoice();
        parent::printAction();
    }

    /**
     * Creating, capturing, cancelling and voiding an invoice need the order action that shows
     * its button, on top of the Invoices permission every action needs
     *
     * Without an invoice id the actions prepare a new invoice from the order, which is creating
     * one. addComment takes the invoice id from its id param. Voiding cancels the invoice too, so
     * it needs Cancel. Viewing, printing and commenting on an existing invoice need only the
     * Invoices permission.
     */
    #[Override]
    protected function _isAllowed(): bool
    {
        if (!parent::_isAllowed()) {
            return false;
        }

        $request = $this->getRequest();
        $action = strtolower($request->getActionName());
        $aclResource = match ($action) {
            'start', 'new', 'updateqty', 'save' => 'sales/order/actions/invoice',
            'capture' => 'sales/order/actions/capture',
            'cancel', 'void' => 'sales/order/actions/cancel',
            default => null,
        };
        if ($aclResource !== null && !Mage::getSingleton('admin/session')->isAllowed($aclResource)) {
            return false;
        }

        $invoiceId = (int) $request->getParam($action === 'addcomment' ? 'id' : 'invoice_id');
        if ($invoiceId === 0 && (int) $request->getParam('order_id') > 0) {
            return $this->_isCreateAllowed();
        }

        return true;
    }

    /**
     * Whether the current admin may create an invoice
     */
    protected function _isCreateAllowed(): bool
    {
        return Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/invoice');
    }

    /**
     * Remove the invoice options the current admin may not use
     *
     * The invoice form offers the capture choice only to the Capture permission and the
     * Create Shipment option only to the Ship permission.
     *
     * @param  array<string, mixed> $data posted invoice data
     * @return array<string, mixed>
     */
    protected function _filterInvoiceData(array $data): array
    {
        $session = Mage::getSingleton('admin/session');
        if (!$session->isAllowed('sales/order/actions/capture')) {
            unset($data['capture_case']);
        }

        if (!$session->isAllowed('sales/order/actions/ship')) {
            unset($data['do_shipment']);
        }

        return $data;
    }
}
