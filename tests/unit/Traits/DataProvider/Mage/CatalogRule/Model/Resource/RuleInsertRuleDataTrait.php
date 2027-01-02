<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogRule\Model\Resource;

use Generator;

trait RuleInsertRuleDataTrait
{
    /**
     * Price actions a rule may have been stored with before they were checked, with and without the flat catalog
     */
    public static function provideInvalidActions(): Generator
    {
        $cases = [
            'unknown action' => ['simple_action' => "by_percent',(SELECT 1)/*"],
            'empty action' => ['simple_action' => ''],
            'no action' => [],
            'unknown subproduct action' => [
                'simple_action'     => 'by_percent',
                'sub_is_enable'     => 1,
                'sub_simple_action' => "to_fixed',(SELECT 1)/*",
            ],
        ];
        foreach ($cases as $name => $actions) {
            yield $name . ', flat catalog' => [$actions, true];
            yield $name . ', no flat catalog' => [$actions, false];
        }
    }

    /**
     * Price actions and how the flat catalog SQL must write the action and the subproduct action
     */
    public static function provideFlatActions(): Generator
    {
        yield 'known action' => [['simple_action' => 'by_percent'], "'by_percent'", "''"];
        yield 'known actions' => [
            ['simple_action' => 'to_fixed', 'sub_is_enable' => 1, 'sub_simple_action' => 'by_fixed'],
            "'to_fixed'",
            "'by_fixed'",
        ];
        yield 'subproduct action disabled' => [
            ['simple_action' => 'to_fixed', 'sub_is_enable' => 0, 'sub_simple_action' => "x',(SELECT 1)/*"],
            "'to_fixed'",
            "''",
        ];
        yield 'action with quote characters' => [
            ['simple_action' => "o'rly\\", 'sub_is_enable' => 1, 'sub_simple_action' => "o'rly\\"],
            "'o\\'rly\\\\'",
            "'o\\'rly\\\\'",
        ];
    }
}
