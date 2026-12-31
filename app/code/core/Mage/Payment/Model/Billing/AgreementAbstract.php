<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Payment
 */
/**
 * Billing Agreement abstract class
 *
 * @package    Mage_Payment
 */
abstract class Mage_Payment_Model_Billing_AgreementAbstract extends Mage_Core_Model_Abstract
{
    /**
     * Payment method instance
     *
     * @var null|Mage_Payment_Model_Method_Abstract
     */
    protected $_paymentMethodInstance = null;

    /**
     * Billing Agreement Errors
     *
     * @var array
     */
    protected $_errors = [];

    /**
     * Init billing agreement
     */
    abstract public function initToken();

    /**
     * Verify billing agreement details
     */
    abstract public function verifyToken();

    /**
     * Create billing agreement
     */
    abstract public function place();

    /**
     * Cancel billing agreement
     */
    abstract public function cancel();

    /**
     * Retrieve payment method instance
     *
     * @return null|Mage_Payment_Model_Method_Abstract
     */
    public function getPaymentMethodInstance()
    {
        $this->_paymentMethodInstance ??= Mage::helper('payment')->getMethodInstance($this->getMethodCode());

        if ($this->_paymentMethodInstance) {
            $this->_paymentMethodInstance->setStore($this->getStoreId());
        }

        return $this->_paymentMethodInstance;
    }

    /**
     * Validate data before save
     *
     * @return bool
     */
    public function isValid()
    {
        $this->_errors = [];
        if (is_null($this->getPaymentMethodInstance()) || !$this->getPaymentMethodInstance()->getCode()) {
            $this->_errors[] = Mage::helper('payment')->__('Payment method code is not set.');
        }

        if (!$this->getReferenceId()) {
            $this->_errors[] = Mage::helper('payment')->__('Reference ID is not set.');
        }

        return $this->_errors === [];
    }

    /**
     * Before save, it's overridden just to make data validation on before save event
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        if ($this->isValid()) {
            return parent::_beforeSave();
        }

        array_unshift($this->_errors, Mage::helper('payment')->__('Unable to save Billing Agreement:'));
        throw new Mage_Core_Exception(implode(' ', $this->_errors));
    }
    /**
     * @return null|string
     */
    public function getMethodCode()
    {
        return $this->getDataByKey('method_code');
    }
    /**
     * @return null|string
     */
    public function getReferenceId()
    {
        return $this->getDataByKey('reference_id');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
}
