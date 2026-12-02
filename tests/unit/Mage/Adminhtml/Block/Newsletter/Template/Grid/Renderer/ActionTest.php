<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Newsletter\Template\Grid\Renderer;

use Mage;
use Mage_Adminhtml_Block_Newsletter_Template_Grid_Renderer_Action as Subject;
use Mage_Adminhtml_Block_Widget_Grid_Column;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Newsletter\Template\Grid\Renderer\ActionTrait;

final class ActionTest extends OpenMageTest
{
    use ActionTrait;

    /**
     * @group Block
     */
    public function testRenderOffersQueueAndPreview(): void
    {
        $template = Mage::getModel('newsletter/template');
        $template->setId(1);

        $subject = new Subject();
        $subject->setColumn(new Mage_Adminhtml_Block_Widget_Grid_Column());

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $html = $subject->render($template);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertStringContainsString('Queue Newsletter...', $html);
        self::assertStringContainsString('Preview', $html);
    }
}
