<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Catalog\Product;

use Generator;
use Mage;
use Mage_Adminhtml_Block_Catalog_Product_Edit;
use Mage_Adminhtml_Block_Review_Edit;
use Mage_Core_Controller_Request_Http;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;

/**
 * GHSA-3p6w-8ppw-569c: the product and review editors are public admin actions (admin RSS links them), so
 * they open without a secret key. Their buttons print URLs built from the request's parameters in inline
 * event handlers; those URLs must not carry characters that end the JavaScript string or form HTML
 * character references.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class EditButtonUrlTest extends OpenMageTest
{
    private ?Mage_Core_Controller_Request_Http $originalRequest = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalRequest = Mage::app()->getRequest();
    }

    protected function tearDown(): void
    {
        if ($this->originalRequest instanceof Mage_Core_Controller_Request_Http) {
            Mage::app()->setRequest($this->originalRequest);
        }

        parent::tearDown();
    }

    /**
     * @dataProvider provideCraftedValues
     * @group Block
     */
    public function testProductEditorButtonUrlsAreEncoded(string $value): void
    {
        $this->setRequest('catalog_product', 'edit', ['id' => $value, 'store' => $value, 'set' => $value, $value => '1']);

        $subject = new Mage_Adminhtml_Block_Catalog_Product_Edit();
        $urls = [
            'back' => $subject->getUrl('*/*/', ['store' => $subject->getRequest()->getParam('store', 0)]),
            'reset' => $subject->getUrl('*/*/*', ['_current' => true]),
            'save' => $subject->getSaveUrl(),
            'save and continue' => $subject->getSaveAndContinueUrl(),
            'validate' => $subject->getValidationUrl(),
            'delete' => $subject->getDeleteUrl(),
            'duplicate' => $subject->getDuplicateUrl(),
        ];

        foreach ($urls as $button => $url) {
            $this->assertSafeUrl($button, $url);
        }

        // the request's parameters are carried over, encoded
        self::assertStringContainsString('/id/', (string) $urls['delete']);
        self::assertStringContainsString('/set/', (string) $urls['duplicate']);
    }

    /**
     * @dataProvider provideCraftedValues
     * @group Block
     */
    public function testReviewEditorButtonUrlsAreEncoded(string $value): void
    {
        // the review editor's "Back" button returns to the product or customer the review was opened from
        foreach (['productId' => '/catalog_product/edit/id/', 'customerId' => '/customer/edit/id/'] as $param => $backPath) {
            $this->setRequest('catalog_product_review', 'edit', [$param => $value]);

            $subject = new Mage_Adminhtml_Block_Review_Edit();
            $buttons = (new ReflectionProperty($subject, '_buttons'))->getValue($subject);

            $onclicks = [];
            foreach ($buttons as $level) {
                foreach ($level as $id => $button) {
                    $onclicks[$id] = (string) ($button['onclick'] ?? '');
                }
            }

            // the whole handler is one setLocation() call with one string: a value that ended the string
            // early would leave the rest of the URL outside it
            self::assertMatchesRegularExpression("#^setLocation\\('[^']*'\\)\$#", $onclicks['back'] ?? '');
            $url = substr($onclicks['back'], strlen("setLocation('"), -2);
            self::assertStringContainsString($backPath, $url);
            $this->assertSafeUrl($param . ' back', $url);
        }
    }

    public static function provideCraftedValues(): Generator
    {
        yield 'numeric character reference' => ['&#39;-alert(1)-&#39;'];
        yield 'named character reference' => ['&apos;);alert(1);//'];
        yield 'quote' => ["');alert(1);//"];
        yield 'double quote and tag' => ['"><img src=x onerror=alert(1)>'];
        yield 'backslash' => ['\\'];
    }

    private function assertSafeUrl(string $button, string $url): void
    {
        self::assertDoesNotMatchRegularExpression('/[\x00-\x20"\'<>\\\\`]/', $url, $button . ': ' . $url);
        self::assertDoesNotMatchRegularExpression('/&(?:#|[a-z][a-z0-9]*;)/i', $url, $button . ': ' . $url);
    }

    /**
     * @param array<string, string> $params
     */
    private function setRequest(string $controller, string $action, array $params): void
    {
        $request = new Mage_Core_Controller_Request_Http();
        $request->setModuleName('admin')->setRouteName('adminhtml')
            ->setControllerName($controller)->setActionName($action)
            ->setParams($params);
        Mage::app()->setRequest($request);
    }
}
