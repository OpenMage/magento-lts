<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Controllers;

use ArrayIterator;
use Mage;
use Mage_Checkout_Helper_Cart;
use Mage_Checkout_Model_Cart;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Customer_Model_Session;
use Mage_Wishlist_Helper_Data;
use Mage_Wishlist_Model_Resource_Item_Collection;
use Mage_Wishlist_Model_Wishlist;
use Mage_Wishlist_SharedController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Only the customer who is logged in owns a shared wishlist. A persistent shopping cart sets a customer ID in the
 * session without a login.
 */
final class SharedControllerTest extends OpenMageTest
{
    private const OWNER_ID = 7;

    private const REGISTRY_KEYS = [
        '_singleton/customer/session',
        '_singleton/checkout/cart',
        '_helper/wishlist',
        '_helper/checkout/cart',
        'shared_wishlist',
    ];

    protected function tearDown(): void
    {
        foreach (self::REGISTRY_KEYS as $key) {
            Mage::unregister($key);
        }

        parent::tearDown();
    }

    /**
     * The owner is sent to their own wishlist, anybody else sees the shared one
     *
     * @group Controller
     */
    #[DataProvider('provideSession')]
    public function testIndexRedirectsOnlyTheLoggedInOwner(bool $isLoggedIn, ?int $sessionCustomerId, bool $isOwner): void
    {
        $this->registerCustomerSession($isLoggedIn, $sessionCustomerId);

        $controller = $this->createController(['_getWishlist', 'loadLayout', '_initLayoutMessages', 'renderLayout', '_redirectUrl']);
        $controller->method('_getWishlist')->willReturn($this->createWishlist());
        $controller->method('loadLayout')->willReturnSelf();
        $controller->method('_initLayoutMessages')->willReturnSelf();
        $controller->method('renderLayout')->willReturnSelf();
        $controller->expects($isOwner ? self::once() : self::never())->method('_redirectUrl')->willReturnSelf();
        $controller->expects($isOwner ? self::never() : self::once())->method('renderLayout');

        $controller->indexAction();
    }

    /**
     * Adding all items to the cart returns the owner to their own wishlist (and removes the items from it), and
     * anybody else to the shared one
     *
     * @group Controller
     */
    #[DataProvider('provideSession')]
    public function testAllcartTreatsOnlyTheLoggedInOwnerAsOwner(bool $isLoggedIn, ?int $sessionCustomerId, bool $isOwner): void
    {
        $this->registerCustomerSession($isLoggedIn, $sessionCustomerId);
        Mage::unregister('_singleton/checkout/cart');
        Mage::register('_singleton/checkout/cart', $this->createPartialMock(Mage_Checkout_Model_Cart::class, ['save']));
        $helper = $this->createPartialMock(Mage_Wishlist_Helper_Data::class, ['calculate', 'getListUrl']);
        $helper->method('getListUrl')->willReturn('https://example.com/wishlist/own');
        Mage::unregister('_helper/wishlist');
        Mage::register('_helper/wishlist', $helper);
        $cartHelper = $this->createPartialMock(Mage_Checkout_Helper_Cart::class, ['getShouldRedirectToCart']);
        $cartHelper->method('getShouldRedirectToCart')->willReturn(false);
        Mage::unregister('_helper/checkout/cart');
        Mage::register('_helper/checkout/cart', $cartHelper);

        $redirectUrl = null;
        $controller = $this->createController(['_getWishlist', '_getRefererUrl', '_redirectUrl']);
        $controller->method('_getWishlist')->willReturn($this->createWishlist());
        $controller->method('_getRefererUrl')->willReturn('');
        $controller->method('_redirectUrl')->willReturnCallback(function (string $url) use (&$redirectUrl, $controller) {
            $redirectUrl = $url;
            return $controller;
        });

        $controller->allcartAction();

        if ($isOwner) {
            self::assertSame('https://example.com/wishlist/own', $redirectUrl);
        } else {
            self::assertStringContainsString('wishlist/shared', (string) $redirectUrl);
        }
    }

    /**
     * @return iterable<string, array{bool, ?int, bool}>
     */
    public static function provideSession(): iterable
    {
        yield 'persistent cart of the owner, not logged in' => [false, self::OWNER_ID, false];
        yield 'guest' => [false, null, false];
        yield 'owner logged in' => [true, self::OWNER_ID, true];
        yield 'other customer logged in' => [true, 8, false];
    }

    private function registerCustomerSession(bool $isLoggedIn, ?int $sessionCustomerId): void
    {
        $session = $this->createPartialMock(Mage_Customer_Model_Session::class, ['isLoggedIn', 'getCustomerId', 'getId']);
        $session->method('isLoggedIn')->willReturn($isLoggedIn);
        $session->method('getCustomerId')->willReturn($sessionCustomerId);
        $session->method('getId')->willReturn($isLoggedIn ? $sessionCustomerId : null);
        Mage::unregister('_singleton/customer/session');
        Mage::register('_singleton/customer/session', $session);
    }

    private function createWishlist(): Mage_Wishlist_Model_Wishlist
    {
        $items = $this->createMock(Mage_Wishlist_Model_Resource_Item_Collection::class);
        $items->method('setVisibilityFilter')->willReturnSelf();
        $items->method('getIterator')->willReturn(new ArrayIterator([]));

        $wishlist = $this->createPartialMock(Mage_Wishlist_Model_Wishlist::class, ['getId', 'getCustomerId', 'getItemCollection']);
        $wishlist->method('getId')->willReturn(3);
        $wishlist->method('getCustomerId')->willReturn(self::OWNER_ID);
        $wishlist->method('getItemCollection')->willReturn($items);
        $wishlist->setData('sharing_code', '0123456789abcdef0123456789abcdef');

        return $wishlist;
    }

    /**
     * @param  list<non-empty-string> $methods
     * @return MockObject&Subject
     */
    private function createController(array $methods): Subject
    {
        $request = new Mage_Core_Controller_Request_Http('http://localhost/wishlist/shared/');

        return $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods($methods)
            ->getMock();
    }
}
