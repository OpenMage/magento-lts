<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Newsletter\Model;

use Mage;
use Mage_Core_Model_Store;
use Mage_Newsletter_Model_Queue as Subject;
use Mage_Newsletter_Model_Resource_Subscriber_Collection;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Newsletter\Model\QueueTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class QueueTest extends OpenMageTest
{
    use QueueTrait;

    /**
     * @param null|list<int> $excludedStores
     * @param list<int>      $stores
     * @param list<null|int> $mailDisabledIn
     * @group Model
     */
    #[DataProvider('provideSendPerSubscriberData')]
    public function testSendPerSubscriber(bool $expectProcessing, ?array $excludedStores, array $stores, array $mailDisabledIn, ?bool $unsentLeft = null): void
    {
        $subscribers = $this->createMock(Mage_Newsletter_Model_Resource_Subscriber_Collection::class);
        $subscribers->method('getSize')->willReturn(1);
        $subscribers->method('useOnlyUnsent')->willReturnSelf();
        $subscribers->method('showCustomerInfo')->willReturnSelf();
        $subscribers->method('setPageSize')->willReturnSelf();
        $subscribers->method('setCurPage')->willReturnSelf();
        $subscribers->method('load')->willReturnSelf();
        $subscribers->method('getItems')->willReturn([]);
        $subscribers->expects($excludedStores === null ? self::never() : self::once())
            ->method('addFieldToFilter')
            ->with('main_table.store_id', ['nin' => $excludedStores])
            ->willReturnSelf();

        $subject = $this->createPartialMock(Subject::class, ['getStores', 'getSubscribersCollection', '_finishQueue', 'hasUnsentSubscribers']);
        $subject->expects($unsentLeft === null ? self::never() : self::once())
            ->method('hasUnsentSubscribers')
            ->willReturn((bool) $unsentLeft);
        $subject->method('getStores')->willReturn($stores);
        $subject->method('getSubscribersCollection')->willReturn($subscribers);
        $subject->setData('queue_status', Subject::STATUS_NEVER);
        $subject->expects($expectProcessing ? self::once() : self::never())
            ->method('_finishQueue');

        $previous = [];
        foreach ($mailDisabledIn as $storeId) {
            $store = Mage::app()->getStore($storeId);
            self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
            $previous[] = [$store, $store->getConfig('system/smtp/disable')];
            $store->setConfig('system/smtp/disable', '1');
        }

        try {
            self::assertSame($subject, $subject->sendPerSubscriber());
        } finally {
            foreach ($previous as [$store, $value]) {
                $store->setConfig('system/smtp/disable', $value);
            }
        }
    }
}
