<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Type;

use Mage_Catalog_Model_Product;
use Mage_Checkout_Model_Type_Multishipping as Subject;
use Mage_Core_Exception;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Address_Item;
use Mage_Sales_Model_Quote_Address_Rate_Exception;
use Mage_Sales_Model_Quote_Item;
use Mage_Sales_Model_Quote_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Type\MultishippingTrait;
use OpenMage\Tests\Unit\Traits\ShippingRatesTrait;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;
use Varien_Object;

final class MultishippingTest extends OpenMageTest
{
    use MultishippingTrait;
    use ShippingRatesTrait;

    /**
     * Each order of a multishipping checkout holds one address, but the quote's items_qty counts every address
     */
    public function testPrepareOrderCountsTheQtyOfTheAddressItems(): void
    {
        $quote = $this->mockWithConstructor(
            Mage_Sales_Model_Quote::class,
            ['collectTotals', 'reserveOrderId', 'getBillingAddress', 'getPayment'],
        );
        $quote->method('collectTotals')->willReturnSelf();
        $quote->method('reserveOrderId')->willReturnSelf();
        $region = ['country_id' => 'US', 'region_id' => 12, 'region' => 'California'];
        $billingAddress = new Mage_Sales_Model_Quote_Address(['address_type' => 'billing'] + $region);
        $quote->method('getBillingAddress')->willReturn($billingAddress->setQuote($quote));
        $payment = new Mage_Sales_Model_Quote_Payment(['method' => 'checkmo']);
        $quote->method('getPayment')->willReturn($payment->setQuote($quote));
        $quote->setItemsQty(7)->setItemsCount(3);

        $address = $this->mockWithConstructor(Mage_Sales_Model_Quote_Address::class, ['getAllItems']);
        $address->addData(['address_type' => 'shipping', 'grand_total' => 30] + $region)->setQuote($quote);

        $configurable = $this->createAddressItem($address, 11, 'configurable', 2);
        $child = $this->createAddressItem($address, 12, 'simple', 2);
        $child->setParentItem($configurable);

        $simple = $this->createAddressItem($address, 13, 'simple', 1);
        $address->method('getAllItems')->willReturn([$configurable, $child, $simple]);

        // without its constructor, which starts the customer session
        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        $order = (new ReflectionMethod($subject, '_prepareOrder'))->invoke($subject, $address);

        self::assertCount(3, $order->getAllItems());
        self::assertSame(3.0, $order->getTotalQtyOrdered());
    }

    private function createAddressItem(
        Mage_Sales_Model_Quote_Address $address,
        int $quoteItemId,
        string $typeId,
        float $qty,
    ): Mage_Sales_Model_Quote_Address_Item {
        $product = new Mage_Catalog_Model_Product(['entity_id' => $quoteItemId, 'type_id' => $typeId]);
        $quoteItem = new Mage_Sales_Model_Quote_Item(['item_id' => $quoteItemId, 'product_type' => $typeId, 'qty' => $qty]);
        $quoteItem->setQuote($address->getQuote())->setProduct($product);

        $item = new Mage_Sales_Model_Quote_Address_Item(['address_item_id' => $quoteItemId + 100, 'quote_item_id' => $quoteItemId, 'qty' => $qty]);
        $item->setAddress($address)->setQuoteItem($quoteItem)->setProduct($product);

        return $item;
    }

    /**
     * A partial mock whose model constructor runs, so that it has its resource
     *
     * @template T of object
     * @param  class-string<T>        $className
     * @param  list<non-empty-string> $methods
     * @return MockObject&T
     */
    private function mockWithConstructor(string $className, array $methods): MockObject
    {
        return $this->getMockBuilder($className)->onlyMethods($methods)->getMock();
    }

    /**
     * Only a method offered for the address can be stored; a carrier error row is listed but not offered.
     *
     * @group Model
     */
    public function testSetShippingMethodsRefusesCarrierErrorRow(): void
    {
        $address = $this->createShippingAddress(1, 'flatrate_flatrate', 5.0);
        $subject = $this->createSubject($this->createQuote([$address]));
        $subject->expects(self::never())->method('save');

        try {
            $subject->setShippingMethods([1 => 'tablerate_error']);
            self::fail('A carrier error row was accepted as a shipping method.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Invalid shipping method.', $mageCoreException->getMessage());
        }

        self::assertSame('flatrate_flatrate', $address->getShippingMethod());
    }

    /**
     * @group Model
     */
    public function testSetShippingMethodsStoresOfferedMethod(): void
    {
        $address = $this->createShippingAddress(1, 'flatrate_flatrate', 5.0);
        $this->setShippingRates($address, [
            $this->createShippingRate('flatrate_flatrate', 5.0),
            $this->createShippingRate('freeshipping_freeshipping', 0.0),
        ]);
        $subject = $this->createSubject($this->createQuote([$address]));
        $subject->expects(self::once())->method('save');

        $subject->setShippingMethods([1 => 'freeshipping_freeshipping']);

        self::assertSame('freeshipping_freeshipping', $address->getShippingMethod());
    }

    /**
     * The orders are refused before any is prepared when an address's shipping price changed.
     *
     * @group Model
     */
    public function testCreateOrdersRefusesChangedShippingRate(): void
    {
        $first = $this->createShippingAddress(1, 'flatrate_flatrate', 5.0);
        $second = $this->createShippingAddress(2, 'tablerate_bestway', 5.0);
        $quote = $this->createQuote([$first, $second]);
        $quote->method('collectTotals')->willReturnCallback(function () use ($quote, $first, $second) {
            self::assertTrue($first->getCollectShippingRates());
            self::assertTrue($second->getCollectShippingRates());
            $this->setShippingRates($second, [$this->createShippingRate('tablerate_bestway', 80.0)]);
            $second->setBaseShippingAmount(80.0);
            return $quote;
        });
        $quote->expects(self::once())->method('save');

        $subject = $this->createSubject($quote);
        $subject->expects(self::never())->method('_prepareOrder');

        $this->expectException(Mage_Sales_Model_Quote_Address_Rate_Exception::class);

        $subject->createOrders();
    }

    /**
     * A carrier error row stored as a method is refused even when the rates are not requested again.
     *
     * @group Model
     */
    public function testValidateRefusesCarrierErrorRow(): void
    {
        $address = $this->createShippingAddress(1, 'tablerate_error', 0.0);
        $this->setShippingRates($address, [$this->createCarrierErrorRate('tablerate')]);
        $quote = $this->createQuote([$address]);
        // the rates are not requested again
        $quote->setIsSuperMode(true);

        $subject = $this->createSubject($quote);
        $subject->expects(self::never())->method('_prepareOrder');

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Please specify shipping methods for all addresses.');

        $subject->createOrders();
    }

    /**
     * @return Mage_Sales_Model_Quote_Address&MockObject
     */
    private function createShippingAddress(int $id, string $method, float $baseShippingAmount): Mage_Sales_Model_Quote_Address
    {
        $address = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Address::class, [
            'getId' => $id,
            'validate' => true,
        ]);
        $address->setShippingMethod($method);
        $address->setBaseShippingAmount($baseShippingAmount);
        $this->setShippingRates($address, [$this->createShippingRate($method, $baseShippingAmount)]);

        return $address;
    }

    /**
     * @param  list<Mage_Sales_Model_Quote_Address> $addresses
     * @return Mage_Sales_Model_Quote&MockObject
     */
    private function createQuote(array $addresses): Mage_Sales_Model_Quote
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, [
            'getId', 'isVirtual', 'getAllShippingAddresses', 'collectTotals', 'save', 'getPayment', 'getBillingAddress',
        ]);
        $quote->method('getId')->willReturn(42);
        $quote->method('isVirtual')->willReturn(false);
        $quote->method('getAllShippingAddresses')->willReturn($addresses);
        $quote->method('getPayment')->willReturn(new Varien_Object());
        $quote->method('getBillingAddress')->willReturn(
            $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Address::class, ['validate' => true]),
        );
        $quote->setIsMultiShipping(true);

        return $quote;
    }

    /**
     * @return MockObject&Subject
     */
    private function createSubject(Mage_Sales_Model_Quote $quote): Subject
    {
        $subject = $this->createPartialMock(Subject::class, ['getQuote', 'save', '_prepareOrder']);
        $subject->method('getQuote')->willReturn($quote);

        return $subject;
    }
}
