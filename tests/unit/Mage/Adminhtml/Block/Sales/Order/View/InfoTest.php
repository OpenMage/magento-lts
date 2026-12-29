<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Sales\Order\View;

use Mage;
use Mage_Adminhtml_Block_Sales_Order_View_Info as Subject;
use Mage_Customer_Model_Attribute;
use Mage_Eav_Model_Config;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Sales\Order\View\InfoTrait;
use Varien_Object;

final class InfoTest extends OpenMageTest
{
    use InfoTrait;

    private const EAV_CONFIG_SINGLETON = '_singleton/eav/config';

    /**
     * The eav/config singleton replaced by the test: null when untouched, false when none was registered.
     */
    private mixed $eavConfig = null;

    protected function tearDown(): void
    {
        if ($this->eavConfig !== null) {
            Mage::unregister(self::EAV_CONFIG_SINGLETON);
            if ($this->eavConfig !== false) {
                Mage::register(self::EAV_CONFIG_SINGLETON, $this->eavConfig);
            }
        }

        parent::tearDown();
    }

    /**
     * Once its store view is deleted, an order shows the store name it kept when it was placed.
     * That copy is printed as HTML and must be escaped like the live store names.
     *
     * @covers Mage_Adminhtml_Block_Sales_Order_View_Info::getOrderStoreName()
     * @group Block
     */
    public function testGetOrderStoreNameOfDeletedStoreIsEscaped(): void
    {
        $subject = new Subject();
        $subject->setOrder(new Varien_Object([
            'store_id' => null,
            'store_name' => "Main Website\nMain & Co\n<img src=x onerror=alert(1)>",
        ]));

        self::assertSame(
            "Main Website<br />\nMain &amp; Co<br />\n&lt;img src=x onerror=alert(1)&gt; [deleted]",
            $subject->getOrderStoreName(),
        );
    }

    /**
     * The order view prints the label and value of each extra customer attribute as HTML,
     * so both must come back escaped.
     *
     * @covers Mage_Adminhtml_Block_Sales_Order_View_Info::getCustomerAccountData()
     * @group Block
     */
    public function testGetCustomerAccountDataEscapesLabelAndValue(): void
    {
        $attribute = new Mage_Customer_Model_Attribute();
        $attribute->setData([
            'attribute_code' => 'account_note',
            'frontend_label' => 'Note <img src=x onerror=alert(1)> & "more"',
            'frontend_input' => 'text',
            'is_visible' => 1,
            'is_system' => 0,
            'is_user_defined' => 1,
            'sort_order' => 10,
        ]);
        $hidden = new Mage_Customer_Model_Attribute();
        $hidden->setData([
            'attribute_code' => 'hidden_note',
            'frontend_label' => 'Hidden',
            'frontend_input' => 'text',
            'is_visible' => 0,
        ]);

        $config = $this->createMock(Mage_Eav_Model_Config::class);
        $config->method('getEntityAttributeCodes')->willReturn(['account_note', 'hidden_note']);
        $config->expects(self::exactly(2))->method('getAttribute')->willReturnMap([
            ['customer', 'account_note', null, $attribute],
            ['customer', 'hidden_note', null, $hidden],
        ]);
        $this->replaceEavConfig($config);

        $subject = new Subject();
        $subject->setOrder(new Varien_Object([
            'customer_account_note' => '<b>VIP</b> & co',
            'customer_hidden_note' => 'secret',
        ]));

        self::assertSame(
            [
                200 => [
                    'label' => 'Note &lt;img src=x onerror=alert(1)&gt; &amp; &quot;more&quot;',
                    'value' => '&lt;b&gt;VIP&lt;/b&gt; &amp; co',
                ],
            ],
            $subject->getCustomerAccountData(),
        );
    }

    private function replaceEavConfig(Mage_Eav_Model_Config $config): void
    {
        $this->eavConfig = Mage::registry(self::EAV_CONFIG_SINGLETON) ?? false;
        Mage::unregister(self::EAV_CONFIG_SINGLETON);
        Mage::register(self::EAV_CONFIG_SINGLETON, $config);
    }
}
