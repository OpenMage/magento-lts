<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model\Webhook\Event;

use Mage;
use Mage_Paypal_Model_Webhook_Event;
use Mage_Paypal_Model_Webhook_Event_Resolver as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\Webhook\Event\ResolverTrait;
use ReflectionMethod;

final class ResolverTest extends OpenMageTest
{
    use ResolverTrait;

    /**
     * @dataProvider provideCandidateIdsData
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $eventData
     * @param string[]             $expectedResult
     */
    public function testExtractCandidateIdsReturnsUniqueWebhookAndResourceIds(
        array $payload,
        array $eventData,
        array $expectedResult
    ): void {
        $event = new Mage_Paypal_Model_Webhook_Event();
        $event->setData($eventData);

        $subject = new Subject();

        self::assertSame($expectedResult, $subject->extractCandidateIds($payload, $event));
    }

    /**
     * @dataProvider provideIncrementIdsData
     * @param array<string, mixed> $payload
     * @param string[]             $expectedResult
     */
    public function testExtractIncrementIdsReturnsInvoiceReferenceAndCustomIds(
        array $payload,
        array $expectedResult
    ): void {
        $subject = new Subject();

        self::assertSame($expectedResult, $subject->extractIncrementIds($payload));
    }

    /**
     * A buyer can store any paypal_order_id on an order paid another way; an event must not act on it.
     *
     * @group Model
     */
    public function testOrderPaidAnotherWayIsNotResolved(): void
    {
        $subject = new Subject();
        $buildResult = new ReflectionMethod($subject, 'buildResult');
        $order = Mage::getModel('sales/order')->setId(5)->setIncrementId('100000005');

        $offline = $buildResult->invoke($subject, $order, Mage::getModel('sales/order_payment')->setMethod('checkmo'), true);
        $paypal = $buildResult->invoke($subject, $order, Mage::getModel('sales/order_payment')->setMethod('paypal'), true);

        self::assertFalse($offline->getData('is_authoritative'));
        self::assertNull($offline->getData('order'));
        self::assertTrue($paypal->getData('is_authoritative'));
        self::assertSame($order, $paypal->getData('order'));
    }

    /**
     * invoice_id and custom_id are chosen by whoever created the PayPal order, so they only label the event.
     *
     * @group Model
     */
    public function testIncrementIdAloneDoesNotSelectTheOrder(): void
    {
        $order = Mage::getModel('sales/order')->getCollection()->setPageSize(1)->getFirstItem();
        if ((int) $order->getId() === 0) {
            self::markTestSkipped('No order in this instance.');
        }

        $event = new Mage_Paypal_Model_Webhook_Event();
        $event->setData('payload_json', json_encode(['resource' => ['custom_id' => $order->getIncrementId()]]));

        $result = (new Subject())->resolve($event);

        self::assertFalse($result->getData('is_authoritative'));
        self::assertNull($result->getData('order'));
        self::assertSame((string) $order->getIncrementId(), $result->getData('increment_id'));
    }
}
