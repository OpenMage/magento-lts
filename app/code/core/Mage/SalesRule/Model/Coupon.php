<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_SalesRule
 */
/**
 * SalesRule Coupon Model
 *
 * @package    Mage_SalesRule
 *
 * @method Mage_SalesRule_Model_Resource_Coupon            _getResource()
 * @method Mage_SalesRule_Model_Resource_Coupon_Collection getCollection()
 * @method Mage_SalesRule_Model_Resource_Coupon            getResource()
 * @method Mage_SalesRule_Model_Resource_Coupon_Collection getResourceCollection()
 * @method $this                                           setCode(string $value)
 * @method $this                                           setExpirationDate(string|Zend_Date $value)
 * @method $this                                           setIsPrimary(int $value)
 * @method $this                                           setRuleId(int $value)
 * @method $this                                           setTimesUsed(int $value)
 * @method $this                                           setType(int $value)
 * @method $this                                           setUsageLimit(int $value)
 * @method $this                                           setUsagePerCustomer(int $value)
 */
class Mage_SalesRule_Model_Coupon extends Mage_Core_Model_Abstract
{
    /**
     * Coupon's owner rule instance
     *
     * @var Mage_SalesRule_Model_Rule
     */
    protected $_rule;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->_init('salesrule/coupon');
    }

    /**
     * Processing object before save data
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        if (!$this->getRuleId() && $this->_rule instanceof Mage_SalesRule_Model_Rule) {
            $this->setRuleId($this->_rule->getId());
        }

        return parent::_beforeSave();
    }

    /**
     * Set rule instance
     *
     * @return $this
     */
    public function setRule(Mage_SalesRule_Model_Rule $rule)
    {
        $this->_rule = $rule;
        return $this;
    }

    /**
     * Load primary coupon for specified rule
     *
     * @param  int|Mage_SalesRule_Model_Rule $rule
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function loadPrimaryByRule($rule)
    {
        $this->getResource()->loadPrimaryByRule($this, $rule);
        return $this;
    }

    /**
     * Load Shopping Cart Price Rule by coupon code
     *
     * @param  string              $couponCode
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function loadByCode($couponCode)
    {
        $this->load($couponCode, 'code');
        return $this;
    }
    /**
     * @return null|string
     */
    public function getCode()
    {
        return $this->getDataByKey('code');
    }
    /**
     * @return null|(string | Zend_Date)
     */
    public function getExpirationDate()
    {
        return $this->getDataByKey('expiration_date');
    }
    /**
     * @return null|int
     */
    public function getIsPrimary()
    {
        return $this->getDataByKey('is_primary');
    }
    /**
     * @return null|int
     */
    public function getRuleId()
    {
        return $this->getDataByKey('rule_id');
    }
    /**
     * @return null|int
     */
    public function getTimesUsed()
    {
        return $this->getDataByKey('times_used');
    }
    /**
     * @return null|int
     */
    public function getType()
    {
        return $this->getDataByKey('type');
    }
    /**
     * @return null|int
     */
    public function getUsageLimit()
    {
        return $this->getDataByKey('usage_limit');
    }
    /**
     * @return null|int
     */
    public function getUsagePerCustomer()
    {
        return $this->getDataByKey('usage_per_customer');
    }
}
