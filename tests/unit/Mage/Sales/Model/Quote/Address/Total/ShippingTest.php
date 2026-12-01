<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Quote\Address\Total;

use Mage_Sales_Model_Quote_Address_Rate;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Store;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Address_Total_Shipping as Subject;
use Mage_Sales_Model_Quote_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Quote\Address\Total\ShippingTrait;

final class ShippingTest extends OpenMageTest
{
    use ShippingTrait;

    /**
     * A selected carrier error row is not charged or described as a shipping method.
     *
     * @group Model
     */
    public function testCollectIgnoresCarrierErrorRow(): void
    {
        $address = $this->createAddress('tablerate_error', [
            Mage::getModel('sales/quote_address_rate')->setData([
                'code' => 'tablerate_error', 'carrier' => 'tablerate', 'carrier_title' => 'Best Way',
                'error_message' => 'This shipping method is not available.', 'price' => 7.5,
            ]),
        ]);

        Mage::getModel('sales/quote_address_total_shipping')->collect($address);

        self::assertSame(0.0, (float) $address->getBaseShippingAmount());
        self::assertNull($address->getShippingDescription());
    }

    /**
     * @group Model
     */
    public function testCollectChargesSelectedRate(): void
    {
        $address = $this->createAddress('flatrate_flatrate', [
            Mage::getModel('sales/quote_address_rate')->setData([
                'code' => 'flatrate_flatrate', 'carrier' => 'flatrate', 'method' => 'flatrate',
                'carrier_title' => 'Flat Rate', 'method_title' => 'Fixed', 'price' => 5.0,
            ]),
        ]);

        /** @var Subject $subject */
        $subject = Mage::getModel('sales/quote_address_total_shipping');
        $subject->collect($address);

        self::assertSame(5.0, (float) $address->getBaseShippingAmount());
        self::assertSame('Flat Rate - Fixed', $address->getShippingDescription());
    }

    /**
     * @param list<Mage_Sales_Model_Quote_Address_Rate> $rates
     */
    private function createAddress(string $method, array $rates): Mage_Sales_Model_Quote_Address
    {
        $product = $this->getPartialMockWithCalledMethods(Mage_Catalog_Model_Product::class, ['isVirtual' => false]);
        $item = $this->getPartialMockWithCalledMethods(Mage_Sales_Model_Quote_Item::class, [
            'getProduct' => $product,
            'getParentItem' => null,
        ]);
        $item->setQty(1)->setWeight(1);

        $store = $this->getMockBuilder(Mage_Core_Model_Store::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['convertPrice'])
            ->getMock();
        $store->method('convertPrice')->willReturnArgument(0);
        $quote = $this->getPartialMockWithCalledMethods(Mage_Sales_Model_Quote::class, ['getStore' => $store]);

        $address = $this->getPartialMockWithCalledMethods(Mage_Sales_Model_Quote_Address::class, [
            'getAllNonNominalItems' => [$item],
            'getAllShippingRates' => $rates,
            'getQuote' => $quote,
            'collectShippingRates' => self::WILL_RETURN_SELF,
        ]);
        $address->setShippingMethod($method);

        return $address;
    }
}
