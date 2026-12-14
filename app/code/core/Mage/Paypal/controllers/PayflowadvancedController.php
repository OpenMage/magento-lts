<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

/**
 * Payflow Advanced Checkout Controller
 *
 * @package    Mage_Paypal
 */
class Mage_Paypal_PayflowadvancedController extends Mage_Paypal_Controller_Express_Abstract
{
    /**
     * Config mode type
     *
     * @var string
     */
    protected $_configType = 'Mage_Paypal_Model_Config';

    /**
     * Config method type
     *
     * @var string
     */
    protected $_configMethod = Mage_Paypal_Model_Config::METHOD_PAYFLOWADVANCED;

    /**
     * Checkout mode type
     *
     * @var string
     */
    protected $_checkoutType = 'Mage_Paypal_Model_Payflowadvanced';

    /**
     * When a customer cancel payment from payflow gateway.
     * @return void
     */
    public function cancelPaymentAction()
    {
        $gotoSection = $this->_cancelPayment();
        $redirectBlock = $this->_getIframeBlock()
            ->setGotoSection($gotoSection)
            ->setTemplate('paypal/payflowadvanced/redirect.phtml');
        $this->getResponse()->setBody($redirectBlock->toHtml());
    }

    /**
     * When a customer return to website from payflow gateway.
     * @return void
     */
    public function returnUrlAction()
    {
        $redirectBlock = $this->_getIframeBlock()
            ->setTemplate('paypal/payflowadvanced/redirect.phtml');

        $session = $this->_getCheckout();
        if ($session->getLastRealOrderId()) {
            $order = Mage::getModel('sales/order')->loadByIncrementId($session->getLastRealOrderId());

            if ($order && $order->getIncrementId() == $session->getLastRealOrderId()) {
                $allowedOrderStates = [
                    Mage_Sales_Model_Order::STATE_PROCESSING,
                    Mage_Sales_Model_Order::STATE_COMPLETE,
                ];
                $approvedResults = [
                    (string) Mage_Paypal_Model_Payflowpro::RESPONSE_CODE_APPROVED,
                    (string) Mage_Paypal_Model_Payflowpro::RESPONSE_CODE_FRAUDSERVICE_FILTER,
                ];
                $awaitingSilentPostStates = [
                    Mage_Sales_Model_Order::STATE_PENDING_PAYMENT,
                    Mage_Sales_Model_Order::STATE_PAYMENT_REVIEW,
                ];
                if (in_array($order->getState(), $allowedOrderStates)
                    || (in_array((string) $this->getRequest()->getParam('RESULT'), $approvedResults, true)
                        && in_array($order->getState(), $awaitingSilentPostStates, true))
                ) {
                    $session->unsLastRealOrderId();
                    $redirectBlock->setGotoSuccessPage(true);
                } else {
                    $gotoSection = $this->_cancelPayment(
                        Mage::helper('core')
                            ->stripTags(
                                (string) $this->getRequest()->getParam('RESPMSG'),
                            ),
                    );
                    $redirectBlock->setGotoSection($gotoSection);
                    $redirectBlock->setErrorMsg($this->__('Payment has been declined. Please try again.'));
                }
            }
        }

        $this->getResponse()->setBody($redirectBlock->toHtml());
    }

    /**
     * Submit transaction to Payflow getaway into iframe
     * @return void
     */
    public function formAction()
    {
        $this->getResponse()
            ->setBody($this->_getIframeBlock()->toHtml());
    }

    /**
     * Get response from PayPal by silent post method
     * @return void
     */
    public function silentPostAction()
    {
        $data = $this->getRequest()->getPost();
        if (isset($data['INVNUM'])) {
            /** @var Mage_Paypal_Model_Payflowadvanced $paymentModel */
            $paymentModel = Mage::getModel('paypal/payflowadvanced');
            try {
                $paymentModel->process($data);
            } catch (Exception $exception) {
                Mage::logException($exception);
            }
        }
    }

    /**
     * Cancel order, return quote to customer
     *
     * @param  string      $errorMsg
     * @return bool|string
     */
    protected function _cancelPayment($errorMsg = '')
    {
        $gotoSection = false;
        /** @var Mage_Paypal_Helper_Checkout $helper */
        $helper = Mage::helper('paypal/checkout');

        /**
         * This is a gateway return URL entered cross-site, so it cannot carry a form key. Only the
         * nonce minted for the last placed order of this payment method may cancel that order.
         */
        $nonce = $this->getRequest()->getParam(Mage_Paypal_Helper_Checkout::CANCEL_NONCE_PARAM);
        if (!$helper->canCancelLastRealOrder($nonce, Mage_Paypal_Model_Config::METHOD_PAYFLOWADVANCED)) {
            return $gotoSection;
        }

        $helper->cancelCurrentOrder($errorMsg);
        if ($helper->restoreQuote()) {
            return 'payment';
        }

        return $gotoSection;
    }

    /**
     * Get frontend checkout session object
     *
     * @return Mage_Checkout_Model_Session
     */
    protected function _getCheckout()
    {
        return Mage::getSingleton('checkout/session');
    }

    /**
     * Get iframe block
     *
     * @return Mage_Paypal_Block_Payflow_Advanced_Iframe
     */
    protected function _getIframeBlock()
    {
        $this->loadLayout('paypal_payflow_advanced_iframe');
        /** @var Mage_Paypal_Block_Payflow_Advanced_Iframe $block */
        $block = $this->getLayout()->getBlock('payflow.advanced.iframe');
        return $block;
    }
}
