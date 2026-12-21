<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Api\Helper;

use Generator;
use stdClass;

trait DataTrait
{
    /**
     * @return Generator<string, array{mixed, null|array<string, string>, array<int|string, mixed>}>
     */
    public static function provideParseFiltersAcceptsData(): Generator
    {
        yield 'no filters' => [null, null, []];
        yield 'plain column' => [['status' => 'pending'], null, ['status' => 'pending']];
        yield 'mapped column' => [['order_id' => ['in' => [1, 2]]], ['order_id' => 'entity_id'], ['entity_id' => ['in' => [1, 2]]]];
        yield 'table alias' => [['main_table.created_at' => ['from' => '2026-01-01']], null, ['main_table.created_at' => ['from' => '2026-01-01']]];
        yield 'numeric key' => [['x'], null, [0 => 'x']];
        yield 'soap complex filter' => [
            self::soapFilter('complex_filter', 'created_at', (object) ['key' => 'from', 'value' => '2026-01-01']),
            null,
            ['created_at' => ['from' => '2026-01-01']],
        ];
        yield 'soap simple filter' => [self::soapFilter('filter', 'status', 'pending'), null, ['status' => 'pending']];
    }

    /**
     * @return Generator<string, array{mixed}>
     */
    public static function provideParseFiltersRefusesData(): Generator
    {
        yield 'quote and comment' => [["',1) OR 1=1) -- " => ['finset' => '{{fieldName}}']]];
        yield 'backtick' => [['a`b' => 'x']];
        yield 'space' => [['status ' => 'x']];
        yield 'trailing newline' => [["status\n" => 'x']];
        yield 'two dots' => [['a.b.c' => 'x']];
        yield 'empty key' => [['' => 'x']];
        yield 'expression' => [['IF(1,1,1)' => 'x']];
        yield 'placeholder' => [['{{fieldName}}' => 'x']];
        yield 'soap complex filter' => [self::soapFilter('complex_filter', "',1) OR 1=1) -- ", (object) ['key' => 'finset', 'value' => 'x'])];
        yield 'soap simple filter' => [self::soapFilter('filter', 'a`b', 'x')];
    }

    private static function soapFilter(string $type, string $key, mixed $value): stdClass
    {
        $filters = new stdClass();
        $filters->{$type} = [(object) ['key' => $key, 'value' => $value]];

        return $filters;
    }
}
