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
use Mage_Adminhtml_Model_Session;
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
use Mage_Sales_Model_Order_Payment;
use Mage_Sales_Model_Order_Status_History;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Resource_Order;
use Mage_Sales_Model_Service_Quote;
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
     * The steps of an order edit up to the commit
     */
    private const EDIT_STEPS = ['begin', 'lock stock', 'defer void', 'cancel', 'submit', 'save old order', 'save new order'];

    private const ADMIN_SESSION = '_singleton/adminhtml/session';

    /**
     * Error messages that _validate() added to the session
     *
     * @var string[]
     */
    private array $sessionErrors = [];

    /**
     * Error messages that createOrder() added to the admin session
     *
     * @var list<string>
     */
    private array $adminErrors = [];

    protected function tearDown(): void
    {
        Mage::unregister(self::ADMIN_SESSION);
        Mage::unregister('current_order');
        parent::tearDown();
    }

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

        $subject = $this->createPartialMock(Subject::class, ['getQuote', 'getSession', '_prepareCustomer', '_validate']);
        $subject->method('getQuote')->willReturn($quote);
        // a new order, not an edit
        $subject->method('getSession')->willReturn($this->createSidebarSession(0));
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
     * An order edit cancels the old order, places the new one and saves both in one transaction, and voids the old
     * order's payment authorization only after the commit.
     *
     * @group Model
     */
    public function testCreateOrderCommitsAnEditBeforeVoidingThePayment(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, null);

        $subject->createOrder();

        self::assertSame([...self::EDIT_STEPS, 'commit', 'void', 'save old order again'], $calls);
        self::assertSame([], $this->adminErrors);
    }

    /**
     * An edit that fails after the old order was cancelled rolls the cancellation back (the order, the stock it
     * returned) and leaves the old order's payment authorization alone. Once the new order was submitted, its
     * payment is voided after the rollback.
     *
     * @param list<string> $expectedCalls
     * @group Model
     */
    #[DataProvider('provideFailingOrderEditSteps')]
    public function testCreateOrderRollsBackAFailedEdit(string $failingStep, array $expectedCalls): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, $failingStep);

        try {
            $subject->createOrder();
            self::fail('The failed edit was not reported.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame($failingStep === 'cancel' ? 'Could not cancel the old order during order edit.' : 'failed', $mageCoreException->getMessage());
        }

        self::assertSame($expectedCalls, $calls);
        self::assertSame([], $this->adminErrors);
    }

    /**
     * When the payment of the rolled back new order cannot be voided, the admin is told to void it at the gateway,
     * and the edit's failure is still reported.
     *
     * @group Model
     */
    public function testCreateOrderReportsANewPaymentThatCannotBeVoided(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, 'save new order', 'void new payment');

        try {
            $subject->createOrder();
            self::fail('The failed edit was not reported.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('failed', $mageCoreException->getMessage());
        }

        self::assertSame([...self::EDIT_STEPS, 'rollback', 'void new payment'], $calls);
        self::assertCount(1, $this->adminErrors);
        self::assertStringContainsString('Order #100000077-1 was not saved, but its payment transaction &quot;txn-1&quot; could not be voided', $this->adminErrors[0]);
    }

    /**
     * An after-commit callback that fails does not undo the committed edit: the old authorization is still voided,
     * the order is returned, and the admin is told.
     *
     * @group Model
     */
    public function testCreateOrderCompletesAnEditWhoseAfterCommitCallbackFails(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, 'after commit');

        self::assertSame('100000077-1', $subject->createOrder()->getIncrementId());

        self::assertSame([...self::EDIT_STEPS, 'commit', 'after commit', 'void', 'save old order again'], $calls);
        self::assertCount(1, $this->adminErrors);
        self::assertStringContainsString('Order #100000077-1 was saved, but processing after the save failed', $this->adminErrors[0]);
    }

    /**
     * An edit inside a transaction of the caller is refused before anything changes: a rollback by the caller would
     * leave the new order's payment open at the gateway.
     *
     * @group Model
     */
    public function testCreateOrderRefusesAnEditInsideAnotherTransaction(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, null, null, false, 1);

        try {
            $subject->createOrder();
            self::fail('The edit inside another transaction was not refused.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('An order cannot be edited inside another database transaction.', $mageCoreException->getMessage());
        }

        self::assertSame([], $calls);
    }

    /**
     * A new order may still be placed inside a transaction of the caller, as before.
     *
     * @group Model
     */
    public function testCreateOrderPlacesANewOrderInsideAnotherTransaction(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, false, null, null, false, 1);

        $subject->createOrder();

        self::assertSame(['submit'], $calls);
    }

    /**
     * A new order is placed as before: it has no old order to cancel, and no transaction around it.
     *
     * @group Model
     */
    public function testCreateOrderWithoutAnEditUsesNoTransaction(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, false, null);

        $subject->createOrder();

        self::assertSame(['submit'], $calls);
    }

    /**
     * When the payment gateway refuses the void after the edit is committed, the admin is told to void the
     * authorization, and the order's comments say so; the edit stays.
     *
     * @group Model
     */
    public function testCreateOrderReportsAVoidThatFailsAfterTheEdit(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, 'void');

        $subject->createOrder();

        self::assertSame([...self::EDIT_STEPS, 'commit', 'void', 'comment', 'save old order again'], $calls);
        self::assertCount(1, $this->adminErrors);
        self::assertStringContainsString('Order #100000077 was canceled, but its payment authorization could not be voided', $this->adminErrors[0]);
    }

    /**
     * When the gateway voided the old authorization but the order save that records the void fails, the admin is
     * told that the authorization was voided, not to void it again.
     *
     * @group Model
     */
    public function testCreateOrderReportsAVoidThatCannotBeRecorded(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, 'save old order again');

        $subject->createOrder();

        self::assertSame([...self::EDIT_STEPS, 'commit', 'void', 'save old order again'], $calls);
        self::assertCount(1, $this->adminErrors);
        self::assertStringContainsString('The payment authorization of order #100000077 was voided, but the void could not be recorded', $this->adminErrors[0]);
    }

    /**
     * An edit that creates the customer's account saves the customer in the transaction, and sends the new account
     * email only after the commit.
     *
     * @group Model
     */
    public function testCreateOrderSendsTheNewAccountEmailAfterTheCommit(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, null, null, true);

        $subject->createOrder();

        self::assertSame(
            ['begin', 'lock stock', 'defer void', 'cancel', 'submit', 'save customer', 'save old order', 'save new order', 'commit', 'void', 'save old order again', 'email'],
            $calls,
        );
    }

    /**
     * An edit that creates the customer's account and fails sends no new account email.
     *
     * @group Model
     */
    public function testCreateOrderSendsNoNewAccountEmailForAFailedEdit(): void
    {
        $calls = [];
        $subject = $this->createOrderEditSubject($calls, true, 'save new order', null, true);

        try {
            $subject->createOrder();
            self::fail('The failed edit was not reported.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertNotSame('', $mageCoreException->getMessage());
        }

        self::assertSame(
            ['begin', 'lock stock', 'defer void', 'cancel', 'submit', 'save customer', 'save old order', 'save new order', 'rollback', 'void new payment'],
            $calls,
        );
    }

    /**
     * An order create model that edits order 77, or creates a new order, and logs the steps of createOrder()
     *
     * The order resource keeps the transaction level as the database adapter does: a COMMIT that fails leaves the
     * transaction open, and the after-commit callbacks run once the level is back to 0.
     *
     * @param  list<string>       $calls         the steps, in order
     * @param  null|string        $failingStep   the step that throws
     * @param  null|string        $secondFailure another step that throws
     * @param  bool               $isNewAccount  whether the order creates the customer's account
     * @param  int                $outerLevel    the transaction level before the edit
     * @return MockObject&Subject
     */
    private function createOrderEditSubject(
        array &$calls,
        bool $isEdit,
        ?string $failingStep,
        ?string $secondFailure = null,
        bool $isNewAccount = false,
        int $outerLevel = 0
    ): Subject {
        $step = static function (string $name) use (&$calls, $failingStep, $secondFailure): void {
            $calls[] = $name;
            if ($name === $failingStep || $name === $secondFailure) {
                throw new Mage_Core_Exception('failed');
            }
        };

        $level = $outerLevel;
        $resource = $this->createPartialMock(Mage_Sales_Model_Resource_Order::class, ['beginTransaction', 'commit', 'rollBack']);
        $resource->method('beginTransaction')->willReturnCallback(static function () use ($step, $resource, &$level) {
            $step('begin');
            ++$level;
            return $resource;
        });
        $resource->method('commit')->willReturnCallback(static function () use ($step, $resource, &$level, $failingStep) {
            $step('commit');
            --$level;
            if ($failingStep === 'after commit') {
                $step('after commit');
            }

            return $resource;
        });
        $resource->method('rollBack')->willReturnCallback(static function () use ($step, $resource, &$level) {
            $step('rollback');
            $level = max(0, $level - 1);
            return $resource;
        });

        $oldPayment = $this->createPartialMock(Mage_Sales_Model_Order_Payment::class, ['deferCancellationVoid', 'voidDeferredCancellation']);
        $oldPayment->method('deferCancellationVoid')->willReturnCallback(static function () use ($step, $oldPayment) {
            $step('defer void');
            return $oldPayment;
        });
        $oldPayment->method('voidDeferredCancellation')->willReturnCallback(static function () use ($step): bool {
            $step('void');
            return true;
        });

        $oldOrder = $this->getMockBuilder(Mage_Sales_Model_Order::class)
            ->onlyMethods(['getResource', 'getPayment', 'cancel', 'isCanceled', 'save', 'addStatusHistoryComment'])
            ->getMock();
        $oldOrder->setIncrementId('100000077');
        if ($isEdit) {
            $oldOrder->setId(77);
        }

        $isCanceled = false;
        $oldOrder->method('getResource')->willReturn($resource);
        $oldOrder->method('getPayment')->willReturn($oldPayment);
        $oldOrder->method('cancel')->willReturnCallback(static function () use (&$calls, $failingStep, &$isCanceled, $oldOrder) {
            $calls[] = 'cancel';
            $isCanceled = $failingStep !== 'cancel';
            return $oldOrder;
        });
        $oldOrder->method('isCanceled')->willReturnCallback(static function () use (&$isCanceled): bool {
            return $isCanceled;
        });
        $oldOrder->method('save')->willReturnCallback(static function () use ($step, &$calls, $oldOrder) {
            $step(in_array('save old order', $calls, true) ? 'save old order again' : 'save old order');
            return $oldOrder;
        });
        $oldOrder->method('addStatusHistoryComment')->willReturnCallback(static function () use ($step) {
            $step('comment');
            return new Mage_Sales_Model_Order_Status_History();
        });

        // a payment method without 3-D Secure validation, for the observers of checkout_submit_all_after
        $method = $this->createPartialMock(Mage_Payment_Model_Method_Abstract::class, ['getCode']);
        $newPayment = $this->createPartialMock(Mage_Sales_Model_Order_Payment::class, ['getMethodInstance', 'voidRolledBackPlacement']);
        $newPayment->method('getMethodInstance')->willReturn($method);
        $newPayment->method('voidRolledBackPlacement')->willReturnCallback(static function () use ($step): bool {
            $step('void new payment');
            return true;
        });
        $newPayment->setLastTransId('txn-1');

        $newOrder = $this->getMockBuilder(Mage_Sales_Model_Order::class)->onlyMethods(['getPayment', 'save'])->getMock();
        $newOrder->setId(78)->setIncrementId('100000077-1');
        $newOrder->method('getPayment')->willReturn($newPayment);
        $newOrder->method('save')->willReturnCallback(static function () use ($step, $newOrder) {
            $step('save new order');
            return $newOrder;
        });

        $customer = $this->createPartialMock(Mage_Customer_Model_Customer::class, ['getId', 'isInStore', 'save', 'sendNewAccountEmail']);
        $customer->method('getId')->willReturn($isNewAccount ? null : 5);
        $customer->method('isInStore')->willReturn(!$isNewAccount);
        $customer->method('save')->willReturnCallback(static function () use ($step, $customer) {
            $step('save customer');
            return $customer;
        });
        $customer->method('sendNewAccountEmail')->willReturnCallback(static function () use ($step, $customer) {
            $step('email');
            return $customer;
        });

        $quote = $this->createQuote(['getCustomer']);
        $quote->method('getCustomer')->willReturn($customer);
        $quote->setCustomerIsGuest(false);
        // the stock of the order is handled by the service, which is mocked
        $quote->setInventoryProcessed(true);

        // as the service: the order is registered before it is saved and placed
        $newOrder->setQuote($quote);
        $service = $this->createPartialMock(Mage_Sales_Model_Service_Quote::class, ['submitOrder']);
        $service->method('submitOrder')->willReturnCallback(static function () use ($step, $newOrder) {
            Mage::unregister('current_order');
            Mage::register('current_order', $newOrder);
            $step('submit');
            return $newOrder;
        });

        $session = $this->createPartialMock(Mage_Adminhtml_Model_Session_Quote::class, ['getOrder', 'getStore']);
        $session->method('getOrder')->willReturn($oldOrder);
        $session->method('getStore')->willReturn($this->createPartialMock(Mage_Core_Model_Store::class, []));

        $adminSession = $this->createPartialMock(Mage_Adminhtml_Model_Session::class, ['addError']);
        $adminSession->method('addError')->willReturnCallback(function (string $message) use ($adminSession) {
            $this->adminErrors[] = $message;
            return $adminSession;
        });
        Mage::unregister(self::ADMIN_SESSION);
        Mage::register(self::ADMIN_SESSION, $adminSession);

        $subject = $this->createPartialMock(Subject::class, [
            '_prepareCustomer', 'collectPendingTotals', '_validate', '_prepareQuoteItems', 'getQuote', 'getSession', 'createQuoteService',
            'getTransactionLevel', 'lockEditedStock',
        ]);
        $subject->method('getQuote')->willReturn($quote);
        $subject->method('getSession')->willReturn($session);
        $subject->method('createQuoteService')->willReturn($service);
        $subject->method('getTransactionLevel')->willReturnCallback(static function () use (&$level): int {
            return $level;
        });
        $subject->method('lockEditedStock')->willReturnCallback(static function () use ($step): void {
            $step('lock stock');
        });

        return $subject;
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
