<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Block_Adminhtml_Client_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'oauth2';
        $this->_controller = 'adminhtml_client';
        parent::__construct();

        $client = $this->getClient();
        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');
        $confirm = Mage::helper('core')->jsQuoteEscape($this->__('Are you sure you want to do this?'));

        $this->_updateButton(self::BUTTON_TYPE_SAVE, 'label', $this->__('Save Client'));

        if ((int) $client->getId() === 0) {
            $this->_removeButton(self::BUTTON_TYPE_DELETE);
            return;
        }

        // These actions post the form so the current admin password travels with them
        $this->_updateButton(self::BUTTON_TYPE_DELETE, 'onclick', $this->_getSubmitScript('*/*/delete', $confirm));
        if (!$session->isAllowed('system/api/oauth2_client/delete')) {
            $this->_removeButton(self::BUTTON_TYPE_DELETE);
        }

        $this->_addButton('regenerate_secret', [
            'label'   => $this->__('Regenerate Secret'),
            'onclick' => $this->_getSubmitScript('*/*/regenerateSecret', $confirm),
        ], -1);

        $this->_addButton('revoke_tokens', [
            'label'   => $this->__('Revoke All Tokens'),
            'onclick' => $this->_getSubmitScript('*/*/revokeTokens', $confirm),
        ], -1);
    }

    public function getClient(): Mage_Oauth2_Model_Client
    {
        /** @var Mage_Oauth2_Model_Client $client */
        $client = Mage::registry('current_oauth2_client');

        return $client;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHeaderText()
    {
        $client = $this->getClient();
        if ((int) $client->getId() > 0) {
            return $this->__("Edit Client '%s'", $this->escapeHtml($client->getName()));
        }

        return $this->__('New Client');
    }

    protected function _getSubmitScript(string $route, string $confirm): string
    {
        $url = $this->getUrl($route, ['id' => $this->getClient()->getId()]);

        // Plain form submit: client-side validation would block these actions when the linked admin user
        // has lost its REST role and drops out of the required select; the server still checks the password
        return sprintf(
            "if (confirm('%s')) { var form = $('edit_form'); form.action = '%s'; form.submit(); } return false;",
            $confirm,
            $url,
        );
    }
}
