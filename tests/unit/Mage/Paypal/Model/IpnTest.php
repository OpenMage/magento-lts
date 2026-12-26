<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model;

use Exception;
use Mage_Paypal_Model_Config;
use Mage_Paypal_Model_Ipn as Subject;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Order_Payment;
use Mage_Sales_Model_Order_Payment_Transaction;
use Mage_Sales_Model_Order_Status_History;
use Mage_Sales_Model_Recurring_Profile;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\IpnTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use ReflectionProperty;

/**
 * An IPN that PayPal confirms is accepted only when it concerns this merchant: the receiver matches the configured
 * merchant email, or without an email, it refers to a transaction or recurring profile of this merchant.
 */
final class IpnTest extends OpenMageTest
{
    use IpnTrait;

    /**
     * @param array<string, mixed> $request
     * @param list<string>         $recordedTransactionIds
     */
    #[DataProvider('provideVerifyOrderData')]
    public function testVerifyOrder(string $merchantEmail, array $request, array $recordedTransactionIds, bool $accepted): void
    {
        $payment = $this->createPartialMock(Mage_Sales_Model_Order_Payment::class, ['lookupTransaction']);
        $payment->method('lookupTransaction')->willReturnCallback(
            static fn(string $transactionId): false|Mage_Sales_Model_Order_Payment_Transaction => in_array($transactionId, $recordedTransactionIds, true)
                ? new Mage_Sales_Model_Order_Payment_Transaction()
                : false,
        );
        $order = $this->createPartialMock(Mage_Sales_Model_Order::class, ['getPayment']);
        $order->method('getPayment')->willReturn($payment);

        $subject = $this->createSubject($merchantEmail, $request);
        (new ReflectionProperty(Subject::class, '_order'))->setValue($subject, $order);

        $this->assertVerification($accepted, $subject, '_verifyOrder');
    }

    /**
     * @param array<string, mixed> $request
     */
    #[DataProvider('provideVerifyRecurringProfileData')]
    public function testVerifyRecurringProfile(string $merchantEmail, array $request, string $referenceId, bool $accepted): void
    {
        $profile = new Mage_Sales_Model_Recurring_Profile();
        $profile->setReferenceId($referenceId);

        $subject = $this->createSubject($merchantEmail, $request);
        (new ReflectionProperty(Subject::class, '_recurringProfile'))->setValue($subject, $profile);

        $this->assertVerification($accepted, $subject, '_verifyRecurringProfile');
    }

    /**
     * The recurring payment is registered only after the notification was matched to the profile
     */
    #[DataProvider('provideProcessRecurringProfileData')]
    public function testProcessRecurringProfileVerifiesFirst(string $notifiedProfileId, bool $accepted): void
    {
        $profile = new Mage_Sales_Model_Recurring_Profile();
        $profile->setReferenceId('I-STORED');

        $subject = $this->createPartialMock(Subject::class, ['_getRecurringProfile', '_registerRecurringProfilePaymentCapture']);
        $subject->method('_getRecurringProfile')->willReturnCallback(static function () use ($subject, $profile): Mage_Sales_Model_Recurring_Profile {
            (new ReflectionProperty(Subject::class, '_recurringProfile'))->setValue($subject, $profile);
            return $profile;
        });
        $subject->expects($accepted ? self::once() : self::never())->method('_registerRecurringProfilePaymentCapture');

        $config = new Mage_Paypal_Model_Config();
        (new ReflectionProperty(Mage_Paypal_Model_Config::class, '_config'))->setValue($config, ['businessAccount' => '']);
        (new ReflectionProperty(Subject::class, '_config'))->setValue($subject, $config);
        (new ReflectionProperty(Subject::class, '_request'))->setValue($subject, [
            'txn_type' => 'recurring_payment',
            'payment_status' => 'Completed',
            'recurring_payment_id' => $notifiedProfileId,
        ]);

        $this->assertVerification($accepted, $subject, '_processRecurringProfile');
    }

    /**
     * A "Pending" refund, such as one funded by eCheck, is only noted: the payment is not put under review
     */
    public function testPendingRefundOnlyAddsComment(): void
    {
        $history = $this->createPartialMock(Mage_Sales_Model_Order_Status_History::class, ['save']);
        $history->expects(self::once())->method('save');

        $order = $this->createPartialMock(Mage_Sales_Model_Order::class, ['addStatusHistoryComment', 'getPayment', 'save']);
        $order->expects(self::once())->method('addStatusHistoryComment')
            ->with(self::stringContains('pending at PayPal (reason: echeck). Transaction ID: "REFUND-1".'))
            ->willReturn($history);
        $order->expects(self::never())->method('getPayment');
        $order->expects(self::never())->method('save');

        $subject = $this->createSubject('', [
            'payment_status' => 'Pending',
            'pending_reason' => 'echeck',
            'reason_code' => 'refund',
            'mc_gross' => '-11.35',
            'txn_id' => 'REFUND-1',
            'parent_txn_id' => 'CAPTURE-1',
        ]);
        (new ReflectionProperty(Subject::class, '_order'))->setValue($subject, $order);

        $subject->_registerPaymentPending();
    }

    /**
     * @param array<string, mixed> $request
     */
    private function createSubject(string $merchantEmail, array $request): Subject
    {
        $config = new Mage_Paypal_Model_Config();
        (new ReflectionProperty(Mage_Paypal_Model_Config::class, '_config'))
            ->setValue($config, ['businessAccount' => $merchantEmail]);

        $subject = new Subject();
        (new ReflectionProperty(Subject::class, '_config'))->setValue($subject, $config);
        (new ReflectionProperty(Subject::class, '_request'))->setValue($subject, $request);

        return $subject;
    }

    private function assertVerification(bool $accepted, Subject $subject, string $method): void
    {
        $verify = new ReflectionMethod(Subject::class, $method);
        if (!$accepted) {
            $this->expectException(Exception::class);
            $this->expectExceptionMessageMatches('/merchant/');
        }

        $verify->invoke($subject);
        self::assertTrue($accepted);
    }
}
