<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Customer\Edit\Tab;

use Mage;
use Mage_Adminhtml_Block_Customer_Edit_Tab_Addresses as Subject;
use Mage_Core_Exception;
use Mage_Customer_Helper_Address;
use Mage_Customer_Model_Customer;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Data_Form;
use Varien_Object;

final class AddressesTest extends OpenMageTest
{
    /**
     * @group Block
     * @throws Mage_Core_Exception
     */
    public function testInitForm(): void
    {
        $methods = [
            'getRegistryCurrentCustomer' => new Mage_Customer_Model_Customer(),
            'isReadonly' => true,
        ];
        $mock = $this->getMockWithCalledMethods(Subject::class, $methods);

        self::assertInstanceOf(Subject::class, $mock);
        self::assertInstanceOf(Subject::class, $mock->initForm());
    }

    /**
     * The address JavaScript template is configuration: the template puts it into the script as a JSON string
     *
     * @group Block
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testTemplateEncodesJsTemplate(): void
    {
        $helper = $this->createPartialMock(Mage_Customer_Helper_Address::class, ['getFormat']);
        $helper->method('getFormat')->willReturnCallback(
            static fn(string $code): string => $code === 'js_template' ? "#{city}'+(alert(1))+'</script><br/>" : '',
        );
        Mage::unregister('_helper/customer/address');
        Mage::register('_helper/customer/address', $helper);

        try {
            $subject = $this->createPartialMock(Subject::class, [
                'getForm', 'getAddNewButtonHtml', 'getCancelButtonHtml', 'getDefaultCountriesJson', 'getRegionsUrl',
                'isReadonly', '_prepareForm',
            ]);
            $subject->method('getForm')->willReturn(new Varien_Data_Form());
            $subject->method('getDefaultCountriesJson')->willReturn('{}');
            $subject->method('isReadonly')->willReturn(false);
            $subject->method('_prepareForm')->willReturnSelf();
            $subject->assign('customer', new Varien_Object());
            $subject->assign('addressCollection', []);
            $subject->setArea('adminhtml')->setTemplate('customer/tab/addresses.phtml');

            $html = $subject->toHtml();
        } finally {
            Mage::unregister('_helper/customer/address');
        }

        self::assertStringContainsString(
            'this.itemContentTemplate = new Template("#{city}\'+(alert(1))+\'<\\/script><br\\/>");',
            (string) $html,
        );
    }
}
