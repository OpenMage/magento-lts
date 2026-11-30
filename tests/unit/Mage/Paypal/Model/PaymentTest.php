<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model;

use Mage;
use Mage_Paypal_Model_Api;
use Mage_Paypal_Model_Exception;
use Mage_Paypal_Model_Payment as Subject;
use Mage_Paypal_Model_Transaction;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Order_Payment;
use Mage_Sales_Model_Order_Status_History;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\PaymentTrait;
use PaypalServerSdkLib\Http\ApiResponse;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;

final class PaymentTest extends OpenMageTest
{
    use PaymentTrait;

    private const API_SINGLETON = '_singleton/paypal/api';

    private const TRANSACTION_SINGLETON = '_singleton/paypal/transaction';

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('paypal/payment');
    }

    #[Override]
    protected function tearDown(): void
    {
        Mage::unregister(self::API_SINGLETON);
        Mage::unregister(self::TRANSACTION_SINGLETON);
        parent::tearDown();
    }

    /**
     * The refund guard must accept amounts up to the captured total minus prior
     * refunds, and reject everything else.
     *
     * @dataProvider provideRefundableScenarios
     * @group Model
     */
    public function testAssertRefundable(
        bool $shouldThrow,
        ?float $captured,
        ?float $refunded,
        float $totalPaid,
        float $amount
    ): void {
        $order = Mage::getModel('sales/order')->setTotalPaid($totalPaid);
        $payment = Mage::getModel('sales/order_payment')->setOrder($order);

        if ($captured !== null) {
            $payment->setAdditionalInformation(Subject::PAYPAL_CAPTURED_AMOUNT, $captured);
        }

        if ($refunded !== null) {
            $payment->setAdditionalInformation(Subject::PAYPAL_REFUNDED_AMOUNT, $refunded);
        }

        $method = new ReflectionMethod(Subject::class, '_assertRefundable');

        if ($shouldThrow) {
            $this->expectException(Mage_Paypal_Model_Exception::class);
            $method->invoke(self::$subject, $payment, $amount);

            return;
        }

        self::assertNull($method->invoke(self::$subject, $payment, $amount));
    }

    /**
     * A failed response carries PayPal's error body as an array, not an object.
     *
     * @group Model
     */
    public function testRejectedRefundThrowsPaymentException(): void
    {
        $api = $this->createApiReturningError();
        $api->method('refundCapturedPayment')->willReturn($this->createErrorResponse());

        $order = Mage::getModel('sales/order')->setTotalPaid(100.0)->setOrderCurrencyCode('USD');
        $payment = Mage::getModel('sales/order_payment')->setOrder($order)->setParentTransactionId('CAPTURE-1');
        $payment->setAdditionalInformation(Subject::PAYPAL_CAPTURED_AMOUNT, 100.0);

        $this->expectException(Mage_Paypal_Model_Exception::class);
        $this->expectExceptionMessage('Refund error: The requested action could not be performed. CAPTURE_FULLY_REFUNDED');
        self::$subject->processRefund($payment, 10.0);
    }

    /**
     * @group Model
     */
    public function testRejectedVoidThrowsPaymentException(): void
    {
        $api = $this->createApiReturningError();
        $api->method('voidPayment')->willReturn($this->createErrorResponse());

        $payment = Mage::getModel('sales/order_payment')
            ->setOrder(Mage::getModel('sales/order'))
            ->setTransactionId('AUTH-1');

        $this->expectException(Mage_Paypal_Model_Exception::class);
        $this->expectExceptionMessage('Void error: The requested action could not be performed. CAPTURE_FULLY_REFUNDED');
        self::$subject->processVoid($payment);
    }

    /**
     * @group Model
     */
    public function testReauthorizationRecordsTheNewAuthorization(): void
    {
        $response = $this->createMock(ApiResponse::class);
        $response->method('isError')->willReturn(false);
        $response->method('getBody')->willReturn('{"id":"AUTH-2"}');
        $api = $this->createApiReturningError();
        $api->expects(self::once())->method('reAuthorizeOrder')->with('AUTH-1')->willReturn($response);

        $payment = $this->getMockBuilder(Mage_Sales_Model_Order_Payment::class)->onlyMethods(['save'])->getMock();
        $order = $this->getMockBuilder(Mage_Sales_Model_Order::class)->onlyMethods(['save', 'getPayment', 'addStatusHistoryComment'])->getMock();
        $order->method('addStatusHistoryComment')->willReturn($this->createMock(Mage_Sales_Model_Order_Status_History::class));
        $order->method('getPayment')->willReturn($payment);
        $payment->setOrder($order);

        $transactionManager = $this->createMock(Mage_Paypal_Model_Transaction::class);
        $transactionManager->expects(self::once())
            ->method('recordReauthorization')
            ->with($payment, $response, 'AUTH-1')
            ->willReturn('AUTH-2');
        Mage::unregister(self::TRANSACTION_SINGLETON);
        Mage::register(self::TRANSACTION_SINGLETON, $transactionManager);

        self::$subject->reauthorizePayment('AUTH-1', $order);

        self::assertTrue($payment->getAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_REAUTHORIZED));
    }

    private function createApiReturningError(): Mage_Paypal_Model_Api&MockObject
    {
        $api = $this->createMock(Mage_Paypal_Model_Api::class);
        $api->method('setStore')->willReturnSelf();
        Mage::unregister(self::API_SINGLETON);
        Mage::register(self::API_SINGLETON, $api);

        return $api;
    }

    private function createErrorResponse(): ApiResponse
    {
        $body = [
            'name' => 'UNPROCESSABLE_ENTITY',
            'message' => 'The requested action could not be performed.',
            'details' => [['issue' => 'CAPTURE_FULLY_REFUNDED', 'description' => 'Capture has already been fully refunded']],
        ];
        $response = $this->createMock(ApiResponse::class);
        $response->method('isError')->willReturn(true);
        $response->method('getResult')->willReturn($body);
        $response->method('getBody')->willReturn((string) json_encode($body));

        return $response;
    }
}
