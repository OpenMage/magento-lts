<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\Sales\Order;

use Mage;
use Mage_Adminhtml_Model_Sales_Order_Create as Subject;
use Mage_Adminhtml_Model_Session_Quote;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Compare_Item;
use Mage_Core_Exception;
use Mage_Core_Model_Store;
use Mage_Customer_Model_Address;
use Mage_Customer_Model_Customer;
use Mage_Payment_Model_Method_Abstract;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Order_Item;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Wishlist_Model_Item;
use Mage_Wishlist_Model_Wishlist;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\Sales\Order\CreateTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;
use Varien_Object;

final class CreateTest extends OpenMageTest
{
    use CreateTrait;

    /**
     * Error messages that _validate() added to the session
     *
     * @var string[]
     */
    private array $sessionErrors = [];

    /**
     * The order comment cannot point the quote at another gift message.
     *
     * @group Model
     */
    public function testImportPostDataIgnoresCommentGiftMessageId(): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, []);
        $quote->setGiftMessageId(3);

        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        $subject->importPostData(['comment' => ['customer_note' => 'Leave at the door', 'gift_message_id' => '99']]);

        self::assertSame('Leave at the door', $quote->getCustomerNote());
        self::assertSame(3, $quote->getGiftMessageId());
    }

    /**
     * A posted address cannot point the order at another gift message.
     *
     * @group Model
     */
    public function testSetShippingAddressIgnoresGiftMessageId(): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['isVirtual', 'setShippingAddress']);
        $quote->method('isVirtual')->willReturn(true);
        $quote->expects(self::once())->method('setShippingAddress')->with(self::callback(
            static fn(Mage_Sales_Model_Quote_Address $address): bool => $address->getCity() === 'Springfield'
                && !$address->hasData('gift_message_id'),
        ))->willReturnSelf();

        $subject = $this->createPartialMock(Subject::class, ['getQuote', 'getAddressFormAttributeCodes']);
        $subject->method('getQuote')->willReturn($quote);
        $subject->method('getAddressFormAttributeCodes')->willReturn(['city']);

        $subject->setShippingAddress(['city' => 'Springfield', 'gift_message_id' => '99']);
    }

    /**
     * The order comment sets only the customer note: a posted quote id, store, customer or total is ignored.
     *
     * @group Model
     */
    #[DataProvider('provideUnofferedCommentKeys')]
    public function testImportPostDataCopiesOnlyTheCustomerNoteOntoTheQuote(string $key, mixed $value): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, []);
        $quote->setData($key, 'unchanged');

        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        $subject->importPostData(['comment' => [
            'customer_note' => 'Leave at the door',
            'customer_note_notify' => '1',
            $key => $value,
        ]]);

        self::assertSame('unchanged', $quote->getData($key));
        self::assertSame('Leave at the door', $quote->getCustomerNote());
        self::assertTrue($quote->getCustomerNoteNotify());
    }

    /**
     * Keys the order create form does not post are not copied onto the create model.
     *
     * @group Model
     */
    public function testImportPostDataIgnoresUnofferedOrderKeys(): void
    {
        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($this->createPartialMock(Mage_Sales_Model_Quote::class, []));

        $subject->importPostData(['send_confirmation' => '1', 'quote' => ['entity_id' => '545'], 'store_id' => '2']);

        self::assertSame('1', $subject->getSendConfirmation());
        self::assertFalse($subject->hasData('quote'));
        self::assertFalse($subject->hasData('store_id'));
    }

    /**
     * Extensions accept more posted keys through config.
     *
     * @group Model
     */
    public function testImportPostDataAcceptsKeysAddedInConfig(): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, []);
        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        Mage::app()->getConfig()->setNode(Subject::XML_PATH_POST_DATA_KEYS . '/comment/delivery_window', '');
        try {
            self::assertContains('delivery_window', $subject->getPostDataKeys('comment'));
            $subject->importPostData(['comment' => ['delivery_window' => 'mornings', 'entity_id' => '545']]);
        } finally {
            $node = Mage::app()->getConfig()->getNode('adminhtml/sales/order/create');
            unset($node->post_data);
        }

        self::assertSame('mornings', $quote->getDeliveryWindow());
        self::assertNull($quote->getData('entity_id'));
    }

    /**
     * A posted address sets only the form's fields: a posted address id, quote id or total is ignored.
     *
     * @group Model
     */
    #[DataProvider('provideUnofferedAddressKeys')]
    public function testSetBillingAddressCopiesOnlyTheFormFields(string $key, mixed $value): void
    {
        $billingAddress = null;
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['setBillingAddress']);
        $quote->expects(self::once())->method('setBillingAddress')->willReturnCallback(
            static function (Mage_Sales_Model_Quote_Address $address) use (&$billingAddress, $quote) {
                $billingAddress = $address;
                return $quote;
            },
        );

        $subject = $this->createAddressSubject($quote);
        $subject->setBillingAddress(['city' => 'Springfield', 'save_in_address_book' => '1', $key => $value]);

        self::assertInstanceOf(Mage_Sales_Model_Quote_Address::class, $billingAddress);
        self::assertFalse($billingAddress->hasData($key));
        self::assertSame('Springfield', $billingAddress->getCity());
        self::assertSame(1, $billingAddress->getSaveInAddressBook());
    }

    /**
     * The customer address id is kept only for an address of the customer the order is for.
     *
     * @group Model
     */
    public function testSetBillingAddressKeepsOnlyTheCustomersOwnAddressId(): void
    {
        $addresses = [];
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['setBillingAddress']);
        $quote->method('setBillingAddress')->willReturnCallback(
            static function (Mage_Sales_Model_Quote_Address $address) use (&$addresses, $quote) {
                $addresses[] = $address;
                return $quote;
            },
        );

        $subject = $this->createAddressSubject($quote);
        $subject->method('isSessionCustomerAddress')->willReturnCallback(static fn($id): bool => (string) $id === '5');

        $subject->setBillingAddress(['city' => 'Springfield', 'customer_address_id' => '5']);
        $subject->setBillingAddress(['city' => 'Springfield', 'customer_address_id' => '77']);

        self::assertSame('5', $addresses[0]->getCustomerAddressId());
        self::assertFalse($addresses[1]->hasData('customer_address_id'));
    }

    /**
     * Posted payment data goes through the method's assignData(): record ids and gateway state are ignored.
     *
     * @group Model
     */
    #[DataProvider('provideInternalPaymentKeys')]
    public function testAssignPaymentDataIgnoresInternalKeys(string $key, mixed $value): void
    {
        $payment = Mage::getModel('sales/quote_payment');
        $payment->setData($key, 'unchanged');

        $quote = $this->createQuote(['getPayment']);
        $quote->method('getPayment')->willReturn($payment);
        $payment->setQuote($quote);

        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        $subject->assignPaymentData(['method' => 'purchaseorder', 'po_number' => 'PO-7', $key => $value]);

        self::assertSame('purchaseorder', $payment->getMethod());
        self::assertSame('PO-7', $payment->getPoNumber());
        self::assertSame('unchanged', $payment->getData($key));
    }

    /**
     * An order cannot be placed with a payment method that is not offered for admin orders.
     *
     * @group Model
     */
    public function testValidateRefusesPaymentMethodNotForAdminOrders(): void
    {
        $subject = $this->createValidateSubject('purchaseorder', $this->createMethod('purchaseorder', false));

        try {
            $this->invokeValidate($subject);
            self::fail('The order was not refused.');
        } catch (Mage_Core_Exception) {
            self::assertSame(['Payment method is not available.'], $this->sessionErrors);
        }
    }

    /**
     * The check accepts a method that is offered for admin orders.
     *
     * @group Model
     */
    public function testValidateAcceptsPaymentMethodForAdminOrders(): void
    {
        $subject = $this->createValidateSubject('purchaseorder', $this->createMethod('purchaseorder', true));

        $this->invokeValidate($subject);
        self::assertSame([], $this->sessionErrors);
    }

    /**
     * The check runs on the method the order is placed with, not on an instance cached for an earlier method.
     *
     * @group Model
     */
    public function testValidateChecksTheMethodTheOrderIsPlacedWith(): void
    {
        $subject = $this->createValidateSubject('purchaseorder', null);
        $payment = $subject->getQuote()->getPayment();
        self::assertSame('purchaseorder', $payment->getMethodInstance()->getCode());
        // for example by order[payment_method] posted with the order; Express Checkout is not enabled
        $payment->setMethod('paypal_express');

        try {
            $this->invokeValidate($subject);
            self::fail('The order was not refused.');
        } catch (Mage_Core_Exception) {
            self::assertSame(['Payment method is not available.'], $this->sessionErrors);
        }
    }

    /**
     * The method the order is placed with passes the same checks as the posted payment data: country, currency,
     * order total limits and zero total, not only the admin order check.
     *
     * @group Model
     */
    public function testValidateChecksThePaymentMethodLikeThePaymentImport(): void
    {
        $method = $this->createPartialMock(
            Mage_Payment_Model_Method_Abstract::class,
            ['getCode', 'isAvailable', 'isApplicableToQuote', 'validate'],
        );
        $method->method('getCode')->willReturn('purchaseorder');
        $method->method('isAvailable')->willReturn(true);
        $method->expects(self::once())->method('isApplicableToQuote')
            ->with(self::anything(), Subject::PAYMENT_METHOD_CHECKS)
            ->willReturn(false);
        $subject = $this->createValidateSubject('purchaseorder', $method);

        foreach ([
            Mage_Payment_Model_Method_Abstract::CHECK_USE_INTERNAL,
            Mage_Payment_Model_Method_Abstract::CHECK_USE_FOR_COUNTRY,
            Mage_Payment_Model_Method_Abstract::CHECK_USE_FOR_CURRENCY,
            Mage_Payment_Model_Method_Abstract::CHECK_ORDER_TOTAL_MIN_MAX,
            Mage_Payment_Model_Method_Abstract::CHECK_ZERO_TOTAL,
        ] as $check) {
            self::assertSame($check, Subject::PAYMENT_METHOD_CHECKS & $check);
        }

        try {
            $this->invokeValidate($subject);
            self::fail('The order was not refused.');
        } catch (Mage_Core_Exception) {
            self::assertSame(['Payment method is not available.'], $this->sessionErrors);
        }
    }

    /**
     * Changing the payment method collects the totals again, for the cart rules and the checks of the new method;
     * setting the same method does not.
     *
     * @group Model
     */
    public function testSetPaymentMethodCollectsTheTotalsAgainForAnotherMethod(): void
    {
        $payment = Mage::getModel('sales/quote_payment');
        $payment->setMethod('purchaseorder');

        $quote = $this->createQuote(['getPayment', 'collectTotals']);
        $quote->method('getPayment')->willReturn($payment);
        $payment->setQuote($quote);
        $collectedFor = [];
        $quote->method('collectTotals')->willReturnCallback(static function () use ($quote, $payment, &$collectedFor) {
            if (!$quote->getTotalsCollectedFlag()) {
                $collectedFor[] = $payment->getMethod();
                $quote->setTotalsCollectedFlag(true);
            }

            return $quote;
        });
        $quote->setTotalsCollectedFlag(true);

        $subject = $this->createPartialMock(Subject::class, ['getQuote', '_prepareCustomer', '_validate']);
        $subject->method('getQuote')->willReturn($quote);
        $subject->method('_prepareCustomer')->willReturnSelf();
        // stop createOrder() at the validation, which sees the totals collected before it
        $subject->method('_validate')->willThrowException(new Mage_Core_Exception('validated'));

        $subject->importPostData(['payment_method' => 'purchaseorder']);
        self::assertTrue($quote->getTotalsCollectedFlag());

        // posted with the order, after the payment data was imported and the totals collected
        $subject->importPostData(['payment_method' => 'checkmo']);
        self::assertSame('checkmo', $payment->getMethod());
        self::assertFalse($quote->getTotalsCollectedFlag());

        try {
            $subject->createOrder();
            self::fail('The order was not validated.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('validated', $mageCoreException->getMessage());
        }

        self::assertSame(['checkmo'], $collectedFor);
        self::assertSame('checkmo', $payment->getMethodInstance()->getCode());
    }

    /**
     * createOrder() collects the totals only when a change asked for it and they were not collected since.
     *
     * @group Model
     */
    #[DataProvider('providePendingTotals')]
    public function testCollectPendingTotals(bool $needCollect, bool $collected, bool $expected): void
    {
        $quote = $this->createQuote(['collectTotals']);
        $quote->setTotalsCollectedFlag($collected);
        $quote->expects($expected ? self::once() : self::never())->method('collectTotals')->willReturnSelf();

        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);
        $subject->setRecollect($needCollect);

        (new ReflectionMethod($subject, 'collectPendingTotals'))->invoke($subject);
    }

    /**
     * Posted payment data for a method that does not exist is not assigned to anything, and the order is refused
     * later by _validate().
     *
     * @group Model
     */
    public function testAssignPaymentDataIgnoresAnUnknownMethod(): void
    {
        $payment = Mage::getModel('sales/quote_payment');
        $quote = $this->createQuote(['getPayment']);
        $quote->method('getPayment')->willReturn($payment);
        $payment->setQuote($quote);

        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        self::assertSame($subject, $subject->assignPaymentData(['method' => 'no_such_method', 'po_number' => 'PO-7']));
        self::assertSame('no_such_method', $payment->getMethod());
        self::assertFalse($payment->hasMethodInstance());
        self::assertNull($payment->getPoNumber());
    }

    /**
     * Posted payment data without a method, for a payment without one, is not assigned.
     *
     * @group Model
     */
    public function testAssignPaymentDataWithoutAMethodAssignsNothing(): void
    {
        $payment = Mage::getModel('sales/quote_payment');
        $quote = $this->createQuote(['getPayment']);
        $quote->method('getPayment')->willReturn($payment);

        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        self::assertSame($subject, $subject->assignPaymentData(['method' => '', 'po_number' => 'PO-7']));
        self::assertNull($payment->getMethod());
        self::assertFalse($payment->hasMethodInstance());
        self::assertNull($payment->getPoNumber());
    }

    /**
     * The customer address id of a posted address is checked against the customer of the order, not a mock.
     *
     * @group Model
     */
    #[DataProvider('provideSessionCustomerAddressIds')]
    public function testIsSessionCustomerAddress(int $customerId, mixed $addressId, bool $expected): void
    {
        $addressCustomers = ['5' => 12, '77' => 13];
        $customer = $this->createPartialMock(Mage_Customer_Model_Customer::class, ['getAddressById']);
        $customer->setIdFieldName('entity_id')->setId($customerId);
        // as the customer model does: the address if it is the customer's, an empty address otherwise
        $customer->method('getAddressById')->willReturnCallback(
            static function ($id) use ($customer, $addressCustomers): Mage_Customer_Model_Address {
                $address = new Mage_Customer_Model_Address();
                $address->setIdFieldName('entity_id');
                if (isset($addressCustomers[(string) $id]) && $addressCustomers[(string) $id] === (int) $customer->getId()) {
                    $address->setId($id)->setParentId($customer->getId());
                }

                return $address;
            },
        );

        $session = $this->createPartialMock(Mage_Adminhtml_Model_Session_Quote::class, ['getCustomer']);
        $session->method('getCustomer')->willReturn($customer);

        $subject = $this->createPartialMock(Subject::class, ['getSession']);
        $subject->method('getSession')->willReturn($session);

        self::assertSame($expected, (new ReflectionMethod($subject, 'isSessionCustomerAddress'))->invoke($subject, $addressId));
    }

    /**
     * A posted address keeps the fields of the order create page's address form.
     *
     * @group Model
     */
    public function testAddressPostDataKeysAreTheAddressFormFields(): void
    {
        if (!Mage::isInstalled()) {
            self::markTestSkipped('Needs an installed OpenMage: the form attributes are read from the database.');
        }

        $keys = (new Subject())->getPostDataKeys('address');

        foreach ([
            'customer_address_id', 'save_in_address_book', 'firstname', 'lastname', 'company', 'street', 'city',
            'country_id', 'region', 'region_id', 'postcode', 'telephone',
        ] as $key) {
            self::assertContains($key, $keys);
        }

        foreach (['address_id', 'entity_id', 'quote_id', 'customer_id', 'address_type', 'gift_message_id'] as $key) {
            self::assertNotContains($key, $keys);
        }
    }

    /**
     * The sidebar adds an order item only from the customer's own orders or the order being edited or reordered.
     *
     * @group Model
     */
    #[DataProvider('provideSidebarOrderItems')]
    public function testApplySidebarDataAddsOnlyOrderItemsOfTheSession(
        int $customerId,
        int $editedOrderId,
        int $reorderedOrderId,
        int $itemId,
        int $orderId,
        int $orderCustomerId,
        bool $expected,
    ): void {
        $order = new Mage_Sales_Model_Order();
        $order->setId($orderId)->setCustomerId($orderCustomerId === 0 ? null : $orderCustomerId);
        $orderItem = new Mage_Sales_Model_Order_Item();
        $orderItem->setId($itemId);
        if ($orderId > 0) {
            $orderItem->setOrder($order);
        }

        $subject = $this->createPartialMock(Subject::class, ['getSession', 'loadOrderItem', 'initFromOrderItem']);
        $subject->method('getSession')->willReturn(
            $this->createSidebarSession($customerId)->setOrderId($editedOrderId)->setReordered($reorderedOrderId),
        );
        $subject->expects(self::once())->method('loadOrderItem')->with($itemId)->willReturn($orderItem);
        $subject->expects($expected ? self::once() : self::never())->method('initFromOrderItem')
            ->with($orderItem)->willReturnSelf();

        $subject->applySidebarData(['add_order_item' => [(string) $itemId => '1']]);
    }

    /**
     * The sidebar adds a wishlist item only from the wishlist of the customer the order is for.
     *
     * @group Model
     */
    #[DataProvider('provideSidebarWishlistItems')]
    public function testApplySidebarDataAddsOnlyItemsOfTheCustomersWishlist(
        int $customerId,
        int $wishlistId,
        int $itemId,
        int $itemWishlistId,
        bool $expected,
    ): void {
        $product = new Mage_Catalog_Model_Product();
        $item = new Mage_Wishlist_Model_Item();
        $item->setId($itemId)->setWishlistId($itemWishlistId)->setProduct($product)->setQty(1);

        $subject = $this->createWishlistSubject($customerId, $wishlistId, $item, ['addProduct']);
        $subject->expects($expected ? self::once() : self::never())->method('addProduct')
            ->with($product, self::isType('array'))->willReturnSelf();

        $subject->applySidebarData(['add_wishlist_item' => [(string) $itemId => '1']]);
    }

    /**
     * The sidebar removes a wishlist item only from the wishlist of the customer the order is for.
     *
     * @group Model
     */
    #[DataProvider('provideSidebarWishlistItems')]
    public function testApplySidebarDataRemovesOnlyItemsOfTheCustomersWishlist(
        int $customerId,
        int $wishlistId,
        int $itemId,
        int $itemWishlistId,
        bool $expected,
    ): void {
        $item = $this->getMockBuilder(Mage_Wishlist_Model_Item::class)->onlyMethods(['delete'])->getMock();
        $item->setId($itemId)->setWishlistId($itemWishlistId);
        $item->expects($expected ? self::once() : self::never())->method('delete')->willReturnSelf();

        $subject = $this->createWishlistSubject($customerId, $wishlistId, $item, []);

        $subject->applySidebarData(['remove' => [(string) $itemId => 'wishlist']]);
    }

    /**
     * The sidebar removes a product comparison item only from the list of the customer the order is for.
     *
     * @group Model
     */
    #[DataProvider('provideSidebarCompareItems')]
    public function testApplySidebarDataRemovesOnlyCompareItemsOfTheCustomer(
        int $customerId,
        int $itemId,
        int $itemCustomerId,
        bool $expected,
    ): void {
        $item = $this->getMockBuilder(Mage_Catalog_Model_Product_Compare_Item::class)->onlyMethods(['delete'])->getMock();
        $item->setId($itemId)->setData('customer_id', $itemCustomerId === 0 ? null : $itemCustomerId);
        $item->expects($expected ? self::once() : self::never())->method('delete')->willReturnSelf();

        $subject = $this->createPartialMock(Subject::class, ['getSession', 'loadCompareItem']);
        $subject->method('getSession')->willReturn($this->createSidebarSession($customerId));
        $subject->expects(self::once())->method('loadCompareItem')->with($itemId)->willReturn($item);

        $subject->applySidebarData(['remove' => [(string) $itemId => 'compared']]);
    }

    /**
     * An order create session for a customer (0: a guest order)
     */
    private function createSidebarSession(int $customerId): Mage_Adminhtml_Model_Session_Quote
    {
        $session = $this->createPartialMock(Mage_Adminhtml_Model_Session_Quote::class, []);
        $session->setCustomerId($customerId);

        return $session;
    }

    /**
     * @param  list<non-empty-string> $methods
     * @return MockObject&Subject
     */
    private function createWishlistSubject(int $customerId, int $wishlistId, Mage_Wishlist_Model_Item $item, array $methods): Subject
    {
        $wishlist = false;
        if ($customerId > 0) {
            $wishlist = new Mage_Wishlist_Model_Wishlist();
            $wishlist->setId($wishlistId === 0 ? null : $wishlistId);
        }

        $subject = $this->createPartialMock(Subject::class, ['getSession', 'getCustomerWishlist', 'loadWishlistItem', ...$methods]);
        $subject->method('getSession')->willReturn($this->createSidebarSession($customerId));
        $subject->method('getCustomerWishlist')->willReturn($wishlist);
        $subject->expects(self::once())->method('loadWishlistItem')->with((int) $item->getId())->willReturn($item);

        return $subject;
    }

    /**
     * A quote mock that is constructed, so that it has its resource
     *
     * @param  list<non-empty-string>            $methods
     * @return Mage_Sales_Model_Quote&MockObject
     */
    private function createQuote(array $methods): Mage_Sales_Model_Quote
    {
        return $this->getMockBuilder(Mage_Sales_Model_Quote::class)->onlyMethods($methods)->getMock();
    }

    /**
     * @return MockObject&Subject
     */
    private function createAddressSubject(Mage_Sales_Model_Quote $quote): Subject
    {
        $subject = $this->createPartialMock(Subject::class, [
            'getQuote', 'getShippingAddress', 'getAddressFormAttributeCodes', '_setQuoteAddress', 'isSessionCustomerAddress',
        ]);
        $subject->method('getQuote')->willReturn($quote);
        $subject->method('getShippingAddress')->willReturn($this->createPartialMock(Mage_Sales_Model_Quote_Address::class, []));
        $subject->method('getAddressFormAttributeCodes')->willReturn(['city', 'street']);
        $subject->method('_setQuoteAddress')->willReturnSelf();

        return $subject;
    }

    private function createMethod(string $code, bool $usableInAdmin): Mage_Payment_Model_Method_Abstract
    {
        $method = $this->createPartialMock(
            Mage_Payment_Model_Method_Abstract::class,
            ['getCode', 'isAvailable', 'isApplicableToQuote', 'validate'],
        );
        $method->method('getCode')->willReturn($code);
        $method->method('isAvailable')->willReturn(true);
        $method->method('isApplicableToQuote')->willReturnCallback(
            static fn($quote, int $checks): bool => $usableInAdmin
                || ($checks & Mage_Payment_Model_Method_Abstract::CHECK_USE_INTERNAL) === 0,
        );
        $method->method('validate')->willReturnSelf();

        return $method;
    }

    private function createValidateSubject(string $paymentMethod, ?Mage_Payment_Model_Method_Abstract $methodInstance): Subject
    {
        $payment = Mage::getModel('sales/quote_payment');
        $payment->setMethod($paymentMethod);
        if ($methodInstance instanceof Mage_Payment_Model_Method_Abstract) {
            $payment->setMethodInstance($methodInstance);
        }

        $quote = $this->createQuote(['getAllItems', 'isVirtual', 'getPayment']);
        $quote->method('getAllItems')->willReturn([new Varien_Object()]);
        $quote->method('isVirtual')->willReturn(true);
        $quote->method('getPayment')->willReturn($payment);
        $payment->setQuote($quote);

        $store = $this->createPartialMock(Mage_Core_Model_Store::class, ['getId']);
        $store->method('getId')->willReturn(1);

        // The session quote's customer and store, and its error messages
        $this->sessionErrors = [];
        $session = $this->createPartialMock(Mage_Adminhtml_Model_Session_Quote::class, ['getStore', 'addError']);
        $session->setCustomerId(1);
        $session->method('getStore')->willReturn($store);
        $session->method('addError')->willReturnCallback(function (string $message) use ($session) {
            $this->sessionErrors[] = $message;
            return $session;
        });

        $subject = $this->createPartialMock(Subject::class, ['getQuote', 'getSession']);
        $subject->method('getQuote')->willReturn($quote);
        $subject->method('getSession')->willReturn($session);

        return $subject;
    }

    private function invokeValidate(Subject $subject): void
    {
        (new ReflectionMethod($subject, '_validate'))->invoke($subject);
    }
}
