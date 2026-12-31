<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */
/**
 * Class Mage_Admin_Model_Block
 *
 * @package    Mage_Adminhtml
 *
 * @method Mage_Admin_Model_Resource_Block            _getResource()
 * @method Mage_Admin_Model_Resource_Block_Collection getCollection()
 * @method Mage_Admin_Model_Resource_Block            getResource()
 * @method Mage_Admin_Model_Resource_Block_Collection getResourceCollection()
 */
class Mage_Admin_Model_Block extends Mage_Core_Model_Abstract
{
    /**
     * A block type is "group/class": the class resolver ignores any further "/" segment
     */
    public const BLOCK_NAME_REGEX = '/^[-_a-zA-Z0-9]+\/[-_a-zA-Z0-9]+$/';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->_init('admin/block');
    }

    /**
     * @return array|true
     * @throws Exception
     */
    public function validate()
    {
        $validator  = $this->getValidationHelper();
        $violations = new ArrayObject();

        $blockName  = $this->getBlockName();

        $violations->append($validator->validateNotEmpty(
            value: $blockName,
            message: Mage::helper('adminhtml')->__('Block Name is required field.'),
        ));

        // compared on the class the name resolves to, see Mage_Admin_Model_Resource_Block::isBlockTypeDisallowed()
        $isDisallowed = is_string($blockName)
            && preg_match(self::BLOCK_NAME_REGEX, $blockName) === 1
            && $this->_getResource()->isBlockTypeDisallowed($blockName);
        $violations->append($validator->validateIdentical(
            value: $isDisallowed,
            compare: false,
            message: Mage::helper('adminhtml')->__('Block Name is disallowed.'),
        ));

        $violations->append($validator->validateRegex(
            value: $blockName,
            pattern: self::BLOCK_NAME_REGEX,
            message: Mage::helper('adminhtml')->__('Block Name is incorrect.'),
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
     * Check is block with such type allowed for parsing via blockDirective method
     *
     * @param  string $type
     * @return bool
     */
    public function isTypeAllowed($type)
    {
        return Mage::helper('admin/block')->isTypeAllowed($type);
    }
    /**
     * @return null|string
     */
    public function getBlockName()
    {
        return $this->getDataByKey('block_name');
    }
    /**
     * @return null|string
     */
    public function getIsAllowed()
    {
        return $this->getDataByKey('is_allowed');
    }
}
