<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Block\Share;

use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Model_Session;
use Mage_Wishlist_Block_Share_Wishlist as Subject;
use Mage_Wishlist_Model_Wishlist;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * GHSA-3p6w-8ppw-569c: the shared wishlist's "Add All to Cart" URL carries only the sharing code and the form key
 *
 * Both wishlist/shared.phtml templates (base, rwd) print it with escapeUrl(), as they do the item
 * "Add to Cart" and "Add to Wishlist" URLs. The shared wishlist controller refuses to add items without
 * the visitor's form key.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class WishlistAddAllToCartUrlTest extends OpenMageTest
{
    private const FORM_KEY = 'TestFormKey123';

    protected function setUp(): void
    {
        parent::setUp();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);
        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $coreSession);
    }

    protected function tearDown(): void
    {
        Mage::unregister('_singleton/core/session');

        parent::tearDown();
    }

    /**
     * @group Block
     */
    public function testGetAddAllToCartUrl(): void
    {
        $request = new Mage_Core_Controller_Request_Http();
        $request->setRouteName('wishlist');
        $request->setControllerName('shared');
        $request->setActionName('index');
        $request->setParam('code', 'abc123');
        $request->setParam('extra', '&#39;);alert(1);x');
        $request->setParam('&apos;-x-&apos;', 'y');

        $wishlist = Mage::getModel('wishlist/wishlist');
        self::assertInstanceOf(Mage_Wishlist_Model_Wishlist::class, $wishlist);
        $wishlist->setSharingCode('abc123');

        $subject = $this->createPartialMock(Subject::class, ['_getWishlist']);
        $subject->method('_getWishlist')->willReturn($wishlist);

        // the block builds its URL from the application's request
        $previousRequest = Mage::app()->getRequest();
        Mage::app()->setRequest($request);
        try {
            $url = $subject->getAddAllToCartUrl();
        } finally {
            Mage::app()->setRequest($previousRequest);
        }

        // the session id may be appended as a query string, depending on the environment
        self::assertStringEndsWith(
            '/wishlist/shared/allcart/code/abc123/form_key/' . self::FORM_KEY . '/',
            (string) parse_url($url, PHP_URL_PATH),
        );
        self::assertStringNotContainsString('extra', $url);
        self::assertStringNotContainsString('apos', $url);
    }
}
