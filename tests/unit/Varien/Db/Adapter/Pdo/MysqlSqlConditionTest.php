<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Varien\Db\Adapter\Pdo;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use PHPUnit\Framework\TestCase;
use Varien_Db_Adapter_Pdo_Mysql;
use Zend_Db_Expr;

/**
 * prepareSqlCondition() substitutes the field name and the quoted value in one pass, so neither inserted text is
 * read as the other placeholder.
 */
final class MysqlSqlConditionTest extends TestCase
{
    private Varien_Db_Adapter_Pdo_Mysql $subject;

    protected function setUp(): void
    {
        // no server connection: quote strings the way PDO::quote() does for MySQL
        $this->subject = new class ([
            'host' => 'localhost',
            'username' => 'user',
            'password' => 'password',
            'dbname' => 'test_db',
        ]) extends Varien_Db_Adapter_Pdo_Mysql {
            protected function _connect() {}

            protected function _quote($value)
            {
                if (is_int($value) || is_float($value)) {
                    return $value;
                }

                return "'" . addcslashes((string) $value, "\000\n\r\\'\"\032") . "'";
            }
        };
    }

    /**
     * @param array<string, mixed> $condition
     */
    #[Group('Varien_Db')]
    #[DataProvider('providePlaceholderInValueData')]
    public function testValueContainingFieldNamePlaceholderStaysInsideItsLiteral(
        string $fieldName,
        array $condition,
        string $expected,
    ): void {
        self::assertSame($expected, $this->subject->prepareSqlCondition($fieldName, $condition));
    }

    /**
     * @return Generator<string, array{string, array<string, mixed>, string}>
     */
    public static function providePlaceholderInValueData(): Generator
    {
        $field = "`a',1) OR 1=1) -- `";
        yield 'finset with a quote in the field name' => [
            $field,
            ['finset' => '{{fieldName}}'],
            "FIND_IN_SET('{{fieldName}}', `a',1) OR 1=1) -- `)",
        ];
        yield 'like on a field expression with quotes' => [
            "CONCAT(a, ' ', b)",
            ['like' => '%{{fieldName}}%'],
            "CONCAT(a, ' ', b) LIKE '%{{fieldName}}%'",
        ];
        yield 'eq' => [
            '`status`',
            ['eq' => '{{fieldName}}'],
            "`status` = '{{fieldName}}'",
        ];
        yield 'in' => [
            '`status`',
            ['in' => ['{{fieldName}}', 'x']],
            "`status` IN('{{fieldName}}', 'x')",
        ];
    }

    /**
     * Conditions without the placeholders in their values build the same SQL as before.
     *
     * @param array<mixed>|int|string $condition
     */
    #[Group('Varien_Db')]
    #[DataProvider('provideUnchangedConditionData')]
    public function testConditionsWithoutPlaceholdersAreUnchanged(
        string $fieldName,
        array|int|string $condition,
        string $expected,
    ): void {
        self::assertSame($expected, $this->subject->prepareSqlCondition($fieldName, $condition));
    }

    /**
     * @return Generator<string, array{string, array<mixed>|int|string, string}>
     */
    public static function provideUnchangedConditionData(): Generator
    {
        yield 'scalar' => ['`a`', 'x', "`a` = 'x'"];
        yield 'eq int' => ['`a`', ['eq' => 5], '`a` = 5'];
        yield 'neq' => ['`a`', ['neq' => "it's"], "`a` != 'it\\'s'"];
        yield 'like with question mark' => ['`a`', ['like' => 'x?y'], "`a` LIKE 'x?y'"];
        yield 'in' => ['`a`', ['in' => [1, 2]], '`a` IN(1, 2)'];
        yield 'in empty' => ['`a`', ['in' => []], '`a` IN(NULL)'];
        yield 'nin' => ['`a`', ['nin' => ['x', 'y']], "`a` NOT IN('x', 'y')"];
        yield 'null' => ['`a`', ['null' => true], '`a` IS NULL'];
        yield 'notnull' => ['`a`', ['notnull' => true], '`a` IS NOT NULL'];
        yield 'seq empty' => ['`a`', ['seq' => ''], '`a` IS NULL'];
        yield 'sneq value' => ['`a`', ['sneq' => 'x'], "`a` != 'x'"];
        yield 'from to' => ['`a`', ['from' => 1, 'to' => 9], '`a` >= 1 AND `a` <= 9'];
        yield 'finset' => ['`a`', ['finset' => '3'], "FIND_IN_SET('3', `a`)"];
        yield 'expression value' => ['`a`', ['eq' => new Zend_Db_Expr('NOW()')], '`a` = NOW()'];
        yield 'nul byte stripped' => ['`a`', ['eq' => "x\0y"], "`a` = 'xy'"];
        yield 'question mark in the field expression' => ["G(x, '?')", ['like' => 'abc'], "G(x, '?') LIKE 'abc'"];
        yield 'or conditions' => ['`a`', [['eq' => 1], ['null' => true]], '((`a` = 1) OR (`a` IS NULL))'];
    }
}
