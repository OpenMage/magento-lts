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
use Mage_Paypal_Model_Exception;
use Mage_Paypal_Model_Payment;
use Mage_Paypal_Model_Transaction as Subject;
use Mage_Sales_Model_Order_Payment;
use Mage_Sales_Model_Order_Payment_Transaction;
use Mage_Sales_Model_Quote_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use PaypalServerSdkLib\Http\ApiResponse;
use PaypalServerSdkLib\Models\Builders\AuthorizationWithAdditionalDataBuilder;
use PaypalServerSdkLib\Models\Builders\OrderBuilder;
use PaypalServerSdkLib\Models\Builders\PaymentAuthorizationBuilder;
use PaypalServerSdkLib\Models\Builders\PaymentCollectionBuilder;
use PaypalServerSdkLib\Models\Builders\PaymentSourceResponseBuilder;
use PaypalServerSdkLib\Models\Builders\PurchaseUnitBuilder;
use PHPUnit\Framework\MockObject\MockObject;

final class TransactionTest extends OpenMageTest
{
    /**
     * @group Model
     */
    public function testUpdatePaymentAfterAuthorizationKeepsCheckoutMarkers(): void
    {
        $payment = $this->getMockBuilder(Mage_Sales_Model_Quote_Payment::class)
            ->onlyMethods(['save'])
            ->getMock();
        $payment->setAdditionalInformation(Mage_Paypal_Model_Payment::PAYPAL_SHORTCUT_ORDER_ID, '5O190127TN364715T')
            ->setAdditionalInformation(Mage_Paypal_Model_Payment::PAYPAL_REQUEST_ID, 'REQ-1');

        $authorization = AuthorizationWithAdditionalDataBuilder::init()->id('AUTH-1')->status('CREATED')->build();
        $order = OrderBuilder::init()
            ->purchaseUnits([
                PurchaseUnitBuilder::init()
                    ->payments(PaymentCollectionBuilder::init()->authorizations([$authorization])->build())
                    ->build(),
            ])
            ->paymentSource(PaymentSourceResponseBuilder::init()->build())
            ->build();
        $response = $this->createMock(ApiResponse::class);
        $response->method('getResult')->willReturn($order);
        $response->method('getBody')->willReturn('{"id":"5O190127TN364715T","status":"COMPLETED"}');

        /** @var Subject $subject */
        $subject = Mage::getModel('paypal/transaction');
        $subject->updatePaymentAfterAuthorization($payment, $response);

        self::assertSame('AUTH-1', $payment->getAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_ID));
        self::assertSame('5O190127TN364715T', $payment->getAdditionalInformation(Mage_Paypal_Model_Payment::PAYPAL_SHORTCUT_ORDER_ID));
        self::assertSame('REQ-1', $payment->getAdditionalInformation(Mage_Paypal_Model_Payment::PAYPAL_REQUEST_ID));
        self::assertIsArray($payment->getAdditionalInformation(Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS));
    }

    /**
     * @group Model
     */
    public function testRecordReauthorizationSwitchesToTheNewAuthorization(): void
    {
        $payment = $this->createOrderPayment('2026-12-01T00:00:00Z');
        $newTransaction = $this->createTransactionMock();
        $newTransaction->expects(self::once())->method('save');
        $previousTransaction = $this->createTransactionMock();
        $previousTransaction->method('loadByTxnId')->with('AUTH-1')->willReturnCallback(
            static fn() => $previousTransaction->setId(10),
        );
        $previousTransaction->expects(self::once())->method('save');
        $subject = $this->createSubject($newTransaction, $previousTransaction);

        $authorizationId = $subject->recordReauthorization(
            $payment,
            $this->createReauthorizationResponse('AUTH-2', '2026-12-20T00:00:00Z'),
            'AUTH-1',
        );

        self::assertSame('AUTH-2', $authorizationId);
        self::assertSame('AUTH-2', $payment->getAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_ID));
        self::assertSame('2026-12-20T00:00:00Z', $payment->getAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME));
        self::assertSame('AUTH-2', $payment->getLastTransId());
        self::assertSame('AUTH-2', $newTransaction->getTxnId());
        self::assertSame('AUTH-1', $newTransaction->getParentTxnId());
        self::assertSame(Mage_Sales_Model_Order_Payment_Transaction::TYPE_AUTH, $newTransaction->getTxnType());
        self::assertSame(0, $newTransaction->getIsClosed());
        self::assertSame('2026-12-20T00:00:00Z', $newTransaction->getAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME));
        self::assertSame(1, $previousTransaction->getIsClosed());
    }

    /**
     * @group Model
     */
    public function testRecordReauthorizationKeepsThePreviousExpiryWhenPaypalSendsNone(): void
    {
        $payment = $this->createOrderPayment('2026-12-01T00:00:00Z');
        $newTransaction = $this->createTransactionMock();
        $previousTransaction = $this->createTransactionMock();
        $previousTransaction->method('loadByTxnId')->willReturnSelf();
        $subject = $this->createSubject($newTransaction, $previousTransaction);

        $subject->recordReauthorization($payment, $this->createReauthorizationResponse('AUTH-2', null), 'AUTH-1');

        self::assertSame('2026-12-01T00:00:00Z', $payment->getAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME));
        self::assertSame('2026-12-01T00:00:00Z', $newTransaction->getAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME));
    }

    /**
     * @group Model
     */
    public function testRecordReauthorizationRefusesAResponseWithoutAuthorizationId(): void
    {
        $payment = $this->createOrderPayment('2026-12-01T00:00:00Z');
        $response = $this->createMock(ApiResponse::class);
        $response->method('getResult')->willReturn(['name' => 'INTERNAL_SERVER_ERROR']);

        $this->expectException(Mage_Paypal_Model_Exception::class);
        Mage::getModel('paypal/transaction')->recordReauthorization($payment, $response, 'AUTH-1');
    }

    private function createOrderPayment(string $expirationTime): Mage_Sales_Model_Order_Payment
    {
        $payment = $this->getMockBuilder(Mage_Sales_Model_Order_Payment::class)
            ->onlyMethods(['save'])
            ->getMock();
        $payment->setOrder(Mage::getModel('sales/order'))
            ->setLastTransId('AUTH-1')
            ->setAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_ID, 'AUTH-1')
            ->setAdditionalInformation(Subject::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME, $expirationTime);

        return $payment;
    }

    /**
     * @return Mage_Sales_Model_Order_Payment_Transaction&MockObject
     */
    private function createTransactionMock(): Mage_Sales_Model_Order_Payment_Transaction
    {
        return $this->getMockBuilder(Mage_Sales_Model_Order_Payment_Transaction::class)
            ->onlyMethods(['save', 'loadByTxnId'])
            ->getMock();
    }

    private function createSubject(
        Mage_Sales_Model_Order_Payment_Transaction $newTransaction,
        Mage_Sales_Model_Order_Payment_Transaction $previousTransaction
    ): Subject {
        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['getTransaction'])
            ->getMock();
        $subject->method('getTransaction')->willReturnOnConsecutiveCalls($newTransaction, $previousTransaction);

        return $subject;
    }

    private function createReauthorizationResponse(string $authorizationId, ?string $expirationTime): ApiResponse
    {
        $builder = PaymentAuthorizationBuilder::init()->id($authorizationId)->status('CREATED');
        if ($expirationTime !== null) {
            $builder->expirationTime($expirationTime);
        }

        $response = $this->createMock(ApiResponse::class);
        $response->method('getResult')->willReturn($builder->build());
        $response->method('getBody')->willReturn('{"id":"' . $authorizationId . '","status":"CREATED"}');

        return $response;
    }
}
