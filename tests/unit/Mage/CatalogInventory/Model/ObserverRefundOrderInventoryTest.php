<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\CatalogInventory\Model;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_CatalogInventory_Model_Stock;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Order_Creditmemo;
use Mage_Sales_Model_Order_Creditmemo_Item;
use Mage_Sales_Model_Order_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;

/**
 * Credit memo items go back to stock once, in the save that creates the credit memo, not on every later save
 */
final class ObserverRefundOrderInventoryTest extends OpenMageTest
{
    private const STOCK_SINGLETON = '_singleton/cataloginventory/stock';

    protected function tearDown(): void
    {
        Mage::unregister(self::STOCK_SINGLETON);
        parent::tearDown();
    }

    #[Group('Model')]
    public function testItemsReturnToStockOnlyWhenTheCreditmemoIsCreated(): void
    {
        $stock = $this->createPartialMock(Mage_CatalogInventory_Model_Stock::class, ['revertProductsSale']);
        $stock->expects(self::once())->method('revertProductsSale')
            ->with([5 => ['qty' => 2, 'item' => null]])
            ->willReturnSelf();
        Mage::unregister(self::STOCK_SINGLETON);
        Mage::register(self::STOCK_SINGLETON, $stock);

        $item = new Mage_Sales_Model_Order_Creditmemo_Item();
        $item->setOrderItem(new Mage_Sales_Model_Order_Item());
        $item->setProductId(5)->setData('qty', 2)->setBackToStock(true);

        $order = new Mage_Sales_Model_Order();
        $order->setId(1);

        $subject = $this->getMockBuilder(Mage_Sales_Model_Order_Creditmemo::class)->onlyMethods(['getAllItems'])->getMock();
        $subject->method('getAllItems')->willReturn([$item]);
        $subject->setOrder($order);

        // the save that creates the credit memo: the resource model inserts it between the two hooks
        $this->save($subject, 7);
        self::assertFalse($subject->isCreatedInCurrentSave());

        // later saves of the same credit memo, e.g. when it is canceled or commented
        $this->save($subject, 7);
        $this->save($subject, 7);
    }

    private function save(Mage_Sales_Model_Order_Creditmemo $subject, int $id): void
    {
        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
        $subject->setId($id);
        $subject->isObjectNew(false);
        (new ReflectionMethod($subject, '_afterSave'))->invoke($subject);
    }
}
