<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Controllers;

use Mage;
use Mage_Checkout_Model_Cart;
use Mage_Checkout_Model_Session;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Session;
use Mage_Customer_Model_Session;
use Mage_Wishlist_IndexController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Moving a cart item to the wishlist and changing a wishlist item's options require the customer's form key
 */
final class IndexControllerTest extends OpenMageTest
{
    private const FORM_KEY = 'TestFormKey123';

    private const REGISTRY_KEYS = [
        '_singleton/core/session',
        '_singleton/customer/session',
        '_singleton/checkout/session',
        '_singleton/checkout/cart',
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
     * @group Controller
     */
    #[DataProvider('provideInvalidFormKey')]
    public function testFromcartWithoutValidFormKeyMovesNothing(?string $formKey): void
    {
        $cart = $this->createPartialMock(Mage_Checkout_Model_Cart::class, ['getVisibleItemById', 'save']);
        $cart->expects(self::never())->method('getVisibleItemById');
        $cart->expects(self::never())->method('save');
        $this->registerSingleton('checkout/cart', $cart);

        $checkoutSession = $this->createPartialMock(Mage_Checkout_Model_Session::class, ['addError']);
        $checkoutSession->expects(self::once())->method('addError')->with('Cannot move item to wishlist')->willReturnSelf();
        $this->registerSingleton('checkout/session', $checkoutSession);

        $controller = $this->createController(['_getWishlist', '_redirectUrl'], $formKey, ['item' => '5']);
        $controller->expects(self::never())->method('_getWishlist');
        $controller->expects(self::once())->method('_redirectUrl')
            ->with(self::stringContains('/checkout/cart/'))
            ->willReturnSelf();

        $controller->fromcartAction();
    }

    /**
     * @group Controller
     */
    public function testFromcartWithFormKeyProceeds(): void
    {
        $controller = $this->createController(['_getWishlist', 'norouteAction', '_redirectUrl'], self::FORM_KEY, ['item' => '5']);
        $controller->expects(self::once())->method('_getWishlist')->willReturn(false);
        $controller->expects(self::once())->method('norouteAction');
        $controller->expects(self::never())->method('_redirectUrl');

        $controller->fromcartAction();
    }

    /**
     * @group Controller
     */
    #[DataProvider('provideInvalidFormKey')]
    public function testUpdateItemOptionsWithoutValidFormKeyChangesNothing(?string $formKey): void
    {
        $customerSession = $this->createPartialMock(Mage_Customer_Model_Session::class, ['addError']);
        $customerSession->expects(self::once())->method('addError')
            ->with('An error occurred while updating wishlist.')
            ->willReturnSelf();
        $this->registerSingleton('customer/session', $customerSession);

        $controller = $this->createController(['_getWishlist', '_redirect'], $formKey, ['id' => '9', 'product' => '42']);
        $controller->expects(self::never())->method('_getWishlist');
        $controller->expects(self::once())->method('_redirect')->with('*/')->willReturnSelf();

        $controller->updateItemOptionsAction();
    }

    /**
     * Without a product the action returns to the wishlist; with the form key it gets that far without an error
     *
     * @group Controller
     */
    public function testUpdateItemOptionsWithFormKeyProceeds(): void
    {
        $customerSession = $this->createPartialMock(Mage_Customer_Model_Session::class, ['addError']);
        $customerSession->expects(self::never())->method('addError');
        $this->registerSingleton('customer/session', $customerSession);

        $controller = $this->createController(['_getWishlist', '_redirect'], self::FORM_KEY, ['id' => '9']);
        $controller->expects(self::once())->method('_redirect')->with('*/')->willReturnSelf();

        $controller->updateItemOptionsAction();
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function provideInvalidFormKey(): iterable
    {
        yield 'no form key' => [null];
        yield 'another form key' => ['OtherFormKey456'];
    }

    private function registerSingleton(string $alias, object $instance): void
    {
        Mage::unregister('_singleton/' . $alias);
        Mage::register('_singleton/' . $alias, $instance);
    }

    /**
     * @param  list<non-empty-string> $methods
     * @param  null|string            $formKey the form key the request carries, none if null
     * @param  array<string, string>  $params
     * @return MockObject&Subject
     */
    private function createController(array $methods, ?string $formKey, array $params): Subject
    {
        $request = new Mage_Core_Controller_Request_Http('http://localhost/wishlist/index/');
        $request->setParams($params);
        if ($formKey !== null) {
            $request->setParam('form_key', $formKey);
        }

        return $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods($methods)
            ->getMock();
    }
}
