<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

/**
 * The optional funding sources registered under global/paypal/funding_sources.
 */
class Mage_Paypal_Model_System_Config_Source_FundingSources
{
    /**
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (Mage::helper('paypal')->getConfig()->getRegisteredFundingSources() as $code => $source) {
            if ($source['required']) {
                continue;
            }

            $options[] = [
                'value' => $code,
                'label' => Mage::helper('paypal')->__($source['label'] !== '' ? $source['label'] : $code),
            ];
        }

        return $options;
    }
}
