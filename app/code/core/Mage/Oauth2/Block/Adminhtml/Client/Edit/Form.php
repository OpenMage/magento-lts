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
class Mage_Oauth2_Block_Adminhtml_Client_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function _prepareForm()
    {
        /** @var Mage_Oauth2_Model_Client $client */
        $client = Mage::registry('current_oauth2_client');

        $form = new Varien_Data_Form([
            'id'     => 'edit_form',
            'action' => $this->getUrl('*/*/save', ['id' => $client->getId()]),
            'method' => 'post',
        ]);

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $this->__('Client Information'),
            'class'  => 'fieldset-wide',
        ]);

        $fieldset->addField('name', 'text', [
            'name'     => 'name',
            'label'    => $this->__('Name'),
            'title'    => $this->__('Name'),
            'required' => true,
        ]);

        if ((int) $client->getId() > 0) {
            $fieldset->addField('client_id', 'note', [
                'label' => $this->__('Client ID'),
                'text'  => $this->escapeHtml($client->getClientId()),
            ]);
        }

        /** @var Mage_Oauth2_Model_Source_AdminUser $adminUsers */
        $adminUsers = Mage::getModel('oauth2/source_adminUser');
        $fieldset->addField('admin_user_id', 'select', [
            'name'     => 'admin_user_id',
            'label'    => $this->__('Admin User'),
            'title'    => $this->__('Admin User'),
            'required' => true,
            'values'   => $adminUsers->toOptionArray(),
            'note'     => $this->__('The client acts as this admin user; the REST role of the user decides what its tokens may access.'),
        ]);

        $fieldset->addField('is_active', 'select', [
            'name'    => 'is_active',
            'label'   => $this->__('Status'),
            'title'   => $this->__('Status'),
            'values'  => [1 => $this->__('Active'), 0 => $this->__('Inactive')],
            'note'    => $this->__('Deactivating the client revokes its access tokens.'),
        ]);

        $fieldset->addField('current_password', 'obscure', [
            'name'     => 'current_password',
            'label'    => $this->__('Current Admin Password'),
            'title'    => $this->__('Current Admin Password'),
            'required' => true,
        ]);

        $values = $client->getData();
        if ((int) $client->getId() === 0) {
            $values['is_active'] ??= 1;
        }

        unset($values['secret_hash']);
        $form->setValues($values);
        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
