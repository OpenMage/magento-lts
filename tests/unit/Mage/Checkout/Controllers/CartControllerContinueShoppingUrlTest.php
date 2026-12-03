<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Controllers;

use Generator;
use Mage;
use Mage_Checkout_CartController as Subject;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;

/**
 * After a product is added, the cart remembers the referer as its "Continue Shopping" URL only if it is safe
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class CartControllerContinueShoppingUrlTest extends OpenMageTest
{
    protected function tearDown(): void
    {
        Mage::getSingleton('checkout/session')->unsContinueShoppingUrl();
        parent::tearDown();
    }

    /**
     * @dataProvider provideReferers
     * @group Controller
     */
    public function testAddRemembersOnlySafeReferer(string $suffix, ?string $expectedSuffix): void
    {
        $base = Mage::app()->getStore()->getBaseUrl();

        $request = new Mage_Core_Controller_Request_Http('http://localhost/checkout/cart/add');
        $request->setActionName('add');
        $request->setParam('referer_url', $base . $suffix);

        $subject = new Subject($request, new Mage_Core_Controller_Response_Http());
        (new ReflectionMethod($subject, '_goBack'))->invoke($subject);

        self::assertSame(
            $expectedSuffix === null ? $base : $base . $expectedSuffix,
            Mage::getSingleton('checkout/session')->getContinueShoppingUrl(),
        );
    }

    public static function provideReferers(): Generator
    {
        yield 'product page' => ['catalog/p.html?a=1&b=2', 'catalog/p.html?a=1&b=2'];
        yield 'quote is encoded' => ["?q=');alert(1);('", '?q=%27);alert(1);(%27'];
        yield 'character reference falls back to the base url' => ['?q=&#39;);alert(1);(&#39;', null];
    }
}
