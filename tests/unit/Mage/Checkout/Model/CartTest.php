<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model;

use Mage;
use Mage_Checkout_Model_Cart as Subject;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\CartTrait;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * The cart only shows top-level items. The items inside a bundle or configurable product are in the
 * quote too, and their ids must not be accepted by the cart update, removal and reconfigure paths.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a
 * session, which the session refuses after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class CartTest extends OpenMageTest
{
    use CartTrait;

    private const PARENT_ID = 1;

    private const CHILD_ID = 2;

    private Mage_Sales_Model_Quote&MockObject $quote;

    private Mage_Sales_Model_Quote_Item $parent;

    private Mage_Sales_Model_Quote_Item $child;

    /**
     * @group Model
     */
    public function testGetVisibleItemByIdSkipsChildItems(): void
    {
        $subject = $this->createSubject();

        self::assertSame($this->parent, $subject->getVisibleItemById(self::PARENT_ID));
        self::assertSame($this->parent, $subject->getVisibleItemById((string) self::PARENT_ID));
        self::assertNull($subject->getVisibleItemById(self::CHILD_ID));
        self::assertNull($subject->getVisibleItemById(99));
    }

    /**
     * @group Model
     */
    public function testUpdateItemsIgnoresChildItemQty(): void
    {
        $subject = $this->createSubject();
        $data = [
            self::PARENT_ID => ['qty' => '2'],
            self::CHILD_ID => ['qty' => '50'],
        ];

        $subject->updateItems($subject->suggestItemsQty($data));

        self::assertEqualsWithDelta(2.0, $this->parent->getQty(), 0.0001);
        self::assertEqualsWithDelta(1.0, $this->child->getQty(), 0.0001);
    }

    /**
     * @group Model
     */
    public function testChildItemCannotBeRemovedOnItsOwn(): void
    {
        $subject = $this->createSubject();
        $this->quote->expects(self::never())->method('removeItem');

        $subject->updateItems([self::CHILD_ID => ['remove' => '1']]);
        $subject->updateItems([self::CHILD_ID => ['qty' => '0']]);
        $subject->removeItem(self::CHILD_ID);
    }

    /**
     * @group Model
     */
    public function testParentItemCanBeRemoved(): void
    {
        $subject = $this->createSubject();
        $this->quote->expects(self::once())->method('removeItem')->with(self::PARENT_ID);

        $subject->removeItem(self::PARENT_ID);
    }

    /**
     * @group Model
     */
    public function testUpdateItemRefusesChildItem(): void
    {
        $subject = $this->createSubject();

        $this->expectExceptionMessage('Quote item does not exist.');
        $subject->updateItem(self::CHILD_ID, ['qty' => 50]);
    }

    private function createSubject(): Subject
    {
        $this->quote = $this->getMockBuilder(Mage_Sales_Model_Quote::class)
            ->onlyMethods(['getItemById', 'removeItem'])
            ->getMock();
        // Super mode skips the stock check observer, which would load the products
        $this->quote->setIsSuperMode(true);

        // A child the parent declares no quantity for, so only the cart decides whether it changes
        $this->parent = $this->createItem(self::PARENT_ID);
        $this->child = $this->createItem(self::CHILD_ID);
        $this->child->setParentItem($this->parent)->setParentItemId(self::PARENT_ID);

        $items = [self::PARENT_ID => $this->parent, self::CHILD_ID => $this->child];
        $this->quote->method('getItemById')->willReturnCallback(fn(mixed $id) => $items[(int) $id] ?? null);

        $subject = Mage::getModel('checkout/cart');
        $subject->setQuote($this->quote);
        return $subject;
    }

    private function createItem(int $itemId): Mage_Sales_Model_Quote_Item
    {
        $item = Mage::getModel('sales/quote_item');
        $item->setQuote($this->quote);
        $item->setId($itemId)->setProductId(10 + $itemId)->setData('qty', 1)
            ->setData('product', Mage::getModel('catalog/product'));
        return $item;
    }
}
