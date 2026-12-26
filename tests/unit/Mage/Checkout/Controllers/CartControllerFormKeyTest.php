<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Controllers;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Session;
use Mage_Checkout_CartController as Subject;
use Mage_Checkout_Model_Cart;
use Mage_Checkout_Model_Session;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Applying or cancelling a discount code and estimating shipping change the customer's cart and require the
 * customer's form key
 */
final class CartControllerFormKeyTest extends OpenMageTest
{
    private const FORM_KEY = 'TestFormKey123';

    private const REGISTRY_KEYS = ['_singleton/core/session'];

    protected function setUp(): void
    {
        parent::setUp();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);
        $this->registerSingleton('core/session', $coreSession);
    }

    protected function tearDown(): void
    {
        foreach (self::REGISTRY_KEYS as $key) {
            Mage::unregister($key);
        }

        parent::tearDown();
    }

    /**
     * @param 'couponPost'|'estimatePost'|'estimateUpdatePost' $action
     */
    #[DataProvider('provideActionWithoutValidFormKey')]
    #[Group('Controller')]
    public function testActionWithoutValidFormKeyChangesNothing(string $action, string $error, ?string $formKey): void
    {
        $session = $this->createPartialMock(Mage_Checkout_Model_Session::class, ['addError', 'addSuccess']);
        $session->expects(self::once())->method('addError')->with($error)->willReturnSelf();
        $session->expects(self::never())->method('addSuccess');

        $controller = $this->createController(['_getSession', '_getCart', '_getQuote', '_goBack'], $formKey, [
            'coupon_code' => 'SAVE10',
            'country_id' => 'US',
            'estimate_postcode' => '90210',
            'estimate_method' => 'flatrate_flatrate',
        ]);
        $controller->method('_getSession')->willReturn($session);
        $controller->expects(self::never())->method('_getCart');
        $controller->expects(self::never())->method('_getQuote');
        $controller->expects(self::once())->method('_goBack')->willReturnSelf();

        match ($action) {
            'couponPost' => $controller->couponPostAction(),
            'estimatePost' => $controller->estimatePostAction(),
            'estimateUpdatePost' => $controller->estimateUpdatePostAction(),
        };
    }

    /**
     * With an empty cart the discount code action only returns to the cart; with the form key it gets that far
     * without an error
     */
    #[Group('Controller')]
    public function testCouponPostWithFormKeyProceeds(): void
    {
        $session = $this->createPartialMock(Mage_Checkout_Model_Session::class, ['addError']);
        $session->expects(self::never())->method('addError');
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['save']);
        $quote->expects(self::never())->method('save');
        $quote->setData('items_count', 0);
        $cart = $this->createPartialMock(Mage_Checkout_Model_Cart::class, ['getQuote']);
        $cart->method('getQuote')->willReturn($quote);

        $controller = $this->createController(['_getSession', '_getCart', '_goBack'], self::FORM_KEY, ['coupon_code' => 'SAVE10']);
        $controller->method('_getSession')->willReturn($session);
        $controller->expects(self::once())->method('_getCart')->willReturn($cart);
        $controller->expects(self::once())->method('_goBack')->willReturnSelf();

        $controller->couponPostAction();
    }

    /**
     * @return iterable<string, array{'couponPost'|'estimatePost'|'estimateUpdatePost', string, ?string}>
     */
    public static function provideActionWithoutValidFormKey(): iterable
    {
        $actions = [
            'couponPost' => 'Cannot apply the coupon code.',
            'estimatePost' => 'Cannot update shopping cart.',
            'estimateUpdatePost' => 'Cannot update shopping cart.',
        ];
        foreach ($actions as $action => $error) {
            foreach (self::provideInvalidFormKey() as $keyName => [$formKey]) {
                yield "$action, $keyName" => [$action, $error, $formKey];
            }
        }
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
    private function createController(array $methods, ?string $formKey, array $params = []): Subject
    {
        $request = new Mage_Core_Controller_Request_Http('http://localhost/checkout/cart/');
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
