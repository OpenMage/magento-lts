<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\CatalogRule\Model\Resource;

use PHPUnit\Framework\Attributes\Group;
use Mage_Catalog_Helper_Product_Flat;
use Mage_CatalogRule_Model_Resource_Rule as Subject;
use Mage_CatalogRule_Model_Rule;
use Mage_Core_Model_App;
use Mage_Core_Model_Factory;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogRule\Model\Resource\RuleInsertRuleDataTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Varien_Db_Adapter_Pdo_Mysql;
use Varien_Db_Select;

/**
 * The SQL insertRuleData() writes for a rule's price actions, without a database
 *
 * The adapter is real except for the connection: quoting escapes like PDO, and queries are collected instead of run.
 */
final class RuleInsertRuleDataTest extends OpenMageTest
{
    use RuleInsertRuleDataTrait;

    private const WEBSITE_ID = 1;

    private const PRODUCT_ID = 5;

    /**
     * @var list<string>
     */
    private array $queries = [];

    /**
     * @var list<array<int, array<string, mixed>>>
     */
    private array $insertedRows = [];

    private MockObject&Varien_Db_Adapter_Pdo_Mysql $adapter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->queries = [];
        $this->insertedRows = [];

        $this->adapter = $this->getMockBuilder(Varien_Db_Adapter_Pdo_Mysql::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['_connect', '_quote', 'query', 'selectsByRange', 'insertMultiple'])
            ->getMock();
        $this->adapter->method('_quote')->willReturnCallback(
            static fn($value): string => "'" . addcslashes((string) $value, "\\'\"\0\n\r\x1a") . "'",
        );
        $this->adapter->method('selectsByRange')->willReturnCallback(
            static fn(string $field, Varien_Db_Select $select): array => [$select],
        );
        $this->adapter->method('query')->willReturnCallback(function ($sql): ?object {
            $this->queries[] = (string) $sql;
            return null;
        });
        $this->adapter->method('insertMultiple')->willReturnCallback(function (string $table, array $rows): int {
            $this->insertedRows[] = $rows;
            return count($rows);
        });
    }

    /**
     * A rule whose price action is not a known code is not indexed at all, whether the flat catalog is used or not
     *
     * @param array<string, mixed> $actions
     */
    #[DataProvider('provideInvalidActions')]
    #[Group('Model')]
    public function testInsertRuleDataSkipsARuleWithAnUnknownPriceAction(array $actions, bool $isFlat): void
    {
        $rule = $this->createRule($actions);

        $this->createSubject($isFlat)->insertRuleData($rule, [self::WEBSITE_ID], [self::PRODUCT_ID => [self::WEBSITE_ID => 1]]);

        self::assertSame([], $this->queries);
        self::assertSame([], $this->insertedRows);
    }

    /**
     * The flat catalog branch writes the price actions as quoted SQL string literals
     *
     * The operator list is extended as an extension could, by a code containing quote characters, so the test
     * reaches the SQL with a value that has to be escaped.
     *
     * @param array<string, mixed> $actions
     */
    #[DataProvider('provideFlatActions')]
    #[Group('Model')]
    public function testInsertRuleDataQuotesThePriceActionsInTheFlatCatalogSql(
        array $actions,
        string $expectedAction,
        string $expectedSubAction,
    ): void {
        $rule = $this->createRule($actions, ["o'rly\\" => 'Extension action']);

        $this->createSubject(true)->insertRuleData($rule, [self::WEBSITE_ID], [self::PRODUCT_ID => [self::WEBSITE_ID => 1]]);

        self::assertCount(1, $this->queries);
        self::assertStringContainsString(
            sprintf(', %s, 10, 0, 0, %s, 0 FROM', $expectedAction, $expectedSubAction),
            $this->queries[0],
        );
    }

    /**
     * @param array<string, mixed>  $actions
     * @param array<string, string> $extraOperators
     */
    private function createRule(array $actions, array $extraOperators = []): Mage_CatalogRule_Model_Rule
    {
        $rule = $this->getMockBuilder(Mage_CatalogRule_Model_Rule::class)
            ->onlyMethods(['getProductFlatSelect', 'getActionOperators'])
            ->getMock();
        $rule->method('getProductFlatSelect')->willReturnCallback(
            fn(): Varien_Db_Select => (new Varien_Db_Select($this->adapter))->from(['p' => 'catalog_product_entity'], []),
        );
        $operators = (new Mage_CatalogRule_Model_Rule())->getActionOperators() + $extraOperators;
        $rule->method('getActionOperators')->willReturn($operators);

        $rule->setData([
            'rule_id'               => 3,
            'customer_group_ids'    => [0],
            'discount_amount'       => 10,
            'sub_discount_amount'   => 0,
            'sort_order'            => 0,
            'stop_rules_processing' => 0,
        ] + $actions);

        return $rule;
    }

    private function createSubject(bool $isFlat): Subject
    {
        $flat = $this->createMock(Mage_Catalog_Helper_Product_Flat::class);
        $flat->method('isEnabled')->willReturn($isFlat);
        $flat->method('isBuiltAllStores')->willReturn($isFlat);

        $factory = $this->createMock(Mage_Core_Model_Factory::class);
        $factory->method('getHelper')->willReturn($flat);

        $store = $this->createPartialMock(Mage_Core_Model_Store::class, ['getId', 'getWebsiteId']);
        $store->method('getId')->willReturn(1);
        $store->method('getWebsiteId')->willReturn(self::WEBSITE_ID);

        $app = $this->createMock(Mage_Core_Model_App::class);
        $app->method('getStores')->willReturn([1 => $store]);

        $subject = $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([['factory' => $factory, 'app' => $app]])
            ->onlyMethods(['_getWriteAdapter', 'getTable'])
            ->getMock();
        $subject->method('_getWriteAdapter')->willReturn($this->adapter);
        $subject->method('getTable')->willReturnCallback(static fn($name): string => str_replace('/', '_', $name));

        return $subject;
    }
}
