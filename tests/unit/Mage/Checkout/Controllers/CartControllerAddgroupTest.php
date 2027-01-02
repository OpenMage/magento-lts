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
use Mage_Checkout_CartController as Subject;
use Mage_Checkout_Model_Cart;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Config;
use Mage_Customer_Model_Session;
use Mage_Sales_Model_Order_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

/**
 * Items of past orders are added to the cart only for the customer who is logged in. A persistent shopping cart
 * sets a customer ID in the session without a login.
 */
final class CartControllerAddgroupTest extends OpenMageTest
{
    private const CART_SINGLETON = '_singleton/checkout/cart';

    private const CUSTOMER_SESSION_KEY = '_singleton/customer/session';

    /**
     * @var array<string, mixed>
     */
    private array $previousClassNameCache = [];

    protected function setUp(): void
    {
        parent::setUp();
        $cache = new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
        $this->previousClassNameCache = $cache->getValue(Mage::getConfig());
        $override = $this->previousClassNameCache;
        $override['global/models']['sales']['order_item'] = CartControllerAddgroupTestItemFixture::class;
        $cache->setValue(Mage::getConfig(), $override);
        CartControllerAddgroupTestItemCollectionFixture::$filteredCustomerIds = [];
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
            ->setValue(Mage::getConfig(), $this->previousClassNameCache);
        Mage::unregister(self::CART_SINGLETON);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        CartControllerAddgroupTestItemCollectionFixture::$filteredCustomerIds = [];
        parent::tearDown();
    }

    /**
     * @param list<int> $expectedItemIds
     */
    #[DataProvider('provideSession')]
    #[Group('Controller')]
    public function testAddgroupRequiresTheLoggedInCustomer(bool $isLoggedIn, ?int $sessionCustomerId, ?int $loggedInCustomerId, array $expectedItemIds): void
    {
        $session = $this->createPartialMock(Mage_Customer_Model_Session::class, ['isLoggedIn', 'getCustomerId', 'getId']);
        $session->method('isLoggedIn')->willReturn($isLoggedIn);
        $session->method('getCustomerId')->willReturn($sessionCustomerId);
        $session->method('getId')->willReturn($loggedInCustomerId);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        Mage::register(self::CUSTOMER_SESSION_KEY, $session);

        $addedItemIds = [];
        $cart = $this->createPartialMock(Mage_Checkout_Model_Cart::class, ['addOrderItem', 'save']);
        $cart->method('addOrderItem')->willReturnCallback(
            static function (Mage_Sales_Model_Order_Item $item) use (&$addedItemIds, $cart): Mage_Checkout_Model_Cart {
                $addedItemIds[] = (int) $item->getId();
                return $cart;
            },
        );
        $cart->expects($expectedItemIds === [] ? self::never() : self::once())->method('save')->willReturnSelf();
        Mage::unregister(self::CART_SINGLETON);
        Mage::register(self::CART_SINGLETON, $cart);

        $request = new Mage_Core_Controller_Request_Http('http://localhost/checkout/cart/addgroup');
        $request->setParams([
            'order_items' => ['11', '12'],
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
        ]);
        $request->setActionName('addgroup');

        (new Subject($request, new Mage_Core_Controller_Response_Http()))->addgroupAction();

        self::assertSame($expectedItemIds, $addedItemIds);
        if ($expectedItemIds === []) {
            self::assertSame([], CartControllerAddgroupTestItemCollectionFixture::$filteredCustomerIds);
        } else {
            self::assertSame([$loggedInCustomerId], CartControllerAddgroupTestItemCollectionFixture::$filteredCustomerIds);
        }
    }

    /**
     * @return iterable<string, array{bool, ?int, ?int, list<int>}>
     */
    public static function provideSession(): iterable
    {
        $owner = CartControllerAddgroupTestItemCollectionFixture::CUSTOMER_ID;
        yield 'persistent cart of the owner, not logged in' => [false, $owner, null, []];
        yield 'guest' => [false, null, null, []];
        yield 'owner logged in' => [true, $owner, $owner, [11, 12]];
    }
}
