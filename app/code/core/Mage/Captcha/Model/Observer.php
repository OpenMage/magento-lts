<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Captcha
 */

use Carbon\Carbon;

/**
 * Captcha Observer
 *
 * @package    Mage_Captcha
 */
class Mage_Captcha_Model_Observer
{
    /**
     * Check Captcha On Forgot Password Page
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function checkForgotpassword($observer)
    {
        $formId = 'user_forgotpassword';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        if ($captchaModel->isRequired()) {
            $controller = $observer->getControllerAction();
            if (!$captchaModel->isCorrect($this->_getCaptchaString($controller->getRequest(), $formId))) {
                Mage::getSingleton('customer/session')->addError(Mage::helper('captcha')->__('Incorrect CAPTCHA.'));
                $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                $controller->getResponse()->setRedirect(Mage::getUrl('*/*/forgotpassword'));
            }
        }

        return $this;
    }

    /**
     * Check Captcha On User Login Page
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function checkUserLogin($observer)
    {
        $formId = 'user_login';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        $controller = $observer->getControllerAction();
        $loginParams = $controller->getRequest()->getPost('login');
        $login = $loginParams['username'] ?? null;
        if ($captchaModel->isRequired($login)) {
            $word = $this->_getCaptchaString($controller->getRequest(), $formId);
            if (!$captchaModel->isCorrect($word)) {
                Mage::getSingleton('customer/session')->addError(Mage::helper('captcha')->__('Incorrect CAPTCHA.'));
                $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                Mage::getSingleton('customer/session')->setUsername($login);
                $beforeUrl = Mage::getSingleton('customer/session')->getBeforeAuthUrl();
                $url =  $beforeUrl ? $beforeUrl : Mage::helper('customer')->getLoginUrl();
                $controller->getResponse()->setRedirect($url);
            }
        }

        $captchaModel->logAttempt($login);
        return $this;
    }

    /**
     * Check Captcha On Register User Page
     *
     * @return $this
     */
    public function checkUserCreate(Varien_Event_Observer $observer)
    {
        $formId = 'user_create';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        if ($captchaModel->isRequired()) {
            $controller = $observer->getControllerAction();
            if (!$captchaModel->isCorrect($this->_getCaptchaString($controller->getRequest(), $formId))) {
                Mage::getSingleton('customer/session')->addError(Mage::helper('captcha')->__('Incorrect CAPTCHA.'));
                $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                Mage::getSingleton('customer/session')->setCustomerFormData($controller->getRequest()->getPost());
                $controller->getResponse()->setRedirect(Mage::getUrl('*/*/create'));
            }
        }

        return $this;
    }

    /**
     * Check Captcha On Checkout as Guest Page
     *
     * @return $this
     */
    public function checkGuestCheckout(Varien_Event_Observer $observer)
    {
        $formId = 'guest_checkout';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        $checkoutMethod = $this->getQuoteCheckoutMethod(Mage::getSingleton('checkout/type_onepage')->getQuote());
        if ($checkoutMethod === Mage_Checkout_Model_Type_Onepage::METHOD_GUEST && $captchaModel->isRequired()) {
            $controller = $observer->getControllerAction();
            if (!$captchaModel->isCorrect($this->_getCaptchaString($controller->getRequest(), $formId))) {
                $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                $result = ['error' => 1, 'message' => Mage::helper('captcha')->__('Incorrect CAPTCHA.')];
                $controller->getResponse()->setBody(Mage::helper('core')->jsonEncode($result));
            }
        }

        return $this;
    }

    /**
     * Check Captcha On Checkout Register Page
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function checkRegisterCheckout($observer)
    {
        $formId = 'register_during_checkout';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        $checkoutMethod = $this->getQuoteCheckoutMethod(Mage::getSingleton('checkout/type_onepage')->getQuote());
        if ($checkoutMethod === Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER && $captchaModel->isRequired()) {
            $controller = $observer->getControllerAction();
            if (!$captchaModel->isCorrect($this->_getCaptchaString($controller->getRequest(), $formId))) {
                $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                $result = ['error' => 1, 'message' => Mage::helper('captcha')->__('Incorrect CAPTCHA.')];
                $controller->getResponse()->setBody(Mage::helper('core')->jsonEncode($result));
            }
        }

        return $this;
    }

    /**
     * Check Captcha On User Login Backend Page
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function checkUserLoginBackend($observer)
    {
        $formId = 'backend_login';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        $loginParams = Mage::app()->getRequest()->getPost('login', []);
        $login = $loginParams['username'] ?? null;
        if ($captchaModel->isRequired($login)
            && !$captchaModel->isCorrect($this->_getCaptchaString(Mage::app()->getRequest(), $formId))
        ) {
            $captchaModel->logAttempt($login);
            Mage::throwException(Mage::helper('captcha')->__('Incorrect CAPTCHA.'));
        }

        $captchaModel->logAttempt($login);
        return $this;
    }

    /**
     * Returns backend session
     *
     * @return Mage_Adminhtml_Model_Session
     */
    protected function _getBackendSession()
    {
        return Mage::getSingleton('adminhtml/session');
    }

    /**
     * Check Captcha On User Login Backend Page
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function checkUserForgotPasswordBackend($observer)
    {
        $formId = 'backend_forgotpassword';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        $controller = $observer->getControllerAction();
        $email = (string) $observer->getControllerAction()->getRequest()->getParam('email');
        $params = $observer->getControllerAction()->getRequest()->getParams();

        if (!empty($email)
            && !empty($params)
            && $captchaModel->isRequired()
            && !$captchaModel->isCorrect($this->_getCaptchaString($controller->getRequest(), $formId))
        ) {
            $this->_getBackendSession()->setEmail((string) $controller->getRequest()->getPost('email'));
            $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
            $this->_getBackendSession()->addError(Mage::helper('captcha')->__('Incorrect CAPTCHA.'));
            $controller->getResponse()->setRedirect(Mage::getUrl('*/*/forgotpassword'));
        }

        return $this;
    }

    /**
     * Reset Attempts For Frontend
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function resetAttemptForFrontend($observer)
    {
        return $this->_resetAttempt($observer->getModel()->getEmail());
    }

    /**
     * Reset Attempts For Backend
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function resetAttemptForBackend($observer)
    {
        return $this->_resetAttempt($observer->getUser()->getUsername());
    }

    /**
     * Delete Unnecessary logged attempts
     *
     * @return $this
     */
    public function deleteOldAttempts()
    {
        Mage::getResourceModel('captcha/log')->deleteOldAttempts();
        return $this;
    }

    /**
     * Delete Expired Captcha Images
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function deleteExpiredImages()
    {
        foreach (Mage::app()->getWebsites(true) as $website) {
            $timeout = (int) Mage::helper('captcha')->getConfigNode('timeout', $website->getDefaultStore());
            $expire = Carbon::now()->subMinutes($timeout)->getTimestamp();
            $imageDirectory = Mage::helper('captcha')->getImgDir($website);
            foreach (new DirectoryIterator($imageDirectory) as $file) {
                if ($file->isFile() && pathinfo($file->getFilename(), PATHINFO_EXTENSION) === 'png' && $file->getMTime() < $expire) {
                    unlink($file->getPathname());
                }
            }
        }

        return $this;
    }

    /**
     * Reset Attempts
     *
     * @param  string $login
     * @return $this
     */
    protected function _resetAttempt($login)
    {
        Mage::getResourceModel('captcha/log')->deleteUserAttempts($login);
        return $this;
    }

    /**
     * The quote's checkout method, as the deprecated Mage_Sales_Model_Quote::getCheckoutMethod() returns it
     */
    protected function getQuoteCheckoutMethod(Mage_Sales_Model_Quote $quote): string
    {
        return Mage::helper('checkout')->getQuoteCheckoutMethod($quote);
    }

    /**
     * Get Captcha String
     *
     * @param  Mage_Core_Controller_Request_Http $request
     * @param  string                            $formId
     * @return string
     */
    protected function _getCaptchaString($request, $formId)
    {
        $captchaParams = $request->getPost(Mage_Captcha_Helper_Data::INPUT_NAME_FIELD_VALUE);
        return $captchaParams[$formId] ?? '';
    }

    /**
     * Check Captcha On Share Wishlist Page
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function checkWishlistSharing($observer)
    {
        $formId = 'wishlist_sharing';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        if ($captchaModel->isRequired()) {
            $controller = $observer->getControllerAction();
            $request = $controller->getRequest();
            if (!$captchaModel->isCorrect($this->_getCaptchaString($request, $formId))) {
                Mage::getSingleton('wishlist/session')->addError(Mage::helper('captcha')->__('Incorrect CAPTCHA.'));
                $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                Mage::getSingleton('wishlist/session')->setSharingForm($request->getPost());
                $wishlistId = (int) $request->getParam('wishlist_id');
                $controller->getResponse()
                    ->setRedirect(Mage::getUrl('wishlist/index/share/wishlist_id/' . $wishlistId));
            }
        }

        return $this;
    }

    /**
     * Check Captcha On Email Product To A Friend Page
     *
     * @param  Varien_Event_Observer $observer
     * @return $this
     */
    public function checkSendfriendSend($observer)
    {
        $formId = 'sendfriend_send';
        /** @var Mage_Captcha_Model_Zend $captchaModel */
        $captchaModel = Mage::helper('captcha')->getCaptcha($formId);
        if ($captchaModel->isRequired()) {
            $controller = $observer->getControllerAction();
            $request = $controller->getRequest();
            if (!$captchaModel->isCorrect($this->_getCaptchaString($request, $formId))) {
                Mage::getSingleton('catalog/session')->addError(Mage::helper('captcha')->__('Incorrect CAPTCHA.'));
                $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                Mage::getSingleton('catalog/session')->setFormData($request->getPost());
                $sendId = (int) $request->getParam('id');
                $catId = $request->getParam('cat_id');
                if ($catId !== null) {
                    $sendId .= '/cat_id/' . (int) $catId;
                }

                $controller->getResponse()->setRedirect(Mage::getUrl('*/*/send/id/' . $sendId));
            }
        }

        return $this;
    }
}
