<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model\Resource;

use Carbon\Carbon;
use Mage;
use Mage_Paypal_Model_Resource_Webhook_Event_Collection;
use Mage_Paypal_Model_Webhook_Event as Event;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Date;
use Varien_Db_Adapter_Pdo_Mysql;

final class RetentionTest extends OpenMageTest
{
    /**
     * @group Model
     */
    public function testRetentionKeepsUnfinishedWebhookEventsLongerButNotForever(): void
    {
        $connection = $this->getConnection();
        $table = Mage::getSingleton('core/resource')->getTableName('paypal/webhook_event');
        $rows = [
            [Event::STATUS_PROCESSED, 100, true],
            [Event::STATUS_PROCESSED, 10, false],
            [Event::STATUS_FAILED, 100, false],
            [Event::STATUS_FAILED, 400, true],
            [Event::STATUS_DEFERRED, 400, true],
        ];

        $ids = [];
        $expected = [];
        try {
            foreach ($rows as [$status, $ageDays, $isExpired]) {
                $connection->insert($table, [
                    'webhook_event_id' => 'WH-RETENTION-' . bin2hex(random_bytes(6)),
                    'event_type'       => 'PAYMENT.CAPTURE.COMPLETED',
                    'status'           => $status,
                    'payload_json'     => '{}',
                    'created_at'       => $this->daysAgo($ageDays),
                ]);
                $id = (int) $connection->lastInsertId($table);
                $ids[] = $id;
                if ($isExpired) {
                    $expected[] = $id;
                }
            }

            $collection = Mage::getResourceModel('paypal/webhook_event_collection');
            self::assertInstanceOf(Mage_Paypal_Model_Resource_Webhook_Event_Collection::class, $collection);
            $expired = $collection->addRetentionFilter(90)
                ->addFieldToFilter('entity_id', ['in' => $ids])
                ->getAllIds();

            $expired = array_map(intval(...), $expired);
            sort($expired);
            self::assertSame($expected, $expired);
        } finally {
            if ($ids !== []) {
                $connection->delete($table, ['entity_id IN (?)' => $ids]);
            }
        }
    }

    /**
     * @group Model
     */
    public function testDebugRecordsPastRetentionAreDeleted(): void
    {
        $connection = $this->getConnection();
        $table = Mage::getSingleton('core/resource')->getTableName('paypal/debug');

        $connection->insert($table, ['action' => 'retention-test', 'created_at' => $this->daysAgo(100)]);
        $oldId = (int) $connection->lastInsertId($table);
        $connection->insert($table, ['action' => 'retention-test', 'created_at' => $this->daysAgo(10)]);
        $recentId = (int) $connection->lastInsertId($table);

        try {
            Mage::getResourceSingleton('paypal/debug')->deleteOlderThan(90);

            $left = $connection->fetchCol(
                $connection->select()->from($table, ['entity_id'])->where('entity_id IN (?)', [$oldId, $recentId]),
            );
            self::assertSame([$recentId], array_map(intval(...), $left));
        } finally {
            $connection->delete($table, ['entity_id IN (?)' => [$oldId, $recentId]]);
        }
    }

    private function getConnection(): Varien_Db_Adapter_Pdo_Mysql
    {
        $connection = Mage::getSingleton('core/resource')->getConnection('core_write');
        self::assertInstanceOf(Varien_Db_Adapter_Pdo_Mysql::class, $connection);

        return $connection;
    }

    private function daysAgo(int $days): string
    {
        return gmdate(Varien_Date::DATETIME_PHP_FORMAT, Carbon::now()->subDays($days)->getTimestamp());
    }
}
