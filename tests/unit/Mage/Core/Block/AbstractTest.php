<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Block;

use Mage;
use Mage_Core_Block_Text;
use Mage_Core_Model_App;
use Mage_Core_Model_Session;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Block\AbstractTrait;

final class AbstractTest extends OpenMageTest
{
    use AbstractTrait;

    private const FORM_KEY_A = 'AAAAaaaa11112222';

    private const FORM_KEY_B = 'BBBBbbbb33334444';

    /** @var array<string, string> block HTML cache, by cache id */
    private array $cache = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->cache = [];
    }

    protected function tearDown(): void
    {
        Mage::unregister('_singleton/core/session');
        parent::tearDown();
    }

    /**
     * A cached block that prints the form key (the footer newsletter form, a product list's add-to-cart URLs)
     * must not hand the key of the visitor who rendered it to everyone served from the cache.
     */
    public function testCachedBlockHtmlCarriesTheCurrentVisitorsFormKey(): void
    {
        $this->useSessionWithFormKey(self::FORM_KEY_A, 'sessiona');
        $html = $this->getCachedBlock(self::FORM_KEY_A)->toHtml();

        self::assertStringContainsString('value="' . self::FORM_KEY_A . '"', (string) $html);
        self::assertNotSame([], $this->cache);
        foreach ($this->cache as $data) {
            self::assertStringNotContainsString(self::FORM_KEY_A, $data);
        }

        $this->useSessionWithFormKey(self::FORM_KEY_B, 'sessionb');
        $html = $this->getCachedBlock('not rendered, served from the cache')->toHtml();

        self::assertStringContainsString('value="' . self::FORM_KEY_B . '"', (string) $html);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY_B . '/', (string) $html);
        self::assertStringNotContainsString(self::FORM_KEY_A, (string) $html);
        self::assertStringContainsString('?SID=sessionb"', (string) $html);
    }

    private function getCachedBlock(string $formKey): Mage_Core_Block_Text
    {
        $app = $this->createPartialMock(Mage_Core_Model_App::class, ['useCache', 'loadCache', 'saveCache']);
        $app->method('useCache')->willReturn(true);
        $app->method('loadCache')->willReturnCallback(fn(string $id) => $this->cache[$id] ?? false);
        $app->method('saveCache')->willReturnCallback(function (string $data, string $id) use ($app) {
            $this->cache[$id] = $data;
            return $app;
        });

        $block = $this->createPartialMock(Mage_Core_Block_Text::class, ['_getApp']);
        $block->method('_getApp')->willReturn($app);
        $block->setData([
            'module_name' => 'Mage_Core',
            'cache_key' => 'form_key_test',
            'cache_lifetime' => 3600,
            'text' => '<form><input name="form_key" type="hidden" value="' . $formKey . '"/></form>'
                . '<a href="https://example.com/checkout/cart/add/product/1/form_key/' . $formKey . '/">Add</a>'
                . '<a href="https://example.com/?SID=sessiona">Home</a>',
        ]);

        return $block;
    }

    private function useSessionWithFormKey(string $formKey, string $sessionId): void
    {
        $session = $this->createPartialMock(
            Mage_Core_Model_Session::class,
            ['getFormKey', 'getSessionIdQueryParam', 'getEncryptedSessionId'],
        );
        $session->method('getFormKey')->willReturn($formKey);
        $session->method('getSessionIdQueryParam')->willReturn('SID');
        $session->method('getEncryptedSessionId')->willReturn($sessionId);
        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $session);
    }
}
