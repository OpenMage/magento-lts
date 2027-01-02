<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\System\Config\Backend\Email;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Adminhtml_Model_System_Config_Backend_Email_Address as Subject;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\System\Config\Backend\Email\AddressTrait;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\Email\TransportTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 * Store email addresses and the Return-Path email can become the sendmail envelope sender (-f)
 */
final class AddressTest extends OpenMageTest
{
    use AddressTrait;
    use TransportTrait;

    #[DataProvider('provideValidReturnPath')]
    #[Group('Model')]
    public function testValidAddressIsSaved(string $email): void
    {
        $subject = $this->createSubject($email);
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
        self::assertSame($email, $subject->getValue());
    }

    #[DataProvider('provideInvalidReturnPathString')]
    #[Group('Model')]
    public function testUnsafeAddressIsRefused(string $email): void
    {
        $subject = $this->createSubject($email);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Invalid email address');
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
    }

    private function createSubject(string $email): Subject
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('adminhtml/system_config_backend_email_address');
        $subject->setPath('trans_email/ident_custom2/email');
        $subject->setValue($email);
        return $subject;
    }
}
