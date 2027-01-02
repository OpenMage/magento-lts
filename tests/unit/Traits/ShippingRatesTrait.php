<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits;

use Mage;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Address_Rate;
use ReflectionProperty;
use Varien_Data_Collection;

/**
 * Quote address shipping rates without a database
 */
trait ShippingRatesTrait
{
    /**
     * Replace the rates the address would load from the database
     *
     * @param list<Mage_Sales_Model_Quote_Address_Rate> $rates
     */
    protected function setShippingRates(Mage_Sales_Model_Quote_Address $address, array $rates): void
    {
        $collection = new Varien_Data_Collection();
        foreach ($rates as $rate) {
            $collection->addItem($rate);
        }

        (new ReflectionProperty(Mage_Sales_Model_Quote_Address::class, '_rates'))->setValue($address, $collection);
    }

    protected function createShippingRate(string $code, float $price): Mage_Sales_Model_Quote_Address_Rate
    {
        [$carrier, $method] = explode('_', $code, 2);

        return Mage::getModel('sales/quote_address_rate')->setData([
            'code' => $code, 'carrier' => $carrier, 'method' => $method, 'price' => $price,
        ]);
    }

    /**
     * The row a carrier that does not apply returns when "Show Method if Not Applicable" is enabled
     */
    protected function createCarrierErrorRate(string $carrier, string $message = 'This shipping method is not available.'): Mage_Sales_Model_Quote_Address_Rate
    {
        return Mage::getModel('sales/quote_address_rate')->setData([
            'code' => $carrier . '_error', 'carrier' => $carrier, 'error_message' => $message,
        ]);
    }
}
