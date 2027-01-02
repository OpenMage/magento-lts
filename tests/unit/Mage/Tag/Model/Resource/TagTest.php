<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Tag\Model\Resource;

use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Tag_Model_Resource_Tag as Subject;
use Mage_Tag_Model_Tag;
use Magento_Db_Adapter_Pdo_Mysql;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Tag\Model\Resource\TagTrait;
use Override;
use ReflectionMethod;

/**
 * The store id of the base popularity join is quoted as an integer, so a request value never becomes SQL.
 */
final class TagTest extends OpenMageTest
{
    use TagTrait;

    #[DataProvider('provideStoreIds')]
    public function testLoadSelectQuotesStoreId(mixed $storeId, string $expectedCondition): void
    {
        $tag = new Mage_Tag_Model_Tag();
        $tag->setStoreId($storeId);
        $tag->setAddBasePopularity();

        $sql = $this->loadSelect($tag);

        self::assertStringContainsString($expectedCondition, $sql);
        self::assertStringNotContainsString('1=0', $sql);
        self::assertStringNotContainsString('SLEEP', $sql);
    }

    /**
     * @return Generator<string, array{mixed, string}>
     */
    public static function provideStoreIds(): Generator
    {
        yield 'store id' => [1, 'properties.store_id = 1'];
        yield 'numeric string' => ['2', 'properties.store_id = 2'];
        yield 'boolean condition appended' => ['1 AND 1=0', 'properties.store_id = 1'];
        yield 'subquery' => ['(SELECT SLEEP(5))', 'properties.store_id = 0'];
    }

    public function testLoadSelectWithoutStoreHasNoPopularityJoin(): void
    {
        $tag = new Mage_Tag_Model_Tag();
        $tag->setAddBasePopularity();

        self::assertStringNotContainsString('properties', $this->loadSelect($tag));
    }

    private function loadSelect(Mage_Tag_Model_Tag $tag): string
    {
        $adapter = new class extends Magento_Db_Adapter_Pdo_Mysql {
            /**
             * No connection is ever made, so none of the connection configuration is needed
             */
            public function __construct() {} // @phpstan-ignore constructor.missingParentCall

            #[Override]
            protected function _connect() {}

            /**
             * @param  mixed                               $tableName
             * @param  mixed                               $schemaName
             * @return array<string, array<string, mixed>>
             */
            #[Override]
            public function describeTable($tableName, $schemaName = null)
            {
                return ['tag_id' => ['DATA_TYPE' => 'int', 'NULLABLE' => false]];
            }

            /**
             * @param mixed $value
             * @param mixed $type
             */
            #[Override]
            public function quote($value, $type = null): string
            {
                return is_int($value) ? (string) $value : "'" . addslashes((string) $value) . "'";
            }
        };

        $subject = $this->getMockBuilder(Subject::class)->onlyMethods(['_getReadAdapter', 'getTable'])->getMock();
        $subject->method('_getReadAdapter')->willReturn($adapter);
        $subject->method('getTable')->willReturnCallback(static fn(string $entity): string => str_replace('/', '_', $entity));

        return (string) (new ReflectionMethod($subject, '_getLoadSelect'))->invoke($subject, 'tag_id', 5, $tag);
    }
}
