<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Sales\Order;

use DOMDocument;
use Generator;
use Mage;
use Mage_Adminhtml_Block_Sales_Order_View as Subject;
use Mage_Adminhtml_Block_Widget_Button;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Resource_Order;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;

/**
 * The Edit button of the admin order view names the order's non-editable product types in a confirm() call
 * inside its onclick attribute. The product type is stored order item data.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 * @group Mage_Adminhtml
 */
final class ViewEditButtonTest extends OpenMageTest
{
    private const PAYLOAD_ATTRIBUTE = 'x"><img src=x onerror=alert(1)>';

    private const PAYLOAD_ENTITY = 'x&#39;);alert(1);//';

    protected function tearDown(): void
    {
        Mage::unregister('sales_order');
        parent::tearDown();
    }

    public function testStoredTypeCodesAreShownAsInstalledTypeLabels(): void
    {
        $subject = $this->createSubject([]);

        self::assertSame(
            [
                Mage::helper('catalog')->__('Simple Product'),
                Mage::helper('sales')->__('Unknown product type'),
            ],
            $subject->getProductTypeLabels(['simple', self::PAYLOAD_ATTRIBUTE, self::PAYLOAD_ENTITY]),
        );
    }

    /**
     * The rendered button carries one onclick attribute whose decoded value is the expected script, and the
     * stored type code is not part of the page.
     *
     * @dataProvider provideStoredProductTypes
     */
    public function testEditButtonDoesNotPrintStoredProductType(string $storedType): void
    {
        $subject = $this->createSubject([$storedType => 1]);
        $html = $this->renderEditButton($subject);

        self::assertStringNotContainsString($storedType, $html);
        self::assertStringNotContainsString('<img', $html);

        $label = Mage::helper('sales')->__('Unknown product type');
        $message = Mage::helper('sales')->__(
            'This order contains (%s) items and therefore cannot be edited through the admin interface at this time, if you wish to continue editing the (%s) items will be removed, the order will be canceled and a new order will be placed.',
            $label,
            $label,
        );
        self::assertStringStartsWith(
            "if (!confirm('" . Mage::helper('core')->jsQuoteEscape($message) . "')) return false;deleteConfirm(",
            $this->getDecodedOnclick($html),
        );
    }

    public static function provideStoredProductTypes(): Generator
    {
        yield 'attribute breakout' => [self::PAYLOAD_ATTRIBUTE];
        yield 'character reference for a quote' => [self::PAYLOAD_ENTITY];
    }

    /**
     * The message is escaped for the string literal and then for the attribute, whatever text it holds
     *
     * @dataProvider provideStoredProductTypes
     */
    public function testEditButtonMessageReachesTheScriptAsText(string $typeLabel): void
    {
        $subject = $this->createSubject(['custom' => 1], [$typeLabel]);
        $html = $this->renderEditButton($subject);

        $message = Mage::helper('sales')->__(
            'This order contains (%s) items and therefore cannot be edited through the admin interface at this time, if you wish to continue editing the (%s) items will be removed, the order will be canceled and a new order will be placed.',
            $typeLabel,
            $typeLabel,
        );
        self::assertStringStartsWith(
            "if (!confirm('" . Mage::helper('core')->jsQuoteEscape($message) . "')) return false;deleteConfirm(",
            $this->getDecodedOnclick($html),
        );
    }

    /**
     * @param array<string, int> $nonEditableTypes product type => item count, as aggregateProductsByTypes() returns it
     * @param null|string[]      $typeLabels       labels to name the types with, instead of the installed types' labels
     */
    private function createSubject(array $nonEditableTypes, ?array $typeLabels = null): Subject
    {
        $resource = $this->createMock(Mage_Sales_Model_Resource_Order::class);
        $resource->method('aggregateProductsByTypes')->willReturn($nonEditableTypes);

        $order = $this->createMock(Mage_Sales_Model_Order::class);
        $order->method('getId')->willReturn(1);
        $order->method('canEdit')->willReturn(true);
        $order->method('getResource')->willReturn($resource);

        Mage::unregister('sales_order');
        Mage::register('sales_order', $order);

        return new class ($typeLabels) extends Subject {
            /**
             * @param null|string[] $typeLabels
             */
            public function __construct(private readonly ?array $typeLabels)
            {
                parent::__construct();
            }

            #[Override]
            public function getProductTypeLabels(array $typeIds): array
            {
                return $this->typeLabels ?? parent::getProductTypeLabels($typeIds);
            }

            #[Override]
            protected function _isAllowedAction($action)
            {
                return $action === 'edit';
            }
        };
    }

    private function renderEditButton(Subject $subject): string
    {
        $buttons = (fn(): array => $this->_buttons)->call($subject);
        $data = $buttons[0]['order_edit'] ?? null;
        self::assertIsArray($data);
        self::assertArrayHasKey('onclick', $data);

        /** @var Mage_Adminhtml_Block_Widget_Button $button */
        $button = Mage::app()->getLayout()->createBlock('adminhtml/widget_button');
        $button->setData($data);

        return $button->toHtml();
    }

    /**
     * Parse the HTML as a browser does and return the onclick attribute of its only button, with character
     * references decoded
     */
    private function getDecodedOnclick(string $html): string
    {
        $document = new DOMDocument();
        self::assertTrue($document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        ));

        $buttons = $document->getElementsByTagName('button');
        self::assertCount(1, $buttons);
        self::assertSame(0, $document->getElementsByTagName('img')->length);
        self::assertSame(0, $document->getElementsByTagName('script')->length);

        return (string) $buttons->item(0)?->getAttribute('onclick');
    }
}
