<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Checkout
 */
/**
 * @package    Mage_Checkout
 *
 * @method Mage_Checkout_Model_Resource_Agreement            _getResource()
 * @method Mage_Checkout_Model_Resource_Agreement_Collection getCollection()
 * @method Mage_Checkout_Model_Resource_Agreement            getResource()
 * @method Mage_Checkout_Model_Resource_Agreement_Collection getResourceCollection()
 * @method $this                                             setCheckboxText(string $value)
 * @method $this                                             setContent(string $value)
 * @method $this                                             setContentHeight(string $value)
 * @method $this                                             setIsActive(int $value)
 * @method $this                                             setIsHtml(int $value)
 * @method $this                                             setName(string $value)
 */
class Mage_Checkout_Model_Agreement extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('checkout/agreement');
    }
    /**
     * @return null|string
     */
    public function getCheckboxText()
    {
        return $this->getDataByKey('checkbox_text');
    }
    /**
     * @return null|string
     */
    public function getContent()
    {
        return $this->getDataByKey('content');
    }
    /**
     * @return null|string
     */
    public function getContentHeight()
    {
        return $this->getDataByKey('content_height');
    }
    /**
     * @return null|int
     */
    public function getIsActive()
    {
        return $this->getDataByKey('is_active');
    }
    /**
     * @return null|int
     */
    public function getIsHtml()
    {
        return $this->getDataByKey('is_html');
    }
    /**
     * @return null|string
     */
    public function getName()
    {
        return $this->getDataByKey('name');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
}
