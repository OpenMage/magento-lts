<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Email;

use PHPUnit\Framework\Attributes\Group;
use Closure;
use Mage;
use Mage_Core_Model_Email_Queue as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\Email\QueueTrait;
use Zend_Mail;
use Zend_Mail_Transport_Abstract;

final class QueueTest extends OpenMageTest
{
    use QueueTrait;

    /** @var list<Subject> */
    private array $messages = [];

    /** @var list<array<mixed>> recipients of each message sent through the default transport */
    private array $sentTo = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Records the messages sent without a transport of their own, so that nothing reaches sendmail
        Zend_Mail::setDefaultTransport(new class (function (array $recipients): void {
            $this->sentTo[] = $recipients;
        }) extends Zend_Mail_Transport_Abstract {
            public function __construct(private readonly Closure $onSend) {}

            protected function _sendMail(): void
            {
                if ($this->_mail instanceof Zend_Mail) {
                    ($this->onSend)($this->_mail->getRecipients());
                }
            }
        });
    }

    protected function tearDown(): void
    {
        foreach ($this->messages as $message) {
            if ($message->getId() !== null) {
                $message->delete();
            }
        }

        Zend_Mail::clearDefaultTransport();
        parent::tearDown();
    }

    /**
     * A message that cannot be built, here because it has no subject, used to throw a TypeError
     * outside the try block, which stopped the cron run and left every later message unsent.
     */
    #[Group('Model')]
    public function testSendContinuesAfterMessageThatCannotBeBuilt(): void
    {
        $broken = $this->queueMessage(['from_email' => 'sales@example.com', 'is_plain' => true]);
        $valid = $this->queueMessage([
            'subject'    => 'subject',
            'is_plain'   => true,
            'from_email' => 'sales@example.com',
            'from_name'  => 'Sales',
        ]);

        Mage::getModel('core/email_queue')->send();

        self::assertContains([$valid->getDataByKey('test_recipient')], $this->sentTo, 'The later message must be sent');
        self::assertIsString(
            Mage::getModel('core/email_queue')->load($valid->getId())->getProcessedAt(),
            'The later message must be marked as sent',
        );

        self::assertNotContains([$broken->getDataByKey('test_recipient')], $this->sentTo);
        self::assertNull(
            Mage::getModel('core/email_queue')->load($broken->getId())->getProcessedAt(),
            'The message that cannot be built stays in the queue',
        );
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function queueMessage(array $parameters): Subject
    {
        $recipient = 'queue-' . bin2hex(random_bytes(6)) . '@example.com';

        $message = Mage::getModel('core/email_queue');
        self::assertInstanceOf(Subject::class, $message);
        $this->messages[] = $message;
        $message->setMessageBody('body');
        $message->setMessageParameters($parameters);
        $message->addRecipients($recipient, 'Customer');
        $message->save();
        $message->setData('test_recipient', $recipient);

        return $message;
    }
}
