<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Controllers;

use PHPUnit\Framework\Attributes\Group;
use ArrayIterator;
use Mage;
use Mage_Checkout_Helper_Cart;
use Mage_Checkout_Model_Cart;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Session;
use Mage_Customer_Model_Session;
use Mage_Wishlist_Helper_Data;
use Mage_Wishlist_Model_Resource_Item_Collection;
use Mage_Wishlist_Model_Session;
use Mage_Wishlist_Model_Wishlist;
use Mage_Wishlist_SharedController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Only the customer who is logged in owns a shared wishlist. A persistent shopping cart sets a customer ID in the
 * session without a login.
 *
 * Adding a shared wishlist's items to the cart requires the visitor's form key; without it the visitor is sent to
 * the shared wishlist page and nothing is added.
 */
final class SharedControllerTest extends OpenMageTest
{
    private const OWNER_ID = 7;

    private const FORM_KEY = 'TestFormKey123';

    private const SHARING_CODE = '0123456789abcdef0123456789abcdef';

    private const REGISTRY_KEYS = [
        '_singleton/core/session',
        '_singleton/customer/session',
        '_singleton/checkout/cart',
        '_singleton/wishlist/session',
        '_helper/wishlist',
        '_helper/checkout/cart',
        'shared_wishlist',
    ];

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
        foreach (self::REGISTRY_KEYS as $key) {
            Mage::unregister($key);
        }

        parent::tearDown();
    }

    /**
     * The owner is sent to their own wishlist, anybody else sees the shared one
     */
    #[DataProvider('provideSession')]
    #[Group('Controller')]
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
     */
    #[DataProvider('provideSession')]
    #[Group('Controller')]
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
        // with the visitor's form key, the wishlist's items are added
        $wishlist = $this->createWishlist();
        $wishlist->expects(self::once())->method('getItemCollection');

        $controller = $this->createController(['_getWishlist', '_getRefererUrl', '_redirectUrl'], self::FORM_KEY);
        $controller->method('_getWishlist')->willReturn($wishlist);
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
     * A request without the visitor's form key, such as a cross-site request or the link in the wishlist sharing
     * email, is sent to the shared wishlist page and adds nothing to the cart
     *
     * @param 'allcart'|'cart' $action
     */
    #[DataProvider('provideRequestWithoutValidFormKey')]
    #[Group('Controller')]
    public function testAddToCartWithoutFormKeyShowsTheSharedWishlist(string $action, ?string $formKey): void
    {
        $cart = $this->createPartialMock(Mage_Checkout_Model_Cart::class, ['save', 'addProduct']);
        $cart->expects(self::never())->method('save');
        $cart->expects(self::never())->method('addProduct');
        Mage::unregister('_singleton/checkout/cart');
        Mage::register('_singleton/checkout/cart', $cart);

        $wishlistSession = $this->createPartialMock(Mage_Wishlist_Model_Session::class, ['addNotice']);
        $wishlistSession->expects(self::once())->method('addNotice')->willReturnSelf();
        Mage::unregister('_singleton/wishlist/session');
        Mage::register('_singleton/wishlist/session', $wishlistSession);

        $wishlist = $this->createWishlist();
        $wishlist->expects(self::never())->method('getItemCollection');

        $redirectUrl = null;
        $controller = $this->createController(['_getWishlist', '_redirectUrl', '_forward'], $formKey);
        $controller->method('_getWishlist')->willReturn($wishlist);
        $controller->expects(self::never())->method('_forward');
        $controller->expects(self::once())->method('_redirectUrl')->willReturnCallback(
            function (string $url) use (&$redirectUrl, $controller) {
                $redirectUrl = $url;
                return $controller;
            },
        );

        $this->dispatch($controller, $action);

        self::assertStringContainsString('/wishlist/shared/index/code/' . self::SHARING_CODE . '/', (string) $redirectUrl);
        self::assertStringNotContainsString('form_key', (string) $redirectUrl);
    }

    /**
     * Without a form key, a code that names no shared wishlist is still not found
     *
     * @param 'allcart'|'cart' $action
     */
    #[DataProvider('provideAction')]
    #[Group('Controller')]
    public function testAddToCartWithoutFormKeyForUnknownWishlistIsNotFound(string $action): void
    {
        $controller = $this->createController(['_getWishlist', '_redirectUrl', '_forward']);
        $controller->method('_getWishlist')->willReturn(false);
        $controller->expects(self::never())->method('_redirectUrl');
        $controller->expects(self::once())->method('_forward')->with('noRoute')->willReturnSelf();

        $this->dispatch($controller, $action);
    }

    /**
     * @return iterable<string, array{'allcart'|'cart', ?string}>
     */
    public static function provideRequestWithoutValidFormKey(): iterable
    {
        foreach (['cart', 'allcart'] as $action) {
            yield "$action without form key" => [$action, null];
            yield "$action with another form key" => [$action, 'OtherFormKey456'];
        }
    }

    /**
     * @return iterable<string, array{'allcart'|'cart'}>
     */
    public static function provideAction(): iterable
    {
        yield 'cart' => ['cart'];
        yield 'allcart' => ['allcart'];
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

    /**
     * @return Mage_Wishlist_Model_Wishlist&MockObject
     */
    private function createWishlist(): Mage_Wishlist_Model_Wishlist
    {
        $items = $this->createMock(Mage_Wishlist_Model_Resource_Item_Collection::class);
        $items->method('setVisibilityFilter')->willReturnSelf();
        $items->method('getIterator')->willReturn(new ArrayIterator([]));

        $wishlist = $this->createPartialMock(Mage_Wishlist_Model_Wishlist::class, ['getId', 'getCustomerId', 'getItemCollection']);
        $wishlist->method('getId')->willReturn(3);
        $wishlist->method('getCustomerId')->willReturn(self::OWNER_ID);
        $wishlist->method('getItemCollection')->willReturn($items);
        $wishlist->setData('sharing_code', self::SHARING_CODE);

        return $wishlist;
    }

    /**
     * @param 'allcart'|'cart' $action
     */
    private function dispatch(Subject $controller, string $action): void
    {
        match ($action) {
            'cart' => $controller->cartAction(),
            'allcart' => $controller->allcartAction(),
        };
    }

    /**
     * @param  list<non-empty-string> $methods
     * @param  null|string            $formKey the form key the request carries, none if null
     * @return MockObject&Subject
     */
    private function createController(array $methods, ?string $formKey = null): Subject
    {
        $request = new Mage_Core_Controller_Request_Http('http://localhost/wishlist/shared/');
        $request->setParam('code', self::SHARING_CODE);
        if ($formKey !== null) {
            $request->setParam('form_key', $formKey);
        }

        return $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods($methods)
            ->getMock();
    }
}
