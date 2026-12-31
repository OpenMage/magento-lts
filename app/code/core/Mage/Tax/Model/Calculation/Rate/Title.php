<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Tax
 */
/**
 * Tax Rate Title Model
 *
 * @package    Mage_Tax
 *
 * @method Mage_Tax_Model_Resource_Calculation_Rate_Title            _getResource()
 * @method Mage_Tax_Model_Resource_Calculation_Rate_Title_Collection getCollection()
 * @method Mage_Tax_Model_Resource_Calculation_Rate_Title            getResource()
 * @method Mage_Tax_Model_Resource_Calculation_Rate_Title_Collection getResourceCollection()
 * @method $this                                                     setStoreId(int $value)
 * @method $this                                                     setTaxCalculationRateId(int $value)
 * @method $this                                                     setValue(string $value)
 */
class Mage_Tax_Model_Calculation_Rate_Title extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('tax/calculation_rate_title');
    }

    /**
     * @param  int   $rateId
     * @return $this
     */
    public function deleteByRateId($rateId)
    {
        $this->getResource()->deleteByRateId($rateId);
        return $this;
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|int
     */
    public function getTaxCalculationRateId()
    {
        return $this->getDataByKey('tax_calculation_rate_id');
    }
    /**
     * @return null|string
     */
    public function getValue()
    {
        return $this->getDataByKey('value');
    }
}
