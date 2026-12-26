<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Payment\Block;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Payment_Block_Form_Banktransfer;
use Mage_Payment_Block_Form_Cashondelivery;
use Mage_Payment_Block_Info_Banktransfer;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Object;

/**
 * Bank Transfer and Cash On Delivery instructions are plain text from the payment configuration, copied into each
 * order: the admin and storefront templates print them escaped, keeping line breaks
 */
final class InstructionsTemplateTest extends OpenMageTest
{
    /**
     * @param class-string<Mage_Payment_Block_Form_Banktransfer|Mage_Payment_Block_Form_Cashondelivery|Mage_Payment_Block_Info_Banktransfer> $blockClass
     */
    #[Group('Block')]
    #[DataProvider('provideTemplate')]
    public function testInstructionsAreEscaped(string $blockClass, string $area, string $template): void
    {
        $block = $this->createPartialMock($blockClass, ['getInstructions', 'getMethod']);
        $block->method('getInstructions')->willReturn("Pay to <img src=x onerror=alert(1)>\nIBAN \"DE00\" & Co");
        $block->method('getMethod')->willReturn(new Varien_Object(['code' => 'banktransfer', 'title' => 'Bank Transfer']));
        $block->setArea($area)->setTemplate($template);

        $html = $block->toHtml();

        self::assertStringNotContainsString('<img', (string) $html);
        self::assertStringContainsString('Pay to &lt;img src=x onerror=alert(1)&gt;<br />' . "\n" . 'IBAN &quot;DE00&quot; &amp; Co', (string) $html);
    }

    public static function provideTemplate(): Generator
    {
        foreach (['adminhtml', 'frontend'] as $area) {
            yield "$area bank transfer info" => [Mage_Payment_Block_Info_Banktransfer::class, $area, 'payment/info/banktransfer.phtml'];
            yield "$area bank transfer form" => [Mage_Payment_Block_Form_Banktransfer::class, $area, 'payment/form/banktransfer.phtml'];
            yield "$area cash on delivery form" => [Mage_Payment_Block_Form_Cashondelivery::class, $area, 'payment/form/cashondelivery.phtml'];
        }
    }
}
