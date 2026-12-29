<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\System\Config\Backend\Email;

use Mage;
use Mage_Adminhtml_Model_System_Config_Backend_Email_Sender as Subject;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\System\Config\Backend\Email\SenderTrait;
use ReflectionMethod;

final class SenderTest extends OpenMageTest
{
    use SenderTrait;

    public function testRejectsDirectionControlsButAllowsArabicLetters(): void
    {
        /** @var Subject $sender */
        $sender = Mage::getModel('adminhtml/system_config_backend_email_sender');
        $beforeSave = new ReflectionMethod($sender, '_beforeSave');
        $sender->setValue('متجر المثال');
        self::assertSame($sender, $beforeSave->invoke($sender));

        $sender->setValue("Example\u{200F}");
        $this->expectException(Mage_Core_Exception::class);
        $beforeSave->invoke($sender);
    }
}
