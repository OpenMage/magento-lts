<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * Manage OAuth 2.0 clients
 *
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Adminhtml_Oauth2_ClientController extends Mage_Adminhtml_Controller_Action
{
    public const ADMIN_RESOURCE = 'system/api/oauth2_client';

    protected const SESSION_FORM_DATA = 'oauth2_client_data';

    /**
     * @inheritDoc
     */
    #[Override]
    public function preDispatch()
    {
        $this->_setForcedFormKeyActions(['delete', 'regenerateSecret', 'revokeTokens']);
        $this->_title($this->__('System'))
            ->_title($this->__('Web Services'))
            ->_title($this->__('OAuth 2.0 Clients'));

        return parent::preDispatch();
    }

    public function indexAction(): void
    {
        $this->loadLayout();
        $this->_setActiveMenu('system/api/oauth2_client');
        $this->renderLayout();
    }

    public function gridAction(): void
    {
        $this->loadLayout();
        $this->renderLayout();
    }

    public function newAction(): void
    {
        $this->_forward('edit');
    }

    public function editAction(): void
    {
        $client = $this->_initClient();
        if (!$client instanceof Mage_Oauth2_Model_Client) {
            return;
        }

        $formData = $this->_getSession()->getData(self::SESSION_FORM_DATA, true);
        if (is_array($formData)) {
            $client->addData(array_intersect_key($formData, array_flip(['name', 'admin_user_id', 'is_active'])));
        }

        $this->_title((int) $client->getId() > 0 ? $client->getName() : $this->__('New Client'));
        $this->loadLayout();
        $this->_setActiveMenu('system/api/oauth2_client');
        $this->renderLayout();
    }

    public function saveAction(): void
    {
        $client = $this->_initClient();
        if (!$client instanceof Mage_Oauth2_Model_Client || !$this->_isPostWithValidPassword($client)) {
            return;
        }

        $request = $this->getRequest();
        $adminUserId = (int) $request->getPost('admin_user_id', 0);
        $client->setName(trim((string) $request->getPost('name', '')))
            ->setIsActive((int) $request->getPost('is_active', 0))
            ->setAdminUserId($adminUserId > 0 ? $adminUserId : null);

        try {
            $this->_validateClient($client);
            $isNew = (int) $client->getId() === 0;
            $secret = $isNew ? $client->generateSecret() : null;
            $client->save();

            $this->_getSession()->addSuccess($this->__('The client has been saved.'));
            if ($secret !== null) {
                $this->_addSecretNotice($client, $secret);
            }

            $this->_redirect('*/*/edit', ['id' => $client->getId()]);
            return;
        } catch (Mage_Core_Exception $exception) {
            $this->_getSession()->addError($exception->getMessage());
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_getSession()->addError($this->__('An error occurred while saving the client.'));
        }

        $this->_getSession()->setData(self::SESSION_FORM_DATA, $request->getPost());
        $this->_redirectToEdit($client);
    }

    public function regenerateSecretAction(): void
    {
        $client = $this->_initClient();
        if (!$client instanceof Mage_Oauth2_Model_Client || (int) $client->getId() === 0 || !$this->_isPostWithValidPassword($client)) {
            return;
        }

        try {
            $secret = $client->generateSecret();
            $client->save();
            $this->_getSession()->addSuccess($this->__('A new client secret has been generated and the existing access tokens have been revoked.'));
            $this->_addSecretNotice($client, $secret);
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_getSession()->addError($this->__('An error occurred while generating the client secret.'));
        }

        $this->_redirectToEdit($client);
    }

    public function revokeTokensAction(): void
    {
        $client = $this->_initClient();
        if (!$client instanceof Mage_Oauth2_Model_Client || (int) $client->getId() === 0 || !$this->_isPostWithValidPassword($client)) {
            return;
        }

        try {
            $count = $client->revokeTokens();
            $this->_getSession()->addSuccess($this->__('%d access token(s) have been revoked.', $count));
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_getSession()->addError($this->__('An error occurred while revoking the access tokens.'));
        }

        $this->_redirectToEdit($client);
    }

    public function deleteAction(): void
    {
        $client = $this->_initClient();
        if (!$client instanceof Mage_Oauth2_Model_Client || (int) $client->getId() === 0 || !$this->_isPostWithValidPassword($client)) {
            return;
        }

        try {
            $client->delete();
            $this->_getSession()->addSuccess($this->__('The client has been deleted.'));
        } catch (Exception $exception) {
            Mage::logException($exception);
            $this->_getSession()->addError($this->__('An error occurred while deleting the client.'));
            $this->_redirectToEdit($client);
            return;
        }

        $this->_redirect('*/*/index');
    }

    /**
     * Load the client from the "id" parameter, or a new one when there is none; redirects and returns null when not found
     */
    protected function _initClient(): ?Mage_Oauth2_Model_Client
    {
        /** @var Mage_Oauth2_Model_Client $client */
        $client = Mage::getModel('oauth2/client');
        $id = (int) $this->getRequest()->getParam('id');

        if ($id > 0) {
            $client->load($id);
            if ((int) $client->getId() === 0) {
                $this->_getSession()->addError($this->__('This client no longer exists.'));
                $this->_redirect('*/*/index');
                return null;
            }
        }

        Mage::register('current_oauth2_client', $client);

        return $client;
    }

    /**
     * Every change needs a POST with the form key and the current admin password, like the OAuth 1.0a consumers
     */
    protected function _isPostWithValidPassword(Mage_Oauth2_Model_Client $client): bool
    {
        $request = $this->getRequest();
        if (!$request->isPost() || !$this->_validateFormKey()) {
            $this->_getSession()->addError($this->__('Invalid form key. Please refresh the page.'));
            $this->_redirectToEdit($client);
            return false;
        }

        $result = $this->_validateCurrentPassword((string) $request->getPost('current_password', ''));
        $request->setPost('current_password');
        if (is_array($result)) {
            foreach ($result as $error) {
                $this->_getSession()->addError($error);
            }

            $this->_getSession()->setData(self::SESSION_FORM_DATA, $request->getPost());
            $this->_redirectToEdit($client);
            return false;
        }

        return true;
    }

    /**
     * @throws Mage_Core_Exception
     */
    protected function _validateClient(Mage_Oauth2_Model_Client $client): void
    {
        if ($client->getName() === '') {
            Mage::throwException($this->__('The client name is required.'));
        }

        /** @var Mage_Oauth2_Model_Source_AdminUser $source */
        $source = Mage::getModel('oauth2/source_adminUser');
        if (!array_key_exists((int) $client->getAdminUserId(), $source->toOptionHash())) {
            Mage::throwException($this->__('Select an active admin user who has a REST role.'));
        }
    }

    protected function _addSecretNotice(Mage_Oauth2_Model_Client $client, #[SensitiveParameter] string $secret): void
    {
        /** @var Mage_Core_Helper_Data $coreHelper */
        $coreHelper = Mage::helper('core');
        $this->_getSession()->addNotice(
            $this->__(
                'Client ID: %s. Client secret: %s. Copy the secret now; it is stored only as a hash and cannot be shown again.',
                $coreHelper->escapeHtml($client->getClientId()),
                $coreHelper->escapeHtml($secret),
            ),
        );
    }

    protected function _redirectToEdit(Mage_Oauth2_Model_Client $client): void
    {
        if ((int) $client->getId() > 0) {
            $this->_redirect('*/*/edit', ['id' => $client->getId()]);
        } else {
            $this->_redirect('*/*/new');
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _isAllowed(): bool
    {
        $action = strtolower($this->getRequest()->getActionName());
        $resource = match ($action) {
            'index', 'grid' => self::ADMIN_RESOURCE,
            'delete' => self::ADMIN_RESOURCE . '/delete',
            default => self::ADMIN_RESOURCE . '/edit',
        };

        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');

        return $session->isAllowed($resource);
    }
}
