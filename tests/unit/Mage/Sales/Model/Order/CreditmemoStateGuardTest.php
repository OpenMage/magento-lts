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
use Mage_Sales_Model_Order_Creditmemo as Subject;
use Mage_Sales_Model_Order_Payment;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * Only an open (pending) credit memo can be canceled, so that a refunded one cannot reverse the order's
 * refunded quantities and totals, once or repeatedly
 */
final class CreditmemoStateGuardTest extends OpenMageTest
{
    #[Group('Model')]
    #[DataProvider('provideStates')]
    public function testCancelRequiresOpenState(int $state, bool $allowed): void
    {
        [$subject, $order] = $this->createSubject($state, $allowed ? 1 : 0);

        if (!$allowed) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('Credit memo cannot be canceled.');
        }

        try {
            $subject->cancel();
        } finally {
            self::assertSame($allowed ? Subject::STATE_CANCELED : $state, $subject->getState());
            self::assertEquals($allowed ? 0 : 10, $order->getSubtotalRefunded());
        }
    }

    public static function provideStates(): Generator
    {
        yield 'open' => [Subject::STATE_OPEN, true];
        yield 'refunded' => [Subject::STATE_REFUNDED, false];
        yield 'canceled' => [Subject::STATE_CANCELED, false];
    }

    #[Group('Model')]
    public function testCancelIsNotRepeated(): void
    {
        [$subject, $order] = $this->createSubject(Subject::STATE_OPEN, 1);
        $subject->cancel();

        try {
            $subject->cancel();
            self::fail('A canceled credit memo was canceled again');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Credit memo cannot be canceled.', $mageCoreException->getMessage());
        }

        self::assertEquals(0, $order->getSubtotalRefunded());
        self::assertEquals(0, $order->getTotalOfflineRefunded());
    }

    /**
     * @return array{Subject, Mage_Sales_Model_Order}
     */
    private function createSubject(int $state, int $expectedPaymentCancels): array
    {
        $payment = $this->createPartialMock(Mage_Sales_Model_Order_Payment::class, ['cancelCreditmemo']);
        $payment->expects(self::exactly($expectedPaymentCancels))->method('cancelCreditmemo')->willReturnSelf();

        $order = $this->createPartialMock(Mage_Sales_Model_Order::class, ['getPayment']);
        $order->method('getPayment')->willReturn($payment);
        $order->setSubtotalRefunded(10)->setBaseSubtotalRefunded(10)
            ->setTotalOfflineRefunded(10)->setBaseTotalOfflineRefunded(10);

        $subject = $this->createPartialMock(Subject::class, ['getAllItems', 'getOrder']);
        $subject->method('getAllItems')->willReturn([]);
        $subject->method('getOrder')->willReturn($order);
        $subject->setState($state)
            ->setGrandTotal(10)->setBaseGrandTotal(10)
            ->setSubtotal(10)->setBaseSubtotal(10);

        return [$subject, $order];
    }
}
