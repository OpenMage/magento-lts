<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Layout;

use Generator;
use Mage;
use Mage_Adminhtml_Block_Template;
use Mage_Adminhtml_Block_Widget_Button;
use Mage_Core_Block_Text;
use Mage_Core_Model_Layout;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * Mage_Core_Model_Layout does not create admin blocks in a layout for another area
 */
final class AdminBlockTest extends OpenMageTest
{
    /**
     * @param class-string|false $expected
     * @dataProvider provideCreateBlock
     * @group Model
     */
    public function testCreateBlock(false|string $expected, ?string $area, string $type): void
    {
        /** @var Mage_Core_Model_Layout $layout */
        $layout = Mage::getModel('core/layout');
        if ($area !== null) {
            $layout->setArea($area);
        }

        $block = $layout->createBlock($type);
        if ($expected === false) {
            self::assertFalse($block);
        } else {
            self::assertInstanceOf($expected, $block);
        }
    }

    public static function provideCreateBlock(): Generator
    {
        foreach (['frontend', 'install'] as $area) {
            yield "$area: admin block by alias" => [false, $area, 'adminhtml/template'];
            yield "$area: admin grid by alias" => [false, $area, 'adminhtml/permissions_user_grid'];
            yield "$area: admin block by class name in another case" => [false, $area, '\\mage_adminhtml_block_template'];
            yield "$area: admin block of another module" => [false, $area, 'sales/adminhtml_recurring_profile_grid'];
            yield "$area: block extending an admin block base class" => [false, $area, 'weee/renderer_weee_tax'];
            yield "$area: admin button, which core renders on the storefront" => [Mage_Adminhtml_Block_Widget_Button::class, $area, 'adminhtml/widget_button'];
            yield "$area: frontend block" => [Mage_Core_Block_Text::class, $area, 'core/text'];
        }

        yield 'adminhtml: admin block' => [Mage_Adminhtml_Block_Template::class, 'adminhtml', 'adminhtml/template'];
        yield 'no area (cron, shell scripts): admin block' => [Mage_Adminhtml_Block_Template::class, null, 'adminhtml/template'];
    }
}
