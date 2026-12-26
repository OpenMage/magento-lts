<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Controllers\Sales\Order;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Adminhtml_Model_Session;
use Mage_Adminhtml_Sales_Order_CreditmemoController;
use Mage_Adminhtml_Sales_Order_InvoiceController;
use Mage_Sales_Model_Order_Creditmemo;
use Mage_Sales_Model_Order_Invoice;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * The credit memo and invoice actions check that the document's state allows the transition, and show an
 * error instead of running it
 */
final class DocumentStateGuardControllerTest extends OpenMageTest
{
    #[Group('Controller')]
    #[DataProvider('provideCreditmemoActions')]
    public function testCreditmemoActionRequiresState(string $action, string $check, string $transition, bool $allowed, string $expectedMessage): void
    {
        $creditmemo = $this->createPartialMock(Mage_Sales_Model_Order_Creditmemo::class, ['getId', $check, $transition]);
        $creditmemo->method('getId')->willReturn(9);
        $creditmemo->method($check)->willReturn($allowed);
        $creditmemo->expects($allowed ? self::once() : self::never())->method($transition)->willReturnSelf();

        $session = $this->createSession($allowed, $expectedMessage);

        $subject = $this->createPartialMock(
            Mage_Adminhtml_Sales_Order_CreditmemoController::class,
            ['_initCreditmemo', '_saveCreditmemo', '_getSession', '_redirect'],
        );
        $subject->method('_initCreditmemo')->willReturn($creditmemo);
        $subject->expects($allowed ? self::once() : self::never())->method('_saveCreditmemo')->willReturnSelf();
        $subject->method('_getSession')->willReturn($session);
        $subject->expects(self::once())->method('_redirect')->with('*/*/view', ['creditmemo_id' => 9])->willReturnSelf();

        match ($action) {
            'cancel' => $subject->cancelAction(),
            'void' => $subject->voidAction(),
            default => self::fail('Unknown action ' . $action),
        };
    }

    public static function provideCreditmemoActions(): Generator
    {
        yield 'cancel open' => ['cancel', 'canCancel', 'cancel', true, 'The credit memo has been canceled.'];
        yield 'cancel refunded or canceled' => ['cancel', 'canCancel', 'cancel', false, 'Credit memo cannot be canceled.'];
        yield 'void' => ['void', 'canVoid', 'cancel', false, 'Credit memo cannot be voided.'];
    }

    #[Group('Controller')]
    #[DataProvider('provideInvoiceActions')]
    public function testInvoiceActionRequiresState(string $action, string $check, bool $allowed, string $expectedMessage): void
    {
        $invoice = $this->createPartialMock(Mage_Sales_Model_Order_Invoice::class, ['getId', $check, $action]);
        $invoice->method('getId')->willReturn(9);
        $invoice->method($check)->willReturn($allowed);
        $invoice->expects($allowed ? self::once() : self::never())->method($action)->willReturnSelf();

        $session = $this->createSession($allowed, $expectedMessage);

        $subject = $this->createPartialMock(
            Mage_Adminhtml_Sales_Order_InvoiceController::class,
            ['_initInvoice', '_saveInvoice', '_getSession', '_redirect'],
        );
        $subject->method('_initInvoice')->willReturn($invoice);
        $subject->expects($allowed ? self::once() : self::never())->method('_saveInvoice')->willReturnSelf();
        $subject->method('_getSession')->willReturn($session);
        $subject->expects(self::once())->method('_redirect')->with('*/*/view', ['invoice_id' => 9])->willReturnSelf();

        match ($action) {
            'capture' => $subject->captureAction(),
            'cancel' => $subject->cancelAction(),
            'void' => $subject->voidAction(),
            default => self::fail('Unknown action ' . $action),
        };
    }

    public static function provideInvoiceActions(): Generator
    {
        yield 'capture capturable' => ['capture', 'canCapture', true, 'The invoice has been captured.'];
        yield 'capture paid or canceled' => ['capture', 'canCapture', false, 'Invoice cannot be captured.'];
        yield 'cancel open' => ['cancel', 'canCancel', true, 'The invoice has been canceled.'];
        yield 'cancel paid or canceled' => ['cancel', 'canCancel', false, 'Invoice cannot be canceled.'];
        yield 'void voidable' => ['void', 'canVoid', true, 'The invoice has been voided.'];
        yield 'void not voidable' => ['void', 'canVoid', false, 'Invoice cannot be voided.'];
    }

    private function createSession(bool $allowed, string $expectedMessage): Mage_Adminhtml_Model_Session
    {
        $session = $this->createPartialMock(Mage_Adminhtml_Model_Session::class, ['addSuccess', 'addError']);
        $session->expects($allowed ? self::once() : self::never())->method('addSuccess')->with($expectedMessage)->willReturnSelf();
        $session->expects($allowed ? self::never() : self::once())->method('addError')->with($expectedMessage)->willReturnSelf();

        return $session;
    }
}
