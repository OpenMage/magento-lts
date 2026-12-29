<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

/**
 * @package    Mage_Sales
 */
class Mage_Sales_Model_Config
{
    public const XML_PATH_ORDER_STATES = 'global/sales/order/states';

    /**
     * @param  string      $type
     * @return null|object
     */
    public function getQuoteRuleConditionInstance($type)
    {
        return Mage::getConfig()->getNodeClassInstance("global/sales/quote/rule/conditions/{$type}");
    }

    /**
     * @param  string      $type
     * @return null|object
     */
    public function getQuoteRuleActionInstance($type)
    {
        return Mage::getConfig()->getNodeClassInstance("global/sales/quote/rule/actions/{$type}");
    }

    /**
     * Retrieve order statuses for state
     *
     * @param  string $state
     * @return array
     */
    public function getOrderStatusesForState($state)
    {
        $states = Mage::getConfig()->getNode(self::XML_PATH_ORDER_STATES);
        if (!isset($states->{$state}) || !isset($states->{$state}->statuses)) {
            return [];
        }

        $statuses = [];
        foreach ($states->{$state}->statuses->children() as $status => $ignored) {
            $statuses[] = $status;
        }

        return $statuses;
    }
}
