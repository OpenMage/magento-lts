<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Sales\Order\Shipment\Tracking;

use Generator;
use Mage_Adminhtml_Block_Sales_Order_Shipment_Tracking_Info as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Sales\Order\Shipment\Tracking\InfoTrait;
use Varien_Object;

/**
 * Tracking details come from the carrier's response and from carrier configuration: the admin tracking popup
 * prints every field escaped
 */
final class InfoTest extends OpenMageTest
{
    use InfoTrait;

    private const PAYLOAD = '<img src=x onerror=alert(1)>';

    /**
     * @dataProvider provideField
     * @group Block
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testTemplateEscapesTrackingFields(string $field): void
    {
        $html = $this->render(new Varien_Object([$field => self::PAYLOAD]));

        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
    }

    public static function provideField(): Generator
    {
        yield 'error message' => ['error_message'];
        yield 'status' => ['status'];
        yield 'delivery date' => ['deliverydate'];
        yield 'delivery time' => ['deliverytime'];
        yield 'delivery location' => ['deliverylocation'];
        yield 'signed by' => ['signedby'];
        yield 'tracking summary' => ['track_summary'];
    }

    /**
     * @group Block
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testTemplateEscapesTrackingUrl(): void
    {
        $html = $this->render(new Varien_Object([
            'url' => 'https://example.com/track?a=1&b="><script>alert(1)</script>',
            'carrier_title' => 'Carrier',
        ]));

        self::assertStringNotContainsString('<script', $html);
        self::assertStringContainsString('href="https://example.com/track?a=1&amp;b=&quot;&gt;&lt;script&gt;', $html);
        self::assertStringContainsString('>Carrier</a>', $html);
    }

    private function render(Varien_Object $trackingInfo): string
    {
        $subject = new Subject();
        $subject->setArea('adminhtml')->setTrackingInfo($trackingInfo);

        return $subject->toHtml();
    }
}
