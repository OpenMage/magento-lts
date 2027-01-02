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
use Mage_Catalog_Model_Resource_Product_Indexer_Price;
use Mage_CatalogInventory_Model_Observer as Subject;
use Mage_CatalogInventory_Model_Resource_Stock;
use Mage_CatalogInventory_Model_Stock;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use PDOException;
use PHPUnit\Framework\MockObject\MockObject;
use RuntimeException;
use Varien_Db_Adapter_Pdo_Mysql;
use Varien_Event;
use Varien_Event_Observer;
use Varien_Object;
use Zend_Db_Statement_Exception;

/**
 * The stock that an order takes is given back once when placing the order fails, and only while it is taken
 */
final class ObserverQuoteInventoryTest extends OpenMageTest
{
    private const STOCK_SINGLETON = '_singleton/cataloginventory/stock';

    private const STOCK_RESOURCE_SINGLETON = '_resource_singleton/cataloginventory/stock';

    private const PRICE_INDEXER_SINGLETON = '_resource_singleton/catalog/product_indexer_price';

    private MockObject&Varien_Db_Adapter_Pdo_Mysql $adapter;

    private int $reverts = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // the MySQL adapter without a server: it keeps the transaction level and handles failed queries as it does
        $this->adapter = $this->getMockBuilder(Varien_Db_Adapter_Pdo_Mysql::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['_connect', '_beginTransaction', '_commit', '_rollBack', 'prepare'])
            ->getMock();
        $this->adapter->setProfiler(false);

        // the stock that the order takes, in a nested transaction as Mage_CatalogInventory_Model_Stock does
        $adapter = $this->adapter;
        $stock = $this->createPartialMock(Mage_CatalogInventory_Model_Stock::class, ['registerProductsSale', 'revertProductsSale']);
        $stock->method('registerProductsSale')->willReturnCallback(static function () use ($adapter): array {
            $adapter->beginTransaction();
            $adapter->commit();
            return [];
        });
        $stock->method('revertProductsSale')->willReturnCallback(function () use ($stock) {
            ++$this->reverts;
            return $stock;
        });
        Mage::unregister(self::STOCK_SINGLETON);
        Mage::register(self::STOCK_SINGLETON, $stock);
    }

    protected function tearDown(): void
    {
        // the adapter refuses to be destroyed with a transaction open
        while ($this->adapter->getTransactionLevel() > 0) {
            $this->adapter->rollBack();
        }

        Mage::unregister(self::STOCK_SINGLETON);
        Mage::unregister(self::STOCK_RESOURCE_SINGLETON);
        Mage::unregister(self::PRICE_INDEXER_SINGLETON);
        parent::tearDown();
    }

    /**
     * A deadlock makes MySQL roll back the whole transaction of an order edit, with the stock that the new order
     * took: there is nothing to give back.
     */
    #[Group('Model')]
    public function testNothingIsRevertedWhenADeadlockRolledBackTheSubtraction(): void
    {
        $subject = $this->createSubject();
        $event = $this->createEvent();

        $this->adapter->beginTransaction(); // the order edit
        $subject->subtractQuoteInventory($event);
        $this->adapter->beginTransaction(); // the order's save
        $this->deadlock();
        $subject->revertQuoteInventory($event);

        self::assertSame(0, $this->reverts);
        self::assertFalse($event->getEvent()->getQuote()->getInventoryProcessed());
    }

    /**
     * A failure that leaves the transaction open, such as a declined payment, gives the stock back in it.
     */
    #[Group('Model')]
    public function testTheSubtractionIsRevertedInsideTheOpenTransaction(): void
    {
        $subject = $this->createSubject();
        $event = $this->createEvent();

        $this->adapter->beginTransaction(); // the order edit
        $subject->subtractQuoteInventory($event);
        $this->adapter->beginTransaction(); // the order's save
        $this->adapter->rollBack();

        $subject->revertQuoteInventory($event);

        self::assertSame(1, $this->reverts);
        self::assertFalse($event->getEvent()->getQuote()->getInventoryProcessed());
    }

    /**
     * Without a transaction around the order (the storefront checkout), the subtraction is committed before the
     * order is saved: a deadlock in the order's save rolls back only the order, and the stock is given back.
     */
    #[Group('Model')]
    public function testACommittedSubtractionIsRevertedAfterADeadlock(): void
    {
        $subject = $this->createSubject();
        $event = $this->createEvent();

        $subject->subtractQuoteInventory($event);
        $this->adapter->beginTransaction(); // the order's save
        $this->deadlock();
        $subject->revertQuoteInventory($event);

        self::assertSame(1, $this->reverts);
    }

    /**
     * An order placed inside a transaction is reindexed after the commit, and a failing reindex does not throw.
     */
    #[Group('Model')]
    public function testTheReindexWaitsForTheCommitAndCannotFailTheOrder(): void
    {
        $callbacks = [];
        $stockResource = $this->createPartialMock(Mage_CatalogInventory_Model_Resource_Stock::class, ['addCommitCallback']);
        $stockResource->method('addCommitCallback')->willReturnCallback(static function (callable $callback) use (&$callbacks, $stockResource) {
            $callbacks[] = $callback;
            return $stockResource;
        });
        Mage::unregister(self::STOCK_RESOURCE_SINGLETON);
        Mage::register(self::STOCK_RESOURCE_SINGLETON, $stockResource);

        $priceIndexer = $this->createPartialMock(Mage_Catalog_Model_Resource_Product_Indexer_Price::class, ['reindexProductIds']);
        $priceIndexer->expects(self::once())->method('reindexProductIds')->willThrowException(new RuntimeException('index locked'));
        Mage::unregister(self::PRICE_INDEXER_SINGLETON);
        Mage::register(self::PRICE_INDEXER_SINGLETON, $priceIndexer);

        $subject = $this->createSubject(['reindexStockOfProducts']);
        $subject->expects(self::once())->method('reindexStockOfProducts')->with([5 => 5]);

        $this->adapter->beginTransaction(); // the order edit
        $subject->reindexQuoteInventory($this->createEvent([5]));
        self::assertCount(1, $callbacks, 'The reindex waits for the commit.');

        $callbacks[0]();
    }

    /**
     * Without a transaction around the order, the stock is reindexed at once, as before.
     */
    #[Group('Model')]
    public function testTheReindexRunsAtOnceWithoutATransaction(): void
    {
        $priceIndexer = $this->createPartialMock(Mage_Catalog_Model_Resource_Product_Indexer_Price::class, ['reindexProductIds']);
        $priceIndexer->expects(self::once())->method('reindexProductIds')->with([]);
        Mage::unregister(self::PRICE_INDEXER_SINGLETON);
        Mage::register(self::PRICE_INDEXER_SINGLETON, $priceIndexer);

        $subject = $this->createSubject(['reindexStockOfProducts']);
        $subject->expects(self::once())->method('reindexStockOfProducts')->with([5 => 5]);

        $subject->reindexQuoteInventory($this->createEvent([5]));
    }

    /**
     * A statement of the open transaction that MySQL refuses with a deadlock
     */
    private function deadlock(): void
    {
        $deadlock = new PDOException('Deadlock found when trying to get lock; try restarting transaction');
        $deadlock->errorInfo = ['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction'];
        $this->adapter->method('prepare')->willThrowException($deadlock);

        try {
            $this->adapter->query('UPDATE sales_flat_order SET state = ?', ['new']);
            self::fail('The deadlock was not reported.');
        } catch (Zend_Db_Statement_Exception) {
            self::assertSame(0, $this->adapter->getTransactionLevel(), 'MySQL rolled back the whole transaction.');
        }
    }

    /**
     * @param  list<string>       $methods
     * @return MockObject&Subject
     */
    private function createSubject(array $methods = []): Subject
    {
        $subject = $this->createPartialMock(Subject::class, ['getStockTransactionLevel', ...$methods]);
        $adapter = $this->adapter;
        $subject->method('getStockTransactionLevel')->willReturnCallback(static fn(): int => $adapter->getTransactionLevel());

        return $subject;
    }

    /**
     * The event of a quote whose items are of these products
     *
     * @param list<int> $productIds
     */
    private function createEvent(array $productIds = []): Varien_Event_Observer
    {
        $items = [];
        foreach ($productIds as $productId) {
            $items[] = new Varien_Object(['product_id' => $productId]);
        }

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getAllItems']);
        $quote->method('getAllItems')->willReturn($items);

        $observer = new Varien_Event_Observer();
        $observer->setEvent(new Varien_Event(['quote' => $quote]));

        return $observer;
    }
}
