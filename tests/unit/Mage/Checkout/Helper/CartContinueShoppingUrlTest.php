<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Helper;

use Generator;
use Mage;
use Mage_Checkout_Block_Cart;
use Mage_Checkout_Helper_Cart as Subject;
use Mage_Checkout_Model_Session;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * The cart's "Continue Shopping" URL comes from the request and is printed in an inline event handler: it is
 * kept only as an http(s) URL of the store without HTML character references, with quotes and other characters
 * that must not appear raw in a URL percent-encoded
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class CartContinueShoppingUrlTest extends OpenMageTest
{
    private const SESSION_SINGLETON = '_singleton/checkout/session';

    protected function tearDown(): void
    {
        Mage::unregister(self::SESSION_SINGLETON);
        parent::tearDown();
    }

    /**
     * @dataProvider provideUrls
     * @group Helper
     */
    public function testGetSafeContinueShoppingUrl(mixed $url, ?string $expected): void
    {
        $subject = $this->createPartialMock(Subject::class, ['_getStoreBaseUrls']);
        $subject->method('_getStoreBaseUrls')->willReturn(['http://shop.example/store/', 'https://secure.example/store/']);

        self::assertSame($expected, $subject->getSafeContinueShoppingUrl($url));
    }

    public static function provideUrls(): Generator
    {
        yield 'base url' => ['http://shop.example/store/', 'http://shop.example/store/'];
        yield 'base path without trailing slash' => ['http://shop.example/store', 'http://shop.example/store'];
        yield 'product page with query' => [
            'http://shop.example/store/catalog/p.html?a=1&b=2#reviews',
            'http://shop.example/store/catalog/p.html?a=1&b=2#reviews',
        ];
        yield 'secure base url' => ['https://secure.example/store/x.html', 'https://secure.example/store/x.html'];
        yield 'scheme and host case' => ['HTTP://Shop.Example/store/x.html', 'HTTP://Shop.Example/store/x.html'];
        yield 'explicit default port' => ['http://shop.example:80/store/x.html', 'http://shop.example:80/store/x.html'];
        yield 'already encoded' => ['http://shop.example/store/?q=a%27b%26c', 'http://shop.example/store/?q=a%27b%26c'];
        yield 'quote' => ["http://shop.example/store/?q=';alert(1);'", 'http://shop.example/store/?q=%27;alert(1);%27'];
        yield 'double quote and angle brackets' => ['http://shop.example/store/?q="<b>"', 'http://shop.example/store/?q=%22%3Cb%3E%22'];
        yield 'backslash, backtick and whitespace' => ["http://shop.example/store/?q=\\`a b\t\n", 'http://shop.example/store/?q=%5C%60a%20b%09%0A'];
        yield 'numeric character reference' => ['http://shop.example/store/?q=&#39;-alert(1)-&#39;', null];
        yield 'numeric character reference without semicolon' => ['http://shop.example/store/?q=&#39-alert(1)-&#39', null];
        yield 'hex character reference' => ['http://shop.example/store/?q=&#x27;', null];
        yield 'named character reference' => ['http://shop.example/store/?q=&apos;', null];
        yield 'host suffix' => ['http://shop.example.evil.test/store/', null];
        yield 'other host' => ['http://evil.test/store/', null];
        yield 'other port' => ['http://shop.example:8080/store/', null];
        yield 'scheme of the other base url' => ['https://shop.example/store/', null];
        yield 'outside the base path' => ['http://shop.example/', null];
        yield 'base path prefix' => ['http://shop.example/storefront/', null];
        yield 'user info' => ['http://evil.test@shop.example/store/', null];
        yield 'backslash user info' => ['http://evil.test\\@shop.example/store/', null];
        yield 'scheme-relative' => ['//shop.example/store/', null];
        yield 'relative' => ['/store/x.html', null];
        yield 'javascript' => ['javascript:alert(1)//http://shop.example/store/', null];
        yield 'ftp' => ['ftp://shop.example/store/', null];
        yield 'empty' => ['', null];
        yield 'null' => [null, null];
        yield 'array' => [['http://shop.example/store/'], null];
    }

    /**
     * The store's own base URLs are accepted
     *
     * @group Helper
     */
    public function testStoreBaseUrlIsAccepted(): void
    {
        $url = Mage::app()->getStore()->getBaseUrl(Mage_Core_Model_Store::URL_TYPE_WEB, false) . 'catalog/p.html?a=1&b=2';

        self::assertSame($url, Mage::helper('checkout/cart')->getSafeContinueShoppingUrl($url));
    }

    /**
     * The cart block falls back to the home page for an unsafe URL in the session, e.g. one stored before
     * the upgrade or by an extension
     *
     * @dataProvider provideSessionUrls
     * @group Block
     */
    public function testCartBlockReturnsOnlySafeSessionUrl(string $suffix, ?string $expectedSuffix): void
    {
        $base = Mage::app()->getStore()->getBaseUrl(Mage_Core_Model_Store::URL_TYPE_WEB, false);

        $session = $this->createPartialMock(Mage_Checkout_Model_Session::class, ['getQuote']);
        $session->setContinueShoppingUrl($base . $suffix);
        Mage::unregister(self::SESSION_SINGLETON);
        Mage::register(self::SESSION_SINGLETON, $session);

        $url = (new Mage_Checkout_Block_Cart())->getContinueShoppingUrl();

        self::assertSame($expectedSuffix === null ? Mage::getUrl() : $base . $expectedSuffix, $url);
        self::assertNull($session->getContinueShoppingUrl(), 'the URL is used once');
    }

    public static function provideSessionUrls(): Generator
    {
        yield 'safe' => ['catalog/p.html?a=1&b=2', 'catalog/p.html?a=1&b=2'];
        yield 'quote is encoded' => ["?q=');alert(1);('", '?q=%27);alert(1);(%27'];
        yield 'character reference' => ['?q=&#39;);alert(1);(&#39;', null];
    }
}
