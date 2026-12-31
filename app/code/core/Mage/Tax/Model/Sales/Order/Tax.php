<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Tax
 */
/**
 * @package    Mage_Tax
 *
 * @method Mage_Tax_Model_Resource_Sales_Order_Tax            _getResource()
 * @method Mage_Tax_Model_Resource_Sales_Order_Tax_Collection getCollection()
 * @method Mage_Tax_Model_Resource_Sales_Order_Tax            getResource()
 * @method Mage_Tax_Model_Resource_Sales_Order_Tax_Collection getResourceCollection()
 * @method $this                                              setAmount(float $value)
 * @method $this                                              setBaseAmount(float $value)
 * @method $this                                              setBaseRealAmount(float $value)
 * @method $this                                              setCode(string $value)
 * @method $this                                              setHidden(int $value)
 * @method $this                                              setOrderId(int $value)
 * @method $this                                              setPercent(float $value)
 * @method $this                                              setPosition(int $value)
 * @method $this                                              setPriority(int $value)
 * @method $this                                              setProcess(int $value)
 * @method $this                                              setTitle(string $value)
 */
class Mage_Tax_Model_Sales_Order_Tax extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('tax/sales_order_tax');
    }
    /**
     * @return null|float
     */
    public function getAmount()
    {
        return $this->getDataByKey('amount');
    }
    /**
     * @return null|float
     */
    public function getBaseAmount()
    {
        return $this->getDataByKey('base_amount');
    }
    /**
     * @return null|float
     */
    public function getBaseRealAmount()
    {
        return $this->getDataByKey('base_real_amount');
    }
    /**
     * @return null|string
     */
    public function getCode()
    {
        return $this->getDataByKey('code');
    }
    /**
     * @return null|int
     */
    public function getHidden()
    {
        return $this->getDataByKey('hidden');
    }
    /**
     * @return null|int
     */
    public function getOrderId()
    {
        return $this->getDataByKey('order_id');
    }
    /**
     * @return null|float
     */
    public function getPercent()
    {
        return $this->getDataByKey('percent');
    }
    /**
     * @return null|int
     */
    public function getPosition()
    {
        return $this->getDataByKey('position');
    }
    /**
     * @return null|int
     */
    public function getPriority()
    {
        return $this->getDataByKey('priority');
    }
    /**
     * @return null|int
     */
    public function getProcess()
    {
        return $this->getDataByKey('process');
    }
    /**
     * @return null|string
     */
    public function getTitle()
    {
        return $this->getDataByKey('title');
    }
}
