<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Controllers;

use Generator;
use Mage;
use Mage_Adminhtml_Controller_Action;
use Mage_Adminhtml_Helper_Data;
use Mage_Adminhtml_Newsletter_QueueController;
use Mage_Adminhtml_Newsletter_TemplateController;
use Mage_Adminhtml_System_Email_TemplateController;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Block_Template;
use Mage_Core_Controller_Varien_Action;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Responses that show a rendered email or newsletter carry a Content-Security-Policy sandbox, so the rendered
 * content runs no script with the admin session, whether it is shown in the preview frame or a new window
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class EmailPreviewSandboxTest extends OpenMageTest
{
    /**
     * @group Helper
     */
    public function testHelperAddsSandboxPolicy(): void
    {
        $response = new Mage_Core_Controller_Response_Http();

        Mage::helper('adminhtml')->addPreviewSandboxHeader($response);

        self::assertSame(['sandbox allow-popups allow-popups-to-escape-sandbox'], $this->getCspHeaders($response));
    }

    /**
     * @dataProvider providePreviewAction
     * @group Controller
     * @param class-string<Mage_Adminhtml_Controller_Action> $controllerClass
     */
    public function testPreviewActionSendsSandboxPolicy(string $controllerClass, string $action): void
    {
        $subject = $this->createPartialMock($controllerClass, ['loadLayout', 'renderLayout']);
        $subject->method('loadLayout')->willReturnSelf();
        $subject->method('renderLayout')->willReturnSelf();

        $response = new Mage_Core_Controller_Response_Http();
        (new ReflectionProperty(Mage_Core_Controller_Varien_Action::class, '_request'))
            ->setValue($subject, new Mage_Core_Controller_Request_Http());
        (new ReflectionProperty(Mage_Core_Controller_Varien_Action::class, '_response'))
            ->setValue($subject, $response);

        (new ReflectionMethod($subject, $action))->invoke($subject);

        self::assertContains(Mage_Adminhtml_Helper_Data::PREVIEW_CONTENT_SECURITY_POLICY, $this->getCspHeaders($response));
    }

    public static function providePreviewAction(): Generator
    {
        yield 'newsletter template' => [Mage_Adminhtml_Newsletter_TemplateController::class, 'dropAction'];
        yield 'newsletter queue' => [Mage_Adminhtml_Newsletter_QueueController::class, 'dropAction'];
        yield 'transactional email' => [Mage_Adminhtml_System_Email_TemplateController::class, 'previewAction'];
    }

    /**
     * The newsletter preview frame is sandboxed as well, for browsers that do not apply the policy header
     *
     * @group Block
     */
    public function testNewsletterPreviewFrameIsSandboxed(): void
    {
        $block = new Mage_Core_Block_Template();
        $block->setArea('adminhtml')->setTemplate('newsletter/preview/iframeswitcher.phtml');

        self::assertMatchesRegularExpression(
            '#<iframe name="preview_iframe" [^>]*sandbox="allow-popups allow-popups-to-escape-sandbox"#',
            $block->toHtml(),
        );
    }

    /**
     * @return string[]
     */
    private function getCspHeaders(Mage_Core_Controller_Response_Http $response): array
    {
        $values = [];
        foreach ($response->getHeaders() as $header) {
            if (strtolower($header['name']) === 'content-security-policy') {
                $values[] = $header['value'];
            }
        }

        return $values;
    }
}
