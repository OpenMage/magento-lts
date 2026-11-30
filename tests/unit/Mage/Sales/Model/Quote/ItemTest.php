<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Quote;

use Mage;
use Mage_Sales_Model_Quote_Item as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Quote\ItemTrait;

/**
 * The quantity of an item inside a bundle or configurable product is declared by its parent when it
 * is added. A fixed-price bundle is priced from the declared quantity while the order item and the
 * shipment take the child item's quantity, so the child item must never hold another quantity.
 */
final class ItemTest extends OpenMageTest
{
    use ItemTrait;

    /**
     * @group Model
     */
    public function testBundleChildKeepsSelectionQty(): void
    {
        $parent = $this->createItem(10);
        $parent->addOption(['code' => 'selection_qty_7', 'value' => '1', 'product_id' => 20]);
        $parent->addOption(['code' => 'selection_qty_8', 'value' => '3', 'product_id' => 20]);
        $parent->addOption(['code' => 'product_qty_20', 'value' => '3', 'product_id' => 20]);

        // The same product in two bundle options: each child follows its own selection
        $firstChild = $this->createChild($parent, 20, ['selection_id' => '7']);
        $secondChild = $this->createChild($parent, 20, ['selection_id' => '8']);

        $firstChild->setQty(50);
        $secondChild->setQty(50);

        self::assertSame(1.0, $firstChild->getQty());
        self::assertSame(3.0, $secondChild->getQty());
        self::assertSame(1.0, $firstChild->getDeclaredChildQty());
    }

    /**
     * @group Model
     */
    public function testConfigurableChildKeepsProductQty(): void
    {
        $parent = $this->createItem(10);
        $parent->addOption(['code' => 'product_qty_20', 'value' => '1', 'product_id' => 20]);

        $child = $this->createChild($parent, 20);

        $child->setQty(50);

        self::assertSame(1.0, $child->getQty());
    }

    /**
     * A cart saved before the fix holds the raised quantity. checkData(), which runs on every item
     * when the quote items are loaded, resets it.
     *
     * @group Model
     */
    public function testRaisedChildQtyIsResetWhenItemIsChecked(): void
    {
        $parent = $this->createItem(10);
        $parent->addOption(['code' => 'selection_qty_7', 'value' => '2', 'product_id' => 20]);

        $child = $this->createChild($parent, 20, ['selection_id' => '7']);
        $child->setData('qty', 50);

        $child->setQty($child->getData('qty'));

        self::assertSame(2.0, $child->getQty());
    }

    /**
     * @group Model
     */
    public function testTopLevelItemAndUndeclaredChildTakeAnyQty(): void
    {
        $parent = $this->createItem(10);
        $parent->setQty(5);
        self::assertSame(5.0, $parent->getQty());
        self::assertNull($parent->getDeclaredChildQty());

        $child = $this->createChild($parent, 30);
        $child->setQty(4);
        self::assertSame(4.0, $child->getQty());
        self::assertNull($child->getDeclaredChildQty());
    }

    private function createItem(int $productId): Subject
    {
        /** @var Subject $item */
        $item = Mage::getModel('sales/quote_item');
        // Super mode skips the stock check observer, which would load the product
        $item->setQuote(Mage::getModel('sales/quote')->setIsSuperMode(true))->setProductId($productId);
        return $item;
    }

    /**
     * @param array<string, string> $options
     */
    private function createChild(Subject $parent, int $productId, array $options = []): Subject
    {
        $child = $this->createItem($productId);
        foreach ($options as $code => $value) {
            $child->addOption(['code' => $code, 'value' => $value, 'product_id' => $productId]);
        }

        $child->setParentItem($parent);
        return $child;
    }
}
