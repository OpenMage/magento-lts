<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Model;

use Mage;
use Mage_Sales_Model_Quote;
use Mage_Wishlist_Model_Observer as Subject;
use Mage_Wishlist_Model_Wishlist;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Event;
use Varien_Event_Observer;
use Varien_Object;

final class ObserverTest extends OpenMageTest
{
    private static Subject $subject;

    protected function setUp(): void
    {
        Mage::app();
        self::$subject = Mage::getModel('wishlist/observer');
    }

    /**
     * @covers Mage_Wishlist_Model_Observer::processCartUpdateBefore()
     * @group Model
     */
    public function testProcessCartUpdateBefore(): void
    {
        $observer = new Varien_Event_Observer();

        $event = new Varien_Event();

        $event->setCart(new Varien_Event(['quote' => new Varien_Object()]));
        $event->setInfo(new Varien_Event());

        $observer->setEvent($event);

        self::assertInstanceOf(self::$subject::class, self::$subject->processCartUpdateBefore($observer));
    }

    /**
     * "Move to wishlist" on the cart page must only take top-level cart items. An item inside a
     * bundle or configurable product must not be moved out of its parent on its own.
     *
     * @covers Mage_Wishlist_Model_Observer::processCartUpdateBefore()
     * @group Model
     */
    public function testProcessCartUpdateBeforeIgnoresChildItems(): void
    {
        $quote = $this->getMockBuilder(Mage_Sales_Model_Quote::class)
            ->onlyMethods(['getItemById', 'removeItem'])
            ->getMock();
        $quote->setCustomerId(5);

        $parent = Mage::getModel('sales/quote_item');
        $parent->setQuote($quote);
        $parent->setId(1)->setProductId(11)->setData('qty', 1);

        $child = Mage::getModel('sales/quote_item');
        $child->setQuote($quote);
        $child->setId(2)->setProductId(12)->setData('qty', 1);
        $child->setParentItem($parent)->setParentItemId(1);

        $items = [1 => $parent, 2 => $child];
        $quote->method('getItemById')->willReturnCallback(fn(mixed $id) => $items[(int) $id] ?? null);
        $quote->expects(self::never())->method('removeItem');

        $cart = Mage::getModel('checkout/cart');
        $cart->setQuote($quote);

        $wishlist = $this->getMockBuilder(Mage_Wishlist_Model_Wishlist::class)
            ->onlyMethods(['addNewItem', 'save'])
            ->getMock();
        $wishlist->expects(self::never())->method('addNewItem');
        $wishlist->expects(self::never())->method('save');

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['_getWishlist'])
            ->getMock();
        $subject->method('_getWishlist')->willReturn($wishlist);

        $event = new Varien_Event();
        $event->setCart($cart);
        $event->setInfo([2 => ['wishlist' => '1', 'qty' => '5'], '2x' => ['wishlist' => '1']]);

        $observer = new Varien_Event_Observer();
        $observer->setEvent($event);

        self::assertSame($subject, $subject->processCartUpdateBefore($observer));
    }

    /**
     * @covers Mage_Wishlist_Model_Observer::processAddToCart()
     * @group Model
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testProcessAddToCart(): void
    {
        #$observer = new Varien_Event_Observer();
        #self::$subject->processAddToCart($observer);

        $this->expectNotToPerformAssertions();
    }

    /**
     * @covers Mage_Wishlist_Model_Observer::customerLogin()
     * @group Model
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testCustomerLogin(): void
    {
        $observer = new Varien_Event_Observer();

        self::assertInstanceOf(self::$subject::class, self::$subject->customerLogin($observer));
    }

    /**
     * @covers Mage_Wishlist_Model_Observer::customerLogout()
     * @group Model
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testCustomerLogout(): void
    {
        $observer = new Varien_Event_Observer();

        self::assertInstanceOf(self::$subject::class, self::$subject->customerLogout($observer));
    }
}
