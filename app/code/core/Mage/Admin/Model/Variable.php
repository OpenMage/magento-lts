<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */
/**
 * Class Mage_Admin_Model_Variable
 *
 * @package    Mage_Admin
 *
 * @method Mage_Admin_Model_Resource_Variable            _getResource()
 * @method Mage_Admin_Model_Resource_Variable_Collection getCollection()
 * @method Mage_Admin_Model_Resource_Variable            getResource()
 * @method Mage_Admin_Model_Resource_Variable_Collection getResourceCollection()
 */
class Mage_Admin_Model_Variable extends Mage_Core_Model_Abstract
{
    public const VARIABLE_NAME_REGEX = '/^[-_a-zA-Z0-9\/]*$/';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('admin/variable');
    }

    /**
     * @return array|true
     * @throws Exception
     */
    public function validate()
    {
        $validator  = $this->getValidationHelper();
        $violations = new ArrayObject();

        $variableName = $this->getVariableName();

        $violations->append($validator->validateNotEmpty(
            value: $variableName,
            message: Mage::helper('adminhtml')->__('Variable Name is required field.'),
        ));

        $violations->append($validator->validateRegex(
            value: $variableName,
            pattern: self::VARIABLE_NAME_REGEX,
            message: Mage::helper('adminhtml')->__('Variable Name is incorrect.'),
        ));

        // {{config}} never prints such a path, see Mage_Core_Model_Email_Template_Filter::configDirective()
        $isEncrypted = (string) $this->getIsAllowed() === '1'
            && is_string($variableName)
            && preg_match(self::VARIABLE_NAME_REGEX, $variableName) === 1
            && $this->isPathEncrypted($variableName);
        $violations->append($validator->validateIdentical(
            value: $isEncrypted,
            compare: false,
            message: Mage::helper('adminhtml')->__('This configuration path holds an encrypted value and cannot be allowed.'),
        ));

        $violations->append($validator->validateChoice(
            value: $this->getIsAllowed(),
            choices: ['0', '1'],
            message: Mage::helper('adminhtml')->__('Is Allowed is required field.'),
        ));

        $errors = $validator->getErrorMessages($violations);
        if (!$errors instanceof ArrayObject) {
            return true;
        }

        return (array) $errors;
    }

    /**
     * Check is config directive with given path can be parsed via configDirective method
     *
     * @param  string $path
     * @return bool
     */
    public function isPathAllowed($path)
    {
        return Mage::helper('admin/variable')->isPathAllowed($path);
    }

    /**
     * Whether a config path holds an encrypted value, or is a group that contains one
     *
     * @see Mage_Adminhtml_Model_Email_PathValidator::isValid()
     */
    public function isPathEncrypted(mixed $path): bool
    {
        if (!is_string($path) || trim($path, '/') === '') {
            return false;
        }

        /** @var Mage_Adminhtml_Model_Email_PathValidator $pathValidator */
        $pathValidator = Mage::getModel('adminhtml/email_pathValidator');

        return $pathValidator->isValid($path);
    }
    /**
     * @return null|string
     */
    public function getIsAllowed()
    {
        return $this->getDataByKey('is_allowed');
    }
    /**
     * @return null|string
     */
    public function getVariableName()
    {
        return $this->getDataByKey('variable_name');
    }
}
