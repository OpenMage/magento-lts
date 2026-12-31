<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */
/**
 * @package    Mage_Sales
 *
 * @method Mage_Sales_Model_Resource_Order_Invoice_Comment            _getResource()
 * @method Mage_Sales_Model_Resource_Order_Invoice_Comment_Collection getCollection()
 * @method Mage_Sales_Model_Resource_Order_Invoice_Comment            getResource()
 * @method Mage_Sales_Model_Resource_Order_Invoice_Comment_Collection getResourceCollection()
 * @method $this                                                      setComment(string $value)
 * @method $this                                                      setIsCustomerNotified(int $value)
 * @method $this                                                      setIsVisibleOnFront(int $value)
 * @method $this                                                      setParentId(int $value)
 * @method $this                                                      setStoreId(int $value)
 */
class Mage_Sales_Model_Order_Invoice_Comment extends Mage_Sales_Model_Abstract
{
    /**
     * Invoice instance
     *
     * @var Mage_Sales_Model_Order_Invoice
     */
    protected $_invoice;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('sales/order_invoice_comment');
    }

    /**
     * Declare invoice instance
     *
     * @return $this
     */
    public function setInvoice(Mage_Sales_Model_Order_Invoice $invoice)
    {
        $this->_invoice = $invoice;
        return $this;
    }

    /**
     * Retrieve invoice instance
     *
     * @return Mage_Sales_Model_Order_Invoice
     */
    public function getInvoice()
    {
        return $this->_invoice;
    }

    /**
     * Get store object
     *
     * @return Mage_Core_Model_Store
     */
    public function getStore()
    {
        if ($this->getInvoice()) {
            return $this->getInvoice()->getStore();
        }

        return Mage::app()->getStore();
    }

    /**
     * Before object save
     *
     * @return $this
     */
    #[Override]
    protected function _beforeSave()
    {
        parent::_beforeSave();

        if (!$this->getParentId() && $this->getInvoice()) {
            $this->setParentId($this->getInvoice()->getId());
        }

        return $this;
    }
    /**
     * @return null|string
     */
    public function getComment()
    {
        return $this->getDataByKey('comment');
    }
    /**
     * @return null|int
     */
    public function getIsCustomerNotified()
    {
        return $this->getDataByKey('is_customer_notified');
    }
    /**
     * @return null|int
     */
    public function getIsVisibleOnFront()
    {
        return $this->getDataByKey('is_visible_on_front');
    }
    /**
     * @return null|int
     */
    public function getParentId()
    {
        return $this->getDataByKey('parent_id');
    }
}
