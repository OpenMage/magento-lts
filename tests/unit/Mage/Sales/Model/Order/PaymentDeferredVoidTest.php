<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Order;

use ArrayObject;
use Mage_Payment_Model_Method_Abstract;
use Mage_Core_Exception;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Order_Config;
use Mage_Sales_Model_Order_Status_History;
use Mage_Sales_Model_Order_Payment as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;

final class PaymentDeferredVoidTest extends OpenMageTest
{
    /**
     * A deferred cancellation leaves the authorization open; the void afterwards calls the gateway once, keeps the
     * order cancelled and records the void in one comment with the cancelled status.
     *
     * @group Model
     */
    public function testDeferredCancellationVoidsOnlyWhenAsked(): void
    {
        /** @var ArrayObject<int, true> $gatewayCalls */
        $gatewayCalls = new ArrayObject();
        $order = $this->createOrder();
        $subject = $this->createSubject($order, true, $gatewayCalls);

        $subject->deferCancellationVoid()->cancel();
        self::assertCount(0, $gatewayCalls);
        self::assertSame(Mage_Sales_Model_Order::STATE_NEW, $order->getState());

        // as Mage_Sales_Model_Order::registerCancellation() after the payment's cancel()
        $order->setData('state', Mage_Sales_Model_Order::STATE_CANCELED)->setStatus('canceled');
        $order->expects(self::never())->method('setState');
        $order->expects(self::once())->method('addStatusHistoryComment')
            ->with(self::stringContains('Canceled order online.'))
            ->willReturn(new Mage_Sales_Model_Order_Status_History());

        self::assertTrue($subject->voidDeferredCancellation());
        self::assertCount(1, $gatewayCalls);
        self::assertSame(Mage_Sales_Model_Order::STATE_CANCELED, $order->getState());
        self::assertSame('canceled', $order->getStatus());

        self::assertFalse($subject->voidDeferredCancellation(), 'The authorization is voided once.');
        self::assertCount(1, $gatewayCalls);
    }

    /**
     * Without the deferral, cancel() voids the authorization at once, as before.
     *
     * @group Model
     */
    public function testCancellationVoidsAtOnceByDefault(): void
    {
        /** @var ArrayObject<int, true> $gatewayCalls */
        $gatewayCalls = new ArrayObject();
        $subject = $this->createSubject($this->createOrder(), true, $gatewayCalls);

        $subject->cancel();

        self::assertCount(1, $gatewayCalls);
        self::assertFalse($subject->voidDeferredCancellation());
        self::assertCount(1, $gatewayCalls);
    }

    /**
     * A payment that cannot be voided online leaves nothing to void after a deferred cancellation.
     *
     * @group Model
     */
    public function testDeferredCancellationOfAnOfflinePaymentLeavesNothingToVoid(): void
    {
        /** @var ArrayObject<int, true> $gatewayCalls */
        $gatewayCalls = new ArrayObject();
        $subject = $this->createSubject($this->createOrder(), false, $gatewayCalls);

        $subject->deferCancellationVoid()->cancel();

        self::assertFalse($subject->voidDeferredCancellation());
        self::assertCount(0, $gatewayCalls);
    }

    /**
     * The deferral applies to the next cancellation only.
     *
     * @group Model
     */
    public function testDeferralAppliesToOneCancellation(): void
    {
        /** @var ArrayObject<int, true> $gatewayCalls */
        $gatewayCalls = new ArrayObject();
        $subject = $this->createSubject($this->createOrder(), true, $gatewayCalls);

        $subject->deferCancellationVoid()->cancel();
        $subject->cancel();

        self::assertCount(1, $gatewayCalls);
    }

    /**
     * After a rollback, the transaction that place() authorized is voided at the gateway, once.
     *
     * @group Model
     */
    public function testRolledBackPlacementIsVoided(): void
    {
        /** @var ArrayObject<int, string> $voids */
        $voids = new ArrayObject();
        $subject = $this->createPlacedSubject(true, true, $voids);

        $subject->place();

        self::assertTrue($subject->voidRolledBackPlacement());
        self::assertSame(['auth-1'], $voids->getArrayCopy(), 'The authorization of the placement is voided.');
        self::assertFalse($subject->voidRolledBackPlacement(), 'The authorization is voided once.');
        self::assertCount(1, $voids);
    }

    /**
     * A placement that failed at the gateway left nothing to void.
     *
     * @group Model
     */
    public function testFailedPlacementLeavesNothingToVoid(): void
    {
        /** @var ArrayObject<int, string> $voids */
        $voids = new ArrayObject();
        $subject = $this->createPlacedSubject(true, true, $voids, true);

        try {
            $subject->place();
            self::fail('The declined authorization was not reported.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('declined', $mageCoreException->getMessage());
        }

        self::assertFalse($subject->voidRolledBackPlacement());
        self::assertCount(0, $voids);
    }

    /**
     * A payment that was not placed has nothing to void.
     *
     * @group Model
     */
    public function testUnplacedPaymentHasNothingToVoid(): void
    {
        /** @var ArrayObject<int, string> $voids */
        $voids = new ArrayObject();

        self::assertFalse($this->createPlacedSubject(true, true, $voids)->voidRolledBackPlacement());
        self::assertCount(0, $voids);
    }

    /**
     * A method without a payment gateway that cannot void has nothing to void; a gateway method that cannot void the
     * placed transaction is reported, so that the admin voids or refunds it at the gateway.
     *
     * @group Model
     */
    public function testRolledBackPlacementThatCannotBeVoided(): void
    {
        /** @var ArrayObject<int, string> $voids */
        $voids = new ArrayObject();
        $offline = $this->createPlacedSubject(false, false, $voids);
        $offline->place();
        self::assertFalse($offline->voidRolledBackPlacement());

        $gateway = $this->createPlacedSubject(false, true, $voids);
        $gateway->place();
        try {
            $gateway->voidRolledBackPlacement();
            self::fail('A transaction that cannot be voided was not reported.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('The payment method cannot void this transaction.', $mageCoreException->getMessage());
        }

        self::assertCount(0, $voids);
    }

    /**
     * A payment whose method authorizes the order at the gateway as transaction "auth-1" when it is placed
     *
     * @param  ArrayObject<int, string> $voids the parent transaction id of each void at the gateway
     * @return MockObject&Subject
     */
    private function createPlacedSubject(bool $canVoid, bool $isGateway, ArrayObject $voids, bool $isDeclined = false): Subject
    {
        $method = $this->createPartialMock(Mage_Payment_Model_Method_Abstract::class, [
            'validate', 'getConfigPaymentAction', 'isInitializeNeeded', 'getConfigData', 'canVoid', 'isGateway', 'void',
        ]);
        $method->method('validate')->willReturnSelf();
        $method->method('getConfigPaymentAction')->willReturn(Mage_Payment_Model_Method_Abstract::ACTION_AUTHORIZE);
        $method->method('isInitializeNeeded')->willReturn(false);
        $method->method('getConfigData')->willReturn('processing');
        $method->method('canVoid')->willReturn($canVoid);
        $method->method('isGateway')->willReturn($isGateway);
        $method->method('void')->willReturnCallback(static function (Subject $payment) use ($voids, $method) {
            $voids->append((string) $payment->getParentTransactionId());
            return $method;
        });

        $config = $this->createPartialMock(Mage_Sales_Model_Order_Config::class, ['getStatusStates']);
        $config->method('getStatusStates')->willReturn([Mage_Sales_Model_Order::STATE_PROCESSING => 'Processing']);

        $order = $this->createOrder();
        $order->setData('state', null)->setStatus(null);
        $order->method('getConfig')->willReturn($config);

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['getMethodInstance', '_authorize'])
            ->getMock();
        $subject->method('getMethodInstance')->willReturn($method);
        $subject->method('_authorize')->willReturnCallback(static function () use ($subject, $isDeclined) {
            if ($isDeclined) {
                throw new Mage_Core_Exception('declined');
            }

            // as Mage_Sales_Model_Order_Payment::_addTransaction() for the gateway's authorization
            $subject->setLastTransId('auth-1');
            return $subject;
        });
        $subject->setOrder($order);

        return $subject;
    }

    /**
     * An order that is not cancellable, so that the cart rule observer of the payment cancellation does nothing
     *
     * @return Mage_Sales_Model_Order&MockObject
     */
    private function createOrder(): Mage_Sales_Model_Order
    {
        $order = $this->getMockBuilder(Mage_Sales_Model_Order::class)
            ->onlyMethods(['canCancel', 'setState', 'addStatusHistoryComment', 'getConfig'])
            ->getMock();
        $order->setData('state', Mage_Sales_Model_Order::STATE_NEW)->setStatus('pending');
        $order->method('canCancel')->willReturn(false);
        // as the order does, without reading the default status of the state from the database
        $order->method('setState')->willReturnCallback(static function (string $state) use ($order): Mage_Sales_Model_Order {
            $order->setData('state', $state);
            return $order;
        });

        return $order;
    }

    /**
     * A payment whose method can void its authorization online, or not, and records each call to the gateway
     *
     * @param  ArrayObject<int, true> $gatewayCalls
     * @return MockObject&Subject
     */
    private function createSubject(Mage_Sales_Model_Order $order, bool $canVoid, ArrayObject $gatewayCalls): Subject
    {
        $method = $this->createPartialMock(Mage_Payment_Model_Method_Abstract::class, ['cancel']);
        $method->method('cancel')->willReturnCallback(static function () use ($gatewayCalls, $method) {
            $gatewayCalls->append(true);
            return $method;
        });

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['canVoid', 'getMethodInstance', 'getAuthorizationTransaction'])
            ->getMock();
        $subject->method('canVoid')->willReturn($canVoid);
        $subject->method('getMethodInstance')->willReturn($method);
        $subject->method('getAuthorizationTransaction')->willReturn(false);
        $subject->setOrder($order);

        return $subject;
    }
}
