<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Email;

use Mage;
use Mage_Core_Model_Email_Template as Subject;
use Mage_Core_Model_Email_Transport;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\Email\TransportTrait;
use Zend_Mail;
use Zend_Mail_Transport_Abstract;

/**
 * The Return-Path reaches the sendmail command line as -f, so only a strictly valid address may be passed,
 * and only to the message it belongs to.
 */
final class TemplateEnvelopeSenderTest extends OpenMageTest
{
    use TransportTrait;

    /** @var array<string, mixed> */
    private array $originalConfig = [];

    private ?Zend_Mail_Transport_Abstract $sentWith = null;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([Subject::XML_PATH_SENDING_SET_RETURN_PATH, Subject::XML_PATH_SENDING_RETURN_PATH_EMAIL, 'system/smtp/disable'] as $path) {
            $this->originalConfig[$path] = Mage::getStoreConfig($path);
        }

        Mage::app()->getStore()->setConfig('system/smtp/disable', '0');
        Zend_Mail::clearDefaultTransport();
    }

    protected function tearDown(): void
    {
        foreach ($this->originalConfig as $path => $value) {
            Mage::app()->getStore()->setConfig($path, $value);
        }

        Zend_Mail::clearDefaultTransport();
        parent::tearDown();
    }

    /**
     * @group Model
     * @dataProvider provideValidReturnPath
     */
    public function testSenderEmailIsPassedToThisMessageOnly(string $email): void
    {
        $this->send(1, $email, null);

        self::assertInstanceOf(Mage_Core_Model_Email_Transport::class, $this->sentWith);
        self::assertSame('-f' . $email, $this->sentWith->parameters);
        self::assertNull(Zend_Mail::getDefaultTransport(), 'The envelope sender must not become the default transport of later emails');
    }

    /**
     * @group Model
     * @dataProvider provideValidReturnPath
     */
    public function testSpecifiedReturnPathEmailIsPassedToThisMessageOnly(string $email): void
    {
        $this->send(2, 'sales@example.com', $email);

        self::assertInstanceOf(Mage_Core_Model_Email_Transport::class, $this->sentWith);
        self::assertSame('-f' . $email, $this->sentWith->parameters);
        self::assertNull(Zend_Mail::getDefaultTransport());
    }

    /**
     * @group Model
     * @dataProvider provideInvalidReturnPathString
     */
    public function testUnsafeSenderEmailIsNotPassedToSendmail(string $email): void
    {
        if ($email === '') {
            self::markTestSkipped('An email without a sender email is not sent at all');
        }

        $this->send(1, $email, null);

        self::assertNull($this->sentWith);
        self::assertNull(Zend_Mail::getDefaultTransport());
    }

    /**
     * @group Model
     * @dataProvider provideInvalidReturnPathString
     */
    public function testUnsafeSpecifiedReturnPathEmailIsNotPassedToSendmail(string $email): void
    {
        $this->send(2, 'sales@example.com', $email);

        self::assertNull($this->sentWith);
        self::assertNull(Zend_Mail::getDefaultTransport());
    }

    private function send(int $setReturnPath, string $senderEmail, ?string $returnPathEmail): void
    {
        $store = Mage::app()->getStore();
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        // 20.18 compares Set Return-Path with integer match arms. setConfig() updates the store's config cache only
        // once the path has been read, so read it in between to make the cache hold the integer.
        $store->setConfig(Subject::XML_PATH_SENDING_SET_RETURN_PATH, $setReturnPath);
        $store->getConfig(Subject::XML_PATH_SENDING_SET_RETURN_PATH);
        $store->setConfig(Subject::XML_PATH_SENDING_SET_RETURN_PATH, $setReturnPath);
        $store->setConfig(Subject::XML_PATH_SENDING_RETURN_PATH_EMAIL, $returnPathEmail);

        $mail = $this->getMockBuilder(Zend_Mail::class)
            ->setConstructorArgs(['utf-8'])
            ->onlyMethods(['send'])
            ->getMock();
        $mail->expects(self::once())
            ->method('send')
            ->willReturnCallback(function (?Zend_Mail_Transport_Abstract $transport = null) use ($mail): Zend_Mail {
                $this->sentWith = $transport;
                return $mail;
            });

        $subject = $this->getMockWithCalledMethods(Subject::class, [
            'getMail'                     => $mail,
            'getProcessedTemplate'        => 'body',
            'getProcessedTemplateSubject' => 'subject',
        ]);
        $subject->setSenderName('Sales');
        $subject->setSenderEmail($senderEmail);
        $subject->setTemplateSubject('subject');

        self::assertTrue($subject->send('customer@example.com', 'Customer'));
    }
}
