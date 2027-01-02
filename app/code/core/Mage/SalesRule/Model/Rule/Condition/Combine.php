<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_SalesRule
 */

/**
 * @package    Mage_SalesRule
 */
class Mage_SalesRule_Model_Rule_Condition_Combine extends Mage_Rule_Model_Condition_Combine
{
    public const EARLY_CONDITION_RESULTS = 'salesrule_early_condition_results';

    public function __construct()
    {
        parent::__construct();
        $this->setType('salesrule/rule_condition_combine');
    }

    public function hasCartAmountCondition(): bool
    {
        foreach ($this->getConditions() as $condition) {
            if ($condition instanceof Mage_SalesRule_Model_Rule_Condition_Address && $condition->isCartAmount()) {
                return true;
            }

            if ($condition instanceof self && $condition->hasCartAmountCondition()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Remember the other conditions' results before collectors change the legacy prices and weight.
     * The selected shipping method is checked when the shipping rates have been collected.
     *
     * @param array<int, mixed> $results
     */
    public function collectEarlyConditionResults(Mage_Sales_Model_Quote_Address $address, array &$results): void
    {
        foreach ($this->getConditions() as $condition) {
            if ($condition instanceof self) {
                $condition->collectEarlyConditionResults($address, $results);
                continue;
            }

            if ($condition instanceof Mage_SalesRule_Model_Rule_Condition_Address
                && ($condition->isCartAmount() || $condition->getAttribute() === 'shipping_method')
            ) {
                continue;
            }

            $results[spl_object_id($condition)] = $condition->validate($address);
        }
    }

    #[Override]
    protected function validateChild(Mage_Rule_Model_Condition_Abstract $condition, Varien_Object $object): mixed
    {
        $results = $object->getData(self::EARLY_CONDITION_RESULTS);
        if ($results !== null) {
            $id = spl_object_id($condition);
            if (array_key_exists($id, $results)) {
                return $results[$id];
            }
        }

        return parent::validateChild($condition, $object);
    }

    /**
     * @return array
     */
    #[Override]
    public function getNewChildSelectOptions()
    {
        $addressCondition = Mage::getModel('salesrule/rule_condition_address');
        $addressAttributes = $addressCondition->loadAttributeOptions()->getAttributeOption();
        $attributes = [];
        foreach ($addressAttributes as $code => $label) {
            $attributes[] = ['value' => 'salesrule/rule_condition_address|' . $code, 'label' => $label];
        }

        $conditions = parent::getNewChildSelectOptions();
        $conditions = array_merge_recursive($conditions, [
            ['value' => 'salesrule/rule_condition_product_found', 'label' => Mage::helper('salesrule')->__('Product attribute combination')],
            ['value' => 'salesrule/rule_condition_product_subselect', 'label' => Mage::helper('salesrule')->__('Products subselection')],
            ['value' => 'salesrule/rule_condition_combine', 'label' => Mage::helper('salesrule')->__('Conditions combination')],
            ['label' => Mage::helper('salesrule')->__('Cart Attribute'), 'value' => $attributes],
        ]);

        $additional = new Varien_Object();
        Mage::dispatchEvent('salesrule_rule_condition_combine', ['additional' => $additional]);
        if ($additionalConditions = $additional->getConditions()) {
            return array_merge_recursive($conditions, $additionalConditions);
        }

        return $conditions;
    }
}
