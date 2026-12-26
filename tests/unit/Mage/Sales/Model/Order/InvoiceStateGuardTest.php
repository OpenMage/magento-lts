<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Order;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Core_Exception;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Order_Invoice as Subject;
use Mage_Sales_Model_Order_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * An invoice is canceled only while open, voided only while paid and voidable, and captured only while
 * capturable, so that the order's invoiced and paid totals cannot be reversed or added again
 */
final class InvoiceStateGuardTest extends OpenMageTest
{
    #[Group('Model')]
    #[DataProvider('provideCancelStates')]
    public function testCancelRequiresOpenState(int $state, bool $allowed): void
    {
        [$subject, $order, $payment] = $this->createSubject($state);
        $payment->expects($allowed ? self::once() : self::never())->method('cancelInvoice')->willReturnSelf();

        if (!$allowed) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('Invoice cannot be canceled.');
        }

        try {
            $subject->cancel();
        } finally {
            self::assertSame($allowed ? Subject::STATE_CANCELED : $state, $subject->getState());
            self::assertEquals($allowed ? 0 : 10, $order->getSubtotalInvoiced());
        }
    }

    public static function provideCancelStates(): Generator
    {
        yield 'open' => [Subject::STATE_OPEN, true];
        yield 'paid' => [Subject::STATE_PAID, false];
        yield 'canceled' => [Subject::STATE_CANCELED, false];
    }

    /**
     * void() cancels the paid invoice it voids
     */
    #[Group('Model')]
    #[DataProvider('provideVoidStates')]
    public function testVoidRequiresVoidablePaidInvoice(int $state, bool $canVoidFlag, bool $allowed): void
    {
        [$subject, $order, $payment] = $this->createSubject($state);
        $subject->setCanVoidFlag($canVoidFlag);
        $payment->expects($allowed ? self::once() : self::never())->method('void')->willReturnSelf();
        $payment->expects($allowed ? self::once() : self::never())->method('cancelInvoice')->willReturnSelf();

        if (!$allowed) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('Invoice cannot be voided.');
        }

        try {
            $subject->void();
        } finally {
            self::assertSame($allowed ? Subject::STATE_CANCELED : $state, $subject->getState());
            self::assertEquals($allowed ? 0 : 10, $order->getTotalPaid());
        }

        // the paid invoice can be canceled only through void()
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Invoice cannot be canceled.');
        $subject->cancel();
    }

    public static function provideVoidStates(): Generator
    {
        yield 'paid and voidable' => [Subject::STATE_PAID, true, true];
        yield 'paid, not voidable' => [Subject::STATE_PAID, false, false];
        yield 'open' => [Subject::STATE_OPEN, true, false];
        yield 'canceled' => [Subject::STATE_CANCELED, true, false];
    }

    #[Group('Model')]
    #[DataProvider('provideCaptureStates')]
    public function testCaptureRequiresCapturableState(int $state, bool $allowed): void
    {
        [$subject, , $payment] = $this->createSubject($state);
        $payment->method('canCapture')->willReturn(true);
        $payment->expects($allowed ? self::once() : self::never())->method('capture')->willReturnSelf();

        if (!$allowed) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('Invoice cannot be captured.');
        }

        $subject->capture();
    }

    public static function provideCaptureStates(): Generator
    {
        yield 'open' => [Subject::STATE_OPEN, true];
        yield 'paid' => [Subject::STATE_PAID, false];
        yield 'canceled' => [Subject::STATE_CANCELED, false];
    }

    /**
     * @return array{Subject, Mage_Sales_Model_Order&MockObject, Mage_Sales_Model_Order_Payment&MockObject}
     */
    private function createSubject(int $state): array
    {
        $payment = $this->createPartialMock(
            Mage_Sales_Model_Order_Payment::class,
            ['cancelInvoice', 'void', 'capture', 'canCapture'],
        );

        $order = $this->createPartialMock(Mage_Sales_Model_Order::class, ['getPayment', 'setState']);
        $order->method('getPayment')->willReturn($payment);
        $order->method('setState')->willReturnSelf();
        $order->setSubtotalInvoiced(10)->setBaseSubtotalInvoiced(10)
            ->setTotalInvoiced(10)->setBaseTotalInvoiced(10)
            ->setTotalPaid(10)->setBaseTotalPaid(10);

        $subject = $this->createPartialMock(Subject::class, ['getAllItems', 'getOrder']);
        $subject->method('getAllItems')->willReturn([]);
        $subject->method('getOrder')->willReturn($order);
        $subject->setState($state)
            ->setGrandTotal(10)->setBaseGrandTotal(10)
            ->setSubtotal(10)->setBaseSubtotal(10);

        return [$subject, $order, $payment];
    }
}
