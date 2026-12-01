<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Newsletter\Model\Resource\Queue;

use Mage;
use Mage_Core_Model_Store;
use Mage_Newsletter_Model_Queue;
use Mage_Newsletter_Model_Resource_Queue_Collection as Subject;
use Mage_Newsletter_Model_Subscriber;
use Mage_Newsletter_Model_Template;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Newsletter\Model\Resource\Queue\CollectionTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;

final class CollectionTest extends OpenMageTest
{
    use CollectionTrait;

    private ?Mage_Newsletter_Model_Queue $queue = null;

    private ?Mage_Newsletter_Model_Subscriber $subscriber = null;

    private ?Mage_Newsletter_Model_Template $template = null;

    private mixed $previousDisable = null;

    #[Override]
    protected function tearDown(): void
    {
        $this->queue?->delete();
        $this->subscriber?->delete();
        $this->template?->delete();
        Mage::app()->getStore(1)->setConfig('system/smtp/disable', $this->previousDisable);
    }

    /**
     * @group Resource
     */
    #[DataProvider('provideAddOnlyForSendingFilterData')]
    public function testAddOnlyForSendingFilterSkipsQueuesWaitingOnlyForDisabledStores(bool $expectListed, bool $mailDisabled, bool $alreadySent): void
    {
        $store = Mage::app()->getStore(1);
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $this->previousDisable = $store->getConfig('system/smtp/disable');

        $subscriber = Mage::getModel('newsletter/subscriber');
        self::assertInstanceOf(Mage_Newsletter_Model_Subscriber::class, $subscriber);
        $subscriber->setStoreId(1)
            ->setSubscriberEmail('queue-filter-' . uniqid() . '@example.com')
            ->setSubscriberStatus(Mage_Newsletter_Model_Subscriber::STATUS_SUBSCRIBED)
            ->save();
        $this->subscriber = $subscriber;

        $template = Mage::getModel('newsletter/template');
        self::assertInstanceOf(Mage_Newsletter_Model_Template::class, $template);
        $template->setTemplateCode('queue-filter-' . uniqid())
            ->setTemplateSubject('Queue filter test')
            ->setTemplateText('Queue filter test')
            ->setTemplateSenderName('Store')
            ->setTemplateSenderEmail('store@example.com')
            ->setTemplateType(Mage_Newsletter_Model_Template::TYPE_HTML)
            ->save();
        $this->template = $template;

        $queue = Mage::getModel('newsletter/queue');
        self::assertInstanceOf(Mage_Newsletter_Model_Queue::class, $queue);
        $queue->setTemplateId($template->getId())
            ->setNewsletterSubject('Queue filter test')
            ->setNewsletterText('Queue filter test')
            ->setQueueStatus(Mage_Newsletter_Model_Queue::STATUS_NEVER)
            ->setQueueStartAt('2000-01-01 00:00:00')
            ->save();
        $this->queue = $queue;
        $queue->getResource()->addSubscribersToQueue($queue, [(int) $subscriber->getId()]);
        if ($alreadySent) {
            $subscriber->received($queue);
        }

        $store->setConfig('system/smtp/disable', $mailDisabled ? '1' : '0');

        $collection = Mage::getResourceModel('newsletter/queue_collection');
        self::assertInstanceOf(Subject::class, $collection);
        $collection->addFieldToFilter('main_table.queue_id', $queue->getId())->addOnlyForSendingFilter();

        self::assertSame($expectListed ? [(int) $queue->getId()] : [], array_map(intval(...), $collection->getAllIds()));
    }
}
