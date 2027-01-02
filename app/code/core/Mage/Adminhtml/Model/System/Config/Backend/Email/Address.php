<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

use Symfony\Component\Validator\Constraints\Email;

/**
 * System config email field backend model
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Model_System_Config_Backend_Email_Address extends Mage_Core_Model_Config_Data
{
    /**
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        $email = $this->getValue();

        // The address can become the sendmail envelope sender (-f), so it must also pass the stricter Return-Path check
        $validator = $this->getValidationHelper();
        if (!Mage_Core_Model_Email_Transport::isValidReturnPath($email)
            || $validator->validateEmail(value: $email, mode: Email::VALIDATION_MODE_HTML5)->count() > 0
        ) {
            Mage::throwException(Mage::helper('adminhtml')->__('Invalid email address "%s".', $email));
        }

        return $this;
    }
}
