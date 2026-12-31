<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Tax
 */
/**
 * Tax Rule Model
 *
 * @package    Mage_Tax
 *
 * @method Mage_Tax_Model_Resource_Calculation_Rule            _getResource()
 * @method Mage_Tax_Model_Resource_Calculation_Rule_Collection getCollection()
 * @method Mage_Tax_Model_Resource_Calculation_Rule            getResource()
 * @method Mage_Tax_Model_Resource_Calculation_Rule_Collection getResourceCollection()
 * @method $this                                               setCalculateSubtotal(float $value)
 * @method $this                                               setCode(string $value)
 * @method $this                                               setPosition(int $value)
 * @method $this                                               setPriority(int $value)
 */
class Mage_Tax_Model_Calculation_Rule extends Mage_Core_Model_Abstract
{
    /**
     * No references found in the project. Variable kept for backward compatibility
     */
    protected $_ctcs                = null;

    /**
     * No references found in the project. Variable kept for backward compatibility
     */
    protected $_ptcs                = null;

    /**
     * No references found in the project. Variable kept for backward compatibility
     */
    protected $_rates               = null;

    /**
     * No references found in the project. Variable kept for backward compatibility
     */
    protected $_ctcModel            = null;

    /**
     * No references found in the project. Variable kept for backward compatibility
     */
    protected $_ptcModel            = null;

    /**
     * No references found in the project. Variable kept for backward compatibility
     *
     * @var Mage_Tax_Model_Calculation_Rate
     */
    protected $_rateModel           = null;

    /**
     * Holds the tax Calculation model
     *
     * @var null|Mage_Tax_Model_Calculation
     */
    protected $_calculationModel    = null;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('tax/calculation_rule');
    }

    /**
     * After save rule
     * Re - declared for populate rate calculations
     *
     * @return $this
     */
    #[Override]
    protected function _afterSave()
    {
        parent::_afterSave();
        $this->saveCalculationData();
        Mage::dispatchEvent('tax_settings_change_after');
        return $this;
    }

    /**
     * After rule delete
     * redeclared for dispatch tax_settings_change_after event
     *
     * @inheritDoc
     */
    #[Override]
    protected function _afterDelete()
    {
        Mage::dispatchEvent('tax_settings_change_after');
        return parent::_afterDelete();
    }

    /**
     * Saves the Calculation Data
     */
    public function saveCalculationData()
    {
        $ctc = $this->getDataByKey('tax_customer_class');
        $ptc = $this->getDataByKey('tax_product_class');
        $rates = $this->getDataByKey('tax_rate');

        Mage::getSingleton('tax/calculation')->deleteByRuleId($this->getId());
        foreach ($ctc as $customerClass) {
            foreach ($ptc as $productClass) {
                foreach ($rates as $rate) {
                    $dataArray = [
                        'tax_calculation_rule_id'   => $this->getId(),
                        'tax_calculation_rate_id'   => $rate,
                        'customer_tax_class_id'     => $customerClass,
                        'product_tax_class_id'      => $productClass,
                    ];
                    Mage::getSingleton('tax/calculation')->setData($dataArray)->save();
                }
            }
        }
    }

    /**
     * @return null|Mage_Core_Model_Abstract|Mage_Tax_Model_Calculation
     */
    public function getCalculationModel()
    {
        $this->_calculationModel ??= Mage::getSingleton('tax/calculation');

        return $this->_calculationModel;
    }

    /**
     * @return mixed
     */
    public function getRates()
    {
        return $this->getCalculationModel()->getRates($this->getId());
    }

    /**
     * @return mixed
     */
    public function getCustomerTaxClasses()
    {
        return $this->getCalculationModel()->getCustomerTaxClasses($this->getId());
    }

    /**
     * @return mixed
     */
    public function getProductTaxClasses()
    {
        return $this->getCalculationModel()->getProductTaxClasses($this->getId());
    }

    /**
     * Fetches rules by rate, customer tax class and product tax class
     * and product tax class combination
     *
     * @param  array $rateId
     * @param  array $customerTaxClassId
     * @param  array $productTaxClassId
     * @return array
     */
    public function fetchRuleCodes($rateId, $customerTaxClassId, $productTaxClassId)
    {
        return $this->getResource()->fetchRuleCodes($rateId, $customerTaxClassId, $productTaxClassId);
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
     * @return null|string
     */
    public function getTaxCustomerClass()
    {
        return $this->getDataByKey('tax_customer_class');
    }
    /**
     * @return null|string
     */
    public function getTaxProductClass()
    {
        return $this->getDataByKey('tax_product_class');
    }
    /**
     * @return null|float
     */
    public function getTaxRate()
    {
        return $this->getDataByKey('tax_rate');
    }
}
