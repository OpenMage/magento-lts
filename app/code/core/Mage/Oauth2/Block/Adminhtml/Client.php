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
class Mage_Oauth2_Block_Adminhtml_Client extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'oauth2';
        $this->_controller = 'adminhtml_client';
        $this->_headerText = $this->__('OAuth 2.0 Clients');
        $this->_addButtonLabel = $this->__('Add New Client');
        parent::__construct();

        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');
        if (!$session->isAllowed('system/api/oauth2_client/edit')) {
            $this->_removeButton(self::BUTTON_TYPE_ADD);
        }
    }
}
