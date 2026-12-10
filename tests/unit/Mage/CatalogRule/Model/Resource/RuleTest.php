<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\CatalogRule\Model\Resource;

use Carbon\Carbon;
use Mage;
use Mage_CatalogRule_Model_Resource_Rule as Subject;
use Mage_CatalogRule_Model_Rule;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogRule\Model\Resource\RuleTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;
use Varien_Db_Adapter_Pdo_Mysql;

/**
 * The time window insertRuleData() indexes for a rule, against the database
 *
 * A missing From or To date means no limit (0); a date that is set is stored as Mage_Core_Model_Date::gmtTimestamp()
 * gives it, the To date plus one day minus a second. Each test runs in a transaction that is rolled back. Without a
 * database connection the tests are skipped.
 */
final class RuleTest extends OpenMageTest
{
    use RuleTrait;

    private static Varien_Db_Adapter_Pdo_Mysql $adapter;

    private Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        try {
            $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
            if (!$adapter instanceof Varien_Db_Adapter_Pdo_Mysql) {
                self::markTestSkipped('Needs a MySQL database connection.');
            }

            $adapter->fetchOne('SELECT 1');
        } catch (Throwable $throwable) {
            self::markTestSkipped('Needs a database connection: ' . $throwable->getMessage());
        }

        self::$adapter = $adapter;
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::$adapter->beginTransaction();
        $this->subject = Mage::getResourceModel('catalogrule/rule');
    }

    protected function tearDown(): void
    {
        self::$adapter->rollBack();
        parent::tearDown();
    }

    /**
     * @group Model
     */
    #[DataProvider('provideRuleDates')]
    public function testInsertRuleDataIndexesTheRuleWindow(null|int|string $fromDays, null|int|string $toDays): void
    {
        $websiteId = (int) Mage::app()->getDefaultStoreView()->getWebsiteId();
        $productId = $this->createProduct();
        $fromDate = $this->getDate($fromDays);
        $toDate = $this->getDate($toDays);
        $rule = $this->createRule($fromDate, $toDate);

        $this->subject->insertRuleData($rule, [$websiteId], [$productId => [$websiteId => true]]);

        $toTime = $this->getTimestamp($toDate);
        self::assertSame(
            [[$this->getTimestamp($fromDate), $toTime === 0 ? 0 : $toTime + Subject::SECONDS_IN_DAY - 1]],
            $this->getWindows((int) $rule->getId()),
        );
    }

    private function getDate(null|int|string $days): ?string
    {
        return is_int($days) ? Carbon::now()->addDays($days)->format('Y-m-d') : $days;
    }

    /**
     * What the rule index stores for a date: 0 without one
     */
    private function getTimestamp(?string $date): int
    {
        if ($date === null || $date === '') {
            return 0;
        }

        return (int) Mage::getModel('core/date')->gmtTimestamp(Carbon::parse($date)->getTimestamp());
    }

    private function createProduct(): int
    {
        $resource = Mage::getResourceSingleton('catalog/product');
        $table = $this->subject->getTable('catalog/product');
        self::$adapter->insert($table, [
            'entity_type_id'   => (int) $resource->getTypeId(),
            'attribute_set_id' => (int) $resource->getEntityType()->getDefaultAttributeSetId(),
            'type_id'          => 'simple',
            'sku'              => uniqid('catalogrule-test-'),
        ]);

        return (int) self::$adapter->lastInsertId($table);
    }

    private function createRule(?string $fromDate, ?string $toDate): Mage_CatalogRule_Model_Rule
    {
        $table = $this->subject->getMainTable();
        self::$adapter->insert($table, [
            'name'                  => 'catalogrule test',
            'is_active'             => 1,
            'conditions_serialized' => '',
            'actions_serialized'    => '',
            'simple_action'         => 'by_percent',
            'discount_amount'       => 10,
        ]);

        return Mage::getModel('catalogrule/rule')->setData([
            'rule_id'               => (int) self::$adapter->lastInsertId($table),
            'from_date'             => $fromDate,
            'to_date'               => $toDate,
            'customer_group_ids'    => [0],
            'sort_order'            => 0,
            'simple_action'         => 'by_percent',
            'discount_amount'       => 10,
            'stop_rules_processing' => 0,
        ]);
    }

    /**
     * @return array<int, array{0: int, 1: int}>
     */
    private function getWindows(int $ruleId): array
    {
        $select = self::$adapter->select()
            ->from($this->subject->getTable('catalogrule/rule_product'), ['from_time', 'to_time'])
            ->where('rule_id = ?', $ruleId);

        return array_map(
            static fn(array $row): array => [(int) $row['from_time'], (int) $row['to_time']],
            self::$adapter->fetchAll($select),
        );
    }
}
