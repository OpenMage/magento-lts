<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Catalog\Product\Composite;

use Generator;
use Mage;
use Mage_Adminhtml_Block_Catalog_Product_Composite_Error as ErrorBlock;
use Mage_Adminhtml_Block_Catalog_Product_Composite_Update_Result as ResultBlock;
use Mage_Adminhtml_Helper_Js;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Varien_Object;

/**
 * The composite product configure popup inserts these messages as HTML. They are exception messages, which can
 * contain a custom option title, so they are purified like session messages: simple markup stays, other tags
 * are shown as text.
 */
final class MessagePurifyTest extends OpenMageTest
{
    private const MESSAGE = 'Please specify the product required option <em>Engraving<img src=x onerror=alert(1)></em>.';

    protected function tearDown(): void
    {
        Mage::unregister('composite_update_result');
        Mage::unregister('composite_configure_result_error_message');
        parent::tearDown();
    }

    public function testUpdateResultMessageIsPurified(): void
    {
        Mage::register('composite_update_result', new Varien_Object([
            'error' => true,
            'message' => self::MESSAGE,
            'js_var_name' => 'iFrameResponse',
        ]));

        $result = $this->decodeUpdateResult($this->render(new ResultBlock()), 'iFrameResponse');

        self::assertTrue($result['error']);
        self::assertSame(
            'Please specify the product required option <em>Engraving&lt;img src="x" onerror="alert(1)" /&gt;</em>.',
            $result['message'],
        );
    }

    public function testUpdateResultFallsBackToDefaultVariableName(): void
    {
        Mage::register('composite_update_result', new Varien_Object([
            'ok' => true,
            'js_var_name' => 'x=alert(1);var y',
        ]));

        $html = $this->render(new ResultBlock());
        $result = $this->decodeUpdateResult($html, ResultBlock::DEFAULT_JS_VAR_NAME);

        self::assertStringNotContainsString('alert(1)', $html);
        self::assertSame(ResultBlock::DEFAULT_JS_VAR_NAME, $result['js_var_name']);
    }

    public function testConfigureErrorMessageIsPurified(): void
    {
        Mage::register('composite_configure_result_error_message', self::MESSAGE);

        $result = json_decode($this->render(new ErrorBlock()), true);

        self::assertTrue($result['error']);
        self::assertStringContainsString('<em>Engraving', (string) $result['message']);
        self::assertStringNotContainsString('<img', (string) $result['message']);
    }

    #[DataProvider('provideJsVarNames')]
    public function testIsJsVarName(mixed $name, bool $expected): void
    {
        /** @var Mage_Adminhtml_Helper_Js $helper */
        $helper = Mage::helper('adminhtml/js');
        self::assertSame($expected, $helper->isJsVarName($name));
    }

    public static function provideJsVarNames(): Generator
    {
        yield 'default' => ['iFrameResponse', true];
        yield 'underscore and dollar' => ['_$response1', true];
        yield 'starts with a digit' => ['1response', false];
        yield 'statement' => ['x=alert(1);var y', false];
        yield 'closing script' => ['x</script><script>alert(1)//', false];
        yield 'trailing newline' => ["response\n", false];
        yield 'empty' => ['', false];
        yield 'missing' => [null, false];
        yield 'array' => [['iFrameResponse'], false];
    }

    private function render(object $block): string
    {
        return (new ReflectionMethod($block, '_toHtml'))->invoke($block);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeUpdateResult(string $html, string $varName): array
    {
        self::assertSame(1, preg_match('/var (\S+) = (\{.*\})/s', $html, $matches), $html);
        self::assertSame($varName, $matches[1]);
        return json_decode($matches[2], true);
    }
}
