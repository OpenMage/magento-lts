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
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\Email\TransportTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Zend_Mail;
use Zend_Mail_Transport_Abstract;

/**
 * Queued emails (new order emails, and sales documents when queue usage is on) carry the Return-Path
 * captured when they were queued. The cron job sends them through Mage_Core_Model_Email_Queue::send(),
 * which must apply the same Return-Path check as Mage_Core_Model_Email_Template::send().
 */
final class QueueReturnPathTest extends OpenMageTest
{
    use TransportTrait;

    private ?Subject $message = null;

    private Zend_Mail_Transport_Abstract $defaultTransport;

    /** @var list<array<mixed>> recipients of each message sent through the default transport */
    private array $sentTo = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Records the messages sent without a transport of their own, so that nothing reaches sendmail
        $this->defaultTransport = new class (function (array $recipients): void {
            $this->sentTo[] = $recipients;
        }) extends Zend_Mail_Transport_Abstract {
            public function __construct(private readonly Closure $onSend) {}

            protected function _sendMail(): void
            {
                if ($this->_mail instanceof Zend_Mail) {
                    ($this->onSend)($this->_mail->getRecipients());
                }
            }
        };
        Zend_Mail::setDefaultTransport($this->defaultTransport);
    }

    protected function tearDown(): void
    {
        if ($this->message?->getId() !== null) {
            $this->message->delete();
        }

        Zend_Mail::clearDefaultTransport();
        parent::tearDown();
    }

    #[DataProvider('provideInvalidReturnPathString')]
    #[Group('Model')]
    public function testUnsafeQueuedReturnPathIsNotPassedToSendmail(string $email): void
    {
        if (str_contains($email, "\0")) {
            // The serialized parameters do not come back from the text column intact, so the message
            // has no parameters at all. TransportTest covers this value at the Return-Path check.
            self::markTestSkipped('A NUL byte does not survive the queue table');
        }

        $recipient = 'queue-return-path-' . bin2hex(random_bytes(6)) . '@example.com';

        $message = Mage::getModel('core/email_queue');
        self::assertInstanceOf(Subject::class, $message);
        $this->message = $message;
        $this->message->setMessageBody('body');
        $this->message->setMessageParameters([
            'subject'           => 'subject',
            'return_path_email' => $email,
            'is_plain'          => true,
            'from_email'        => 'sales@example.com',
            'from_name'         => 'Sales',
        ]);
        $this->message->addRecipients($recipient, 'Customer');
        $this->message->save();

        Mage::getModel('core/email_queue')->send();

        self::assertContains(
            [$recipient],
            $this->sentTo,
            'The message must be sent without the -f transport',
        );
        self::assertSame($this->defaultTransport, Zend_Mail::getDefaultTransport());

        $sent = Mage::getModel('core/email_queue')->load($this->message->getId());
        self::assertIsString($sent->getProcessedAt(), 'The message must be marked as sent');
    }
}
