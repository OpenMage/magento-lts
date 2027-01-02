<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Newsletter\Model;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Exception;
use Mage_Newsletter_Model_Queue as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\Email\TransportTrait;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Newsletter\Model\QueueTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 * The queue sender email becomes the sendmail envelope sender (-f) when Set Return-Path is enabled
 */
final class QueueTest extends OpenMageTest
{
    use QueueTrait;
    use TransportTrait;

    #[DataProvider('provideValidReturnPath')]
    #[Group('Model')]
    public function testValidSenderIsSaved(string $email): void
    {
        $subject = $this->createSubject('Newsletter', $email);
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
        self::assertSame($email, $subject->getNewsletterSenderEmail());
    }

    #[DataProvider('provideInvalidReturnPathString')]
    #[Group('Model')]
    public function testUnsafeSenderEmailIsRefused(string $email): void
    {
        $subject = $this->createSubject('Newsletter', $email);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Please enter a valid sender email address.');
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
    }

    #[Group('Model')]
    public function testSenderNameWithDirectionControlIsRefused(): void
    {
        $subject = $this->createSubject("Shop\u{202E}", 'news@example.com');
        $this->expectException(Mage_Core_Exception::class);
        $subject->validate();
    }

    #[Group('Model')]
    public function testBlankSenderNameIsRefused(): void
    {
        $subject = $this->createSubject(' ', 'news@example.com');

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Please enter a sender name.');
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
    }

    /**
     * The sending cron saves queues it loaded, so a sender saved before the check must not stop it.
     * A changed sender is checked.
     */
    #[Group('Model')]
    public function testOnlyChangedSenderIsValidated(): void
    {
        $subject = $this->createSubject('Newsletter', "news@example.com\t-v");
        $subject->setOrigData();
        $subject->setQueueStatus(Subject::STATUS_SENT);
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);

        $subject->setNewsletterSenderEmail("news@example.com\t-X/tmp/x");
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Please enter a valid sender email address.');
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
    }

    private function createSubject(string $name, string $email): Subject
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('newsletter/queue');
        $subject->setNewsletterSenderName($name);
        $subject->setNewsletterSenderEmail($email);
        return $subject;
    }
}
