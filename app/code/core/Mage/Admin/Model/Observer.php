<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */

/**
 * Admin observer model
 *
 * @package    Mage_Admin
 */
class Mage_Admin_Model_Observer
{
    public const FLAG_NO_LOGIN = 'no-login';

    /**
     * Handler for controller_action_predispatch event
     *
     * @param  Varien_Event_Observer $observer
     * @return void
     */
    public function actionPreDispatchAdmin($observer)
    {
        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');

        $request = Mage::app()->getRequest();
        $user = $session->getUser();

        $requestedActionName = strtolower($request->getActionName());
        $openActions = [
            'forgotpassword',
            'resetpassword',
            'resetpasswordpost',
            'logout',
            'refresh', // captcha refresh
        ];
        if (in_array($requestedActionName, $openActions, true)) {
            $request->setDispatched(true);
        } else {
            if ($user) {
                $user->reload();
                if ($user->getId() && !$this->_isSessionUserAllowed($session, $user)) {
                    $this->_logoutSessionUser($session);
                    $user = null;
                }
            }

            if (!$user || !$user->getId()) {
                if ($request->getPost('login')) {
                    /** @var Mage_Core_Model_Session $coreSession */
                    $coreSession = Mage::getSingleton('core/session');

                    if ($coreSession->validateFormKey($request->getPost('form_key'))) {
                        $postLogin = $request->getPost('login');
                        // Never trust the shape of the posted data: only plain strings are valid credentials
                        $username = is_array($postLogin) && isset($postLogin['username']) && is_string($postLogin['username'])
                            ? $postLogin['username'] : '';
                        $password = is_array($postLogin) && isset($postLogin['password']) && is_string($postLogin['password'])
                            ? $postLogin['password'] : '';
                        $session->login($username, $password, $request);
                        $request->setPost('login');
                    } elseif (!$request->getParam('messageSent')) {
                        Mage::getSingleton('adminhtml/session')->addError(
                            Mage::helper('adminhtml')->__('Invalid Form Key. Please refresh the page.'),
                        );
                        $request->setParam('messageSent', true);
                    }

                    $coreSession->renewFormKey();
                }

                if (!$request->getInternallyForwarded()) {
                    $request->setInternallyForwarded();
                    if ($request->getParam('isIframe')) {
                        $request->setParam('forwarded', true)
                            ->setControllerName('index')
                            ->setActionName('deniedIframe')
                            ->setDispatched(false);
                    } elseif ($request->getParam('isAjax')) {
                        $request->setParam('forwarded', true)
                            ->setControllerName('index')
                            ->setActionName('deniedJson')
                            ->setDispatched(false);
                    } else {
                        $request->setParam('forwarded', true)
                            ->setRouteName('adminhtml')
                            ->setControllerName('index')
                            ->setActionName('login')
                            ->setDispatched(false);
                    }

                    return;
                }
            }
        }

        $session->refreshAcl();
    }

    /**
     * Whether the freshly reloaded session user may still use the admin panel
     *
     * Applies the checks that login applies (Mage_Admin_Model_User::authenticate()) on every request,
     * so that deactivating a user or removing its role also ends the sessions it already has.
     */
    protected function _isSessionUserAllowed(Mage_Admin_Model_Session $session, Mage_Admin_Model_User $user): bool
    {
        if ((int) $user->getIsActive() !== 1) {
            return false;
        }

        // A user without a role has no ACL role once the ACL is rebuilt after the role change
        $session->refreshAcl($user);
        $acl = $session->getAcl();

        return $acl && $acl->hasRole($user->getAclRole());
    }

    /**
     * End the session of a user that may no longer use the admin panel
     */
    protected function _logoutSessionUser(Mage_Admin_Model_Session $session): void
    {
        $session->unsetAll();
        $session->renewSession();
        Mage::getSingleton('adminhtml/session')->addError(
            Mage::helper('adminhtml')->__('You did not sign in correctly or your account is temporarily disabled.'),
        );
    }

    /**
     * Unset session first visit flag after displaying page
     *
     * @param  Varien_Event_Observer $event
     * @return void
     */
    #[Deprecated(message: 'after 1.4.0.1, logic moved to admin session')]
    public function actionPostDispatchAdmin($event) {}

    /**
     * Validate admin password and upgrade hash version
     *
     * @param  Varien_Event_Observer $observer
     * @return void
     */
    public function actionAdminAuthenticate($observer)
    {
        $password = $observer->getEvent()->getPassword();
        $user = $observer->getEvent()->getUser();
        $authResult = $observer->getEvent()->getResult();

        if (!$authResult) {
            return;
        }

        if (!(bool) $user->getPasswordUpgraded()
            && !Mage::helper('core')->getEncryptor()->validateHashByVersion(
                $password,
                $user->getPassword(),
                Mage_Core_Model_Encryption::HASH_VERSION_SHA256,
            )
        ) {
            $user
                ->setNewPassword($password)->setForceNewPassword(true)
                ->save();
            $user->setPasswordUpgraded(true);
        }
    }
}
