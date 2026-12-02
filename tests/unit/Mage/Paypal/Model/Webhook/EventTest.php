<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model\Webhook;

use Carbon\Carbon;
use Mage;
use Mage_Paypal_Model_Webhook_Event as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;

final class EventTest extends OpenMageTest
{
    /**
     * @group Model
     */
    public function testNewEventIsStampedInUtc(): void
    {
        /** @var Subject $event */
        $event = Mage::getModel('paypal/webhook_event');

        (new ReflectionMethod($event, '_beforeSave'))->invoke($event);

        $createdAt = Carbon::parse((string) $event->getData('created_at'), 'UTC');
        self::assertLessThanOrEqual(5, abs($createdAt->getTimestamp() - Carbon::now('UTC')->getTimestamp()));
    }

    /**
     * @group Model
     */
    public function testSavedEventKeepsItsCreatedAt(): void
    {
        /** @var Subject $event */
        $event = Mage::getModel('paypal/webhook_event');
        $event->setId(7)->setData('created_at', '2026-01-02 03:04:05');

        (new ReflectionMethod($event, '_beforeSave'))->invoke($event);

        self::assertSame('2026-01-02 03:04:05', $event->getData('created_at'));
    }

    /**
     * @group Model
     */
    public function testAConcurrentCopyOfASavedEventIsReportedAsDuplicate(): void
    {
        $payload = ['id' => 'WH-RACE-' . bin2hex(random_bytes(6)), 'event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => ['id' => 'CAP-1']];

        /** @var Subject $first */
        $first = Mage::getModel('paypal/webhook_event');
        /** @var Subject $second */
        $second = Mage::getModel('paypal/webhook_event');

        try {
            self::assertTrue($first->populateFromPayload($payload, [])->saveUnlessDuplicate());
            self::assertFalse($second->populateFromPayload($payload, [])->saveUnlessDuplicate());
        } finally {
            $first->delete();
        }
    }

    /**
     * @group Model
     */
    public function testRedactsTheSignatureAndCertificateHeaders(): void
    {
        /** @var Subject $event */
        $event = Mage::getModel('paypal/webhook_event');

        self::assertSame([
            'PAYPAL-TRANSMISSION-SIG' => '[redacted]',
            'PAYPAL-CERT-URL' => '[redacted]',
            'PAYPAL-TRANSMISSION-ID' => 'transmission-id',
        ], $event->redactPayload([
            'PAYPAL-TRANSMISSION-SIG' => 'signature',
            'PAYPAL-CERT-URL' => 'https://api-m.paypal.com/v1/notifications/certs/CERT-1',
            'PAYPAL-TRANSMISSION-ID' => 'transmission-id',
        ]));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideReprocessableStatuses(): array
    {
        return [
            'failed'    => [Subject::STATUS_FAILED, true],
            'deferred'  => [Subject::STATUS_DEFERRED, true],
            'processed' => [Subject::STATUS_PROCESSED, false],
            'ignored'   => [Subject::STATUS_IGNORED, false],
            'verified'  => [Subject::STATUS_VERIFIED, false],
            'duplicate' => [Subject::STATUS_DUPLICATE, false],
        ];
    }

    /**
     * @dataProvider provideReprocessableStatuses
     * @group Model
     */
    public function testOnlyFailedOrDeferredEventsCanBeReprocessed(string $status, bool $expected): void
    {
        /** @var Subject $event */
        $event = Mage::getModel('paypal/webhook_event');
        $event->setData('status', $status);

        self::assertSame($expected, $event->isReprocessable());
    }
}
