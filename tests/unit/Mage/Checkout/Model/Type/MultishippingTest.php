<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Type;

use Mage;
use Mage_Catalog_Model_Product;
use Mage_Checkout_Exception;
use Mage_Checkout_Model_Session;
use Mage_Checkout_Model_Type_Multishipping as Subject;
use Mage_Core_Exception;
use Mage_Core_Model_Config;
use Mage_Customer_Model_Address;
use Mage_Customer_Model_Customer;
use Mage_Payment_Model_Info_Exception;
use Mage_Payment_Model_Method_Checkmo;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Address_Item;
use Mage_Sales_Model_Quote_Address_Rate_Exception;
use Mage_Sales_Model_Quote_Item;
use Mage_Sales_Model_Quote_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Type\MultishippingTrait;
use OpenMage\Tests\Unit\Traits\ShippingRatesTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;
use ReflectionProperty;
use Varien_Data_Collection;
use Varien_Object;

final class MultishippingTest extends OpenMageTest
{
    use MultishippingTrait;
    use ShippingRatesTrait;

    private const OWN_ADDRESS_ID = 7;

    private const ITEM_ID = 11;

    private const CHILD_ITEM_ID = 12;

    /**
     * @var array<string, mixed>
     */
    private array $previousClassNameCache = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Mage::getModel('sales/quote_address') creates an address that keeps its items in memory
        $cache = new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
        $this->previousClassNameCache = $cache->getValue(Mage::getConfig());
        $override = $this->previousClassNameCache;
        $override['global/models']['sales']['quote_address'] = MultishippingTestAddressFixture::class;
        $cache->setValue(Mage::getConfig(), $override);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
            ->setValue(Mage::getConfig(), $this->previousClassNameCache);
        parent::tearDown();
    }

    /**
     * A row is refused before the quote changes: a foreign address used to add its quantity to the cart line
     * (tier price for the larger quantity, stock reduced by it) without shipping it.
     *
     * @param array<mixed> $ship
     * @group Model
     */
    #[DataProvider('provideRefusedShippingItems')]
    public function testSetShippingItemsInformationRefusesRowBeforeChangingQuote(array $ship, string $message): void
    {
        [$subject, $quote, $item, $child] = $this->createAssignment();
        $subject->expects(self::never())->method('save');

        try {
            $subject->setShippingItemsInformation($ship);
            self::fail('The shipping rows were accepted.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame($message, $mageCoreException->getMessage());
        }

        self::assertSame(1.0, (float) $item->getQty());
        self::assertSame(1.0, (float) $child->getQty());
        self::assertNull($item->getMultishippingQty());
        self::assertCount(1, $quote->getAllShippingAddresses(), 'the shipping addresses were removed');
    }

    /**
     * @group Model
     */
    public function testSetShippingItemsInformationAssignsOwnAddress(): void
    {
        [$subject, $quote, $item] = $this->createAssignment();
        $subject->expects(self::once())->method('save');

        // as the addresses form posts it: one row per unit, stored quantities have four decimals
        $subject->setShippingItemsInformation([
            [self::ITEM_ID => ['qty' => '1', 'address' => (string) self::OWN_ADDRESS_ID]],
            [self::ITEM_ID => ['qty' => '1.0000', 'address' => (string) self::OWN_ADDRESS_ID]],
        ]);

        self::assertSame(2.0, (float) $item->getQty());
        $address = $quote->getShippingAddressByCustomerAddressId(self::OWN_ADDRESS_ID);
        self::assertInstanceOf(Mage_Sales_Model_Quote_Address::class, $address);
        $addressItem = $address->getItemByQuoteItemId(self::ITEM_ID);
        self::assertInstanceOf(Mage_Sales_Model_Quote_Address_Item::class, $addressItem);
        self::assertSame(2.0, (float) $addressItem->getQty());
    }

    /**
     * Without a multishipping or Minimum Order Amount error message configured, the default message is shown
     *
     * @group Model
     */
    public function testGetMinimumAmountErrorFallsBackToTheDefaultMessage(): void
    {
        $subject = $this->createPartialMock(Subject::class, []);

        self::assertSame('Subtotal must exceed minimum order amount', $subject->getMinimumAmountError());
    }

    /**
     * The orders are refused when a cart line's quantity differs from the quantity assigned to addresses.
     *
     * @group Model
     */
    public function testValidateRefusesQtyNotAssignedToAddresses(): void
    {
        [$subject, $quote, $item] = $this->createAssignment();
        $address = $quote->getAllShippingAddresses()[0];
        $address->addItem($item, 1);

        $validate = new ReflectionMethod(Subject::class, '_validateShippingItemsQty');
        $validate->invoke($subject);

        $item->setData('qty', 10);

        $this->expectException(Mage_Checkout_Exception::class);
        $this->expectExceptionMessage('The quantities assigned to shipping addresses do not match the quantities in your cart.');

        (new ReflectionMethod(Subject::class, '_validate'))->invoke($subject);
    }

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
     * The payment method's Maximum Order Total is applied again when the orders are placed: the cart can change
     * after the method was chosen
     *
     * @group Model
     */
    #[DataProvider('providePaymentMethodTotals')]
    public function testValidateRefusesPaymentMethodThatDoesNotAcceptTheTotal(float $total, bool $accepted): void
    {
        $method = $this->createPartialMock(Mage_Payment_Model_Method_Checkmo::class, ['getConfigData', 'isAvailable']);
        $method->method('isAvailable')->willReturn(true);
        $method->method('getConfigData')->willReturnCallback(
            static fn(string $field): ?string => $field === 'max_order_total' ? '100' : null,
        );
        $payment = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Payment::class, ['getMethodInstance' => $method]);

        $address = $this->createShippingAddress(1, 'flatrate_flatrate', 5.0);
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, [
            'getAllShippingAddresses', 'getShippingAddress', 'getPayment', 'getBillingAddress', 'getAllVisibleItems',
        ]);
        $quote->method('getAllShippingAddresses')->willReturn([$address]);
        $quote->method('getShippingAddress')->willReturn($address);
        $quote->method('getPayment')->willReturn($payment);
        $quote->method('getBillingAddress')->willReturn(
            $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Address::class, ['validate' => true]),
        );
        $quote->method('getAllVisibleItems')->willReturn([]);
        $quote->setIsMultiShipping(true)->setBaseGrandTotal($total)->setBaseSubtotal($total);

        if (!$accepted) {
            $this->expectException(Mage_Payment_Model_Info_Exception::class);
            $this->expectExceptionMessage('The requested Payment Method is not available.');
        }

        (new ReflectionMethod(Subject::class, '_validate'))->invoke($this->createSubject($quote));
        self::assertTrue($accepted);
    }

    /**
     * The multishipping checkout runs the same payment total check as every other order placement, also for a
     * payment method that does not extend Mage_Payment_Model_Method_Abstract
     *
     * @group Model
     */
    public function testValidateChecksThePaymentTotalOfAnyPaymentMethod(): void
    {
        $method = new class {
            public function isAvailable(): bool
            {
                return true;
            }

            public function isApplicableToQuote(): bool
            {
                return false;
            }
        };
        $payment = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Payment::class, ['getMethodInstance' => $method]);

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, [
            'getAllShippingAddresses', 'getPayment', 'getBillingAddress', 'getAllVisibleItems',
        ]);
        $quote->method('getAllShippingAddresses')->willReturn([]);
        $quote->method('getPayment')->willReturn($payment);
        $quote->method('getBillingAddress')->willReturn(
            $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Address::class, ['validate' => true]),
        );
        $quote->method('getAllVisibleItems')->willReturn([]);
        $quote->setIsMultiShipping(true);

        $this->expectException(Mage_Payment_Model_Info_Exception::class);
        $this->expectExceptionMessage('The requested Payment Method is not available.');

        (new ReflectionMethod(Subject::class, '_validate'))->invoke($this->createSubject($quote));
    }

    /**
     * @return Mage_Sales_Model_Quote_Address&MockObject
     */
    private function createShippingAddress(int $id, string $method, float $baseShippingAmount): Mage_Sales_Model_Quote_Address
    {
        $address = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Address::class, [
            'getId' => $id,
            'validate' => true,
            'getItemsCollection' => new Varien_Data_Collection(),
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
            'getAllVisibleItems',
        ]);
        $quote->method('getAllVisibleItems')->willReturn([]);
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

    /**
     * A customer's multishipping quote: one shipped cart line with a child item, the customer's default shipping
     * address, and a billing address
     *
     * @return array{0: MockObject&Subject, 1: Mage_Sales_Model_Quote, 2: Mage_Sales_Model_Quote_Item, 3: Mage_Sales_Model_Quote_Item}
     */
    private function createAssignment(): array
    {
        $quote = new Mage_Sales_Model_Quote();
        $product = new Mage_Catalog_Model_Product();
        $product->setData('is_virtual', false);

        $item = $this->createQuoteItem(self::ITEM_ID, $product);
        $child = $this->createQuoteItem(self::CHILD_ITEM_ID, $product);
        $child->setParentItem($item);

        $items = new Varien_Data_Collection();
        $items->addItem($item);
        $items->addItem($child);

        $quote->setData('items_collection', $items);

        $addresses = new Varien_Data_Collection();
        foreach ([[1, Mage_Sales_Model_Quote_Address::TYPE_SHIPPING], [2, Mage_Sales_Model_Quote_Address::TYPE_BILLING]] as [$id, $type]) {
            $address = new MultishippingTestAddressFixture();
            $address->setId($id)->setAddressType($type)->setCustomerAddressId(self::OWN_ADDRESS_ID);
            $address->setQuote($quote);
            $addresses->addItem($address);
        }

        (new ReflectionProperty(Mage_Sales_Model_Quote::class, '_addresses'))->setValue($quote, $addresses);
        $quote->setIsMultiShipping(true);

        $ownAddress = $this->getMockWithCalledMethods(Mage_Customer_Model_Address::class, ['getId' => self::OWN_ADDRESS_ID]);
        $foreignAddress = $this->getMockWithCalledMethods(Mage_Customer_Model_Address::class, ['getId' => null]);
        $customer = $this->createPartialMock(Mage_Customer_Model_Customer::class, ['getAddressById']);
        $customer->method('getAddressById')->willReturnCallback(
            static fn($id) => (int) $id === self::OWN_ADDRESS_ID ? $ownAddress : $foreignAddress,
        );

        $subject = $this->createPartialMock(Subject::class, [
            'getQuote', 'getCustomer', 'getCustomerDefaultBillingAddress', 'getCheckoutSession', 'save',
        ]);
        $subject->method('getQuote')->willReturn($quote);
        $subject->method('getCustomer')->willReturn($customer);
        $subject->method('getCustomerDefaultBillingAddress')->willReturn(null);
        $subject->method('getCheckoutSession')->willReturn($this->createMock(Mage_Checkout_Model_Session::class));

        return [$subject, $quote, $item, $child];
    }

    /**
     * Quote item whose quantity is set without the stock check, which needs the database
     *
     * @return Mage_Sales_Model_Quote_Item&MockObject
     */
    private function createQuoteItem(int $id, Mage_Catalog_Model_Product $product): Mage_Sales_Model_Quote_Item
    {
        $item = $this->createPartialMock(Mage_Sales_Model_Quote_Item::class, ['getId', 'getProduct', 'setQty']);
        $item->method('getId')->willReturn($id);
        $item->method('getProduct')->willReturn($product);
        $item->method('setQty')->willReturnCallback(static fn($qty) => $item->setData('qty', $qty));
        $item->setData('qty', 1);

        return $item;
    }
}
