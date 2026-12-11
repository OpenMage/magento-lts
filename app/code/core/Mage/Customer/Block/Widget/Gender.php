<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Customer
 */

/**
 * Block to render customer's gender attribute
 *
 * @package    Mage_Customer
 * 
 * @method string getGender()
 */
class Mage_Customer_Block_Widget_Gender extends Mage_Customer_Block_Widget_Abstract
{
    /**
     * Initialize block
     */
    #[Override]
    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('customer/widget/gender.phtml');
    }

    /**
     * Check if gender attribute enabled in system
     *
     * @return bool
     */
    public function isEnabled()
    {
        $attribute = $this->_getAttribute('gender');
        return $attribute === false ? false : (bool) $attribute->getIsVisible();
    }

    /**
     * Check if gender attribute marked as required
     *
     * @return bool
     */
    public function isRequired()
    {
        $attribute = $this->_getAttribute('gender');
        return $attribute === false ? false : (bool) $attribute->getIsRequired();
    }

    /**
     * Get current customer from session
     *
     * @return Mage_Customer_Model_Customer
     */
    public function getCustomer()
    {
        return Mage::getSingleton('customer/session')->getCustomer();
    }

    /**
     * @return array{'label': string, 'value': string}[]
     */
    public function getAllOptions(): array
    {
        $attribute = $this->_getAttribute('gender');
        return $attribute === false ? [] : $attribute->getSource()->getAllOptions();
    }
}
