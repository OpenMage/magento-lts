<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Index\Model;

use Override;
use Mage;
use Mage_Core_Exception;
use Mage_Index_Model_Event;
use Mage_Index_Model_Process as Subject;
use Mage_Index_Model_Resource_Event_Collection;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Db_Adapter_Pdo_Mysql;

final class ProcessTest extends OpenMageTest
{
    public const INDEXER_MODEL_IS_NOT_DEFINED = 'Indexer model is not defined.';

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('index/process');
    }

    /**
     * @group Model
     */
    public function testReindexEverything(): void
    {
        self::$subject->setIndexerCode('html');

        try {
            self::assertInstanceOf(Subject::class, self::$subject->reindexEverything());
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame(self::INDEXER_MODEL_IS_NOT_DEFINED, $mageCoreException->getMessage());
        }
    }

    /**
     * @group Model
     */
    public function testDisableIndexerKeys(): void
    {
        self::$subject->setIndexerCode('html');

        try {
            self::assertInstanceOf(Subject::class, self::$subject->disableIndexerKeys());
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame(self::INDEXER_MODEL_IS_NOT_DEFINED, $mageCoreException->getMessage());
        }

    }

    /**
     * @group Model
     */
    public function testEnableIndexerKeys(): void
    {
        self::$subject->setIndexerCode('html');

        try {
            self::assertInstanceOf(Subject::class, self::$subject->enableIndexerKeys());
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame(self::INDEXER_MODEL_IS_NOT_DEFINED, $mageCoreException->getMessage());
        }
    }

    /**
     * @group Model
     */
    public function testGetUnprocessedEventsCollection(): void
    {
        self::$subject->setIndexerCode('html');
        self::assertInstanceOf(Mage_Index_Model_Resource_Event_Collection::class, self::$subject->getUnprocessedEventsCollection());
    }

    public function testPendingEventProbeAgreesWithTheList(): void
    {
        $resource = Mage::getResourceSingleton('index/event');
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        self::assertInstanceOf(Varien_Db_Adapter_Pdo_Mysql::class, $adapter);
        $process = Mage::getSingleton('index/indexer')->getProcessByCode('catalog_product_price');
        self::assertInstanceOf(Subject::class, $process);
        $table = $resource->getTable('index/process_event');
        $adapter->beginTransaction();
        try {
            $adapter->delete($table, ['process_id = ?' => $process->getId()]);
            self::assertFalse($resource->hasUnprocessedEvents($process));
            foreach ([Subject::EVENT_STATUS_DONE, Subject::EVENT_STATUS_ERROR, Subject::EVENT_STATUS_NEW] as $status) {
                $adapter->insert($resource->getMainTable(), [
                    'type'       => 'save',
                    'entity'     => 'probe',
                    'created_at' => '2025-01-01 00:00:00',
                ]);
                $adapter->insert($table, [
                    'process_id' => $process->getId(),
                    'event_id'   => $adapter->lastInsertId($resource->getMainTable()),
                    'status'     => $status,
                ]);

                self::assertSame($status === Subject::EVENT_STATUS_NEW, $resource->hasUnprocessedEvents($process));
            }

            self::assertCount(1, $resource->getUnprocessedEvents($process));
            $collection = $process->getUnprocessedEventsCollection();
            self::assertSame(1, $collection->getSize());
            self::assertNotTrue($collection->isLoaded());
            self::assertInstanceOf(Mage_Index_Model_Event::class, $collection->fetchItem());
            self::assertFalse($collection->fetchItem());
        } finally {
            $adapter->rollBack();
        }
    }
}
