<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogRule\Model;

use Generator;

trait RuleTrait
{
    /**
     * Posted rule data and the result validateData() gives for it
     */
    public static function provideValidateData(): Generator
    {
        $invalidAction = 'Invalid price action.';
        $invalidSubAction = 'Invalid subproduct price action.';

        foreach (['by_percent', 'by_fixed', 'to_percent', 'to_fixed'] as $action) {
            yield $action => [['simple_action' => $action, 'sub_is_enable' => '1', 'sub_simple_action' => $action], true];
        }

        yield 'no action fields' => [[], true];
        yield 'unknown action' => [['simple_action' => 'by_half'], [$invalidAction]];
        yield 'action with SQL' => [['simple_action' => "by_percent',(SELECT 1)/*"], [$invalidAction]];
        yield 'empty action' => [['simple_action' => ''], [$invalidAction]];
        yield 'action as array' => [['simple_action' => ['by_percent']], [$invalidAction]];
        yield 'action differing in case' => [['simple_action' => 'BY_PERCENT'], [$invalidAction]];
        yield 'subproduct action disabled and empty' => [
            ['simple_action' => 'by_fixed', 'sub_is_enable' => '0', 'sub_simple_action' => ''],
            true,
        ];
        yield 'subproduct action enabled and empty' => [
            ['simple_action' => 'by_fixed', 'sub_is_enable' => '1', 'sub_simple_action' => ''],
            [$invalidSubAction],
        ];
        yield 'unknown subproduct action, enabled' => [
            ['simple_action' => 'by_fixed', 'sub_is_enable' => '1', 'sub_simple_action' => "to_fixed'/*"],
            [$invalidSubAction],
        ];
        yield 'unknown subproduct action, disabled' => [
            ['simple_action' => 'by_fixed', 'sub_is_enable' => '0', 'sub_simple_action' => "to_fixed'/*"],
            [$invalidSubAction],
        ];
        yield 'both unknown' => [
            ['simple_action' => 'x', 'sub_is_enable' => '1', 'sub_simple_action' => 'y'],
            [$invalidAction, $invalidSubAction],
        ];
    }

    /**
     * Stored rule data (null for a new rule), the data that is saved, and the error _beforeSave() throws (or null)
     */
    public static function provideBeforeSave(): Generator
    {
        $invalidAction = 'Invalid price action.';
        $invalidSubAction = 'Invalid subproduct price action.';
        $stored = ['rule_id' => 7, 'simple_action' => 'by_percent', 'sub_is_enable' => '0', 'sub_simple_action' => ''];
        $legacy = ['rule_id' => 7, 'simple_action' => "x'/*", 'sub_is_enable' => '1', 'sub_simple_action' => "y'/*"];

        yield 'new rule with a known action' => [null, ['simple_action' => 'to_fixed'], null];
        yield 'new rule with known actions' => [
            null,
            ['simple_action' => 'to_fixed', 'sub_is_enable' => '1', 'sub_simple_action' => 'by_fixed'],
            null,
        ];
        yield 'new rule without an action' => [null, [], $invalidAction];
        yield 'new rule with an unknown action' => [null, ['simple_action' => "to_fixed'/*"], $invalidAction];
        yield 'new rule with an unknown subproduct action' => [
            null,
            ['simple_action' => 'to_fixed', 'sub_is_enable' => '0', 'sub_simple_action' => "to_fixed'/*"],
            $invalidSubAction,
        ];
        yield 'new rule with the subproduct action enabled and empty' => [
            null,
            ['simple_action' => 'to_fixed', 'sub_is_enable' => '1'],
            $invalidSubAction,
        ];
        yield 'stored rule changed to an unknown action' => [$stored, ['simple_action' => 'x'], $invalidAction];
        yield 'stored rule changed to an unknown subproduct action' => [
            $stored,
            ['sub_simple_action' => 'x'],
            $invalidSubAction,
        ];
        yield 'stored rule enabling an empty subproduct action' => [$stored, ['sub_is_enable' => '1'], $invalidSubAction];
        yield 'stored rule changed to known actions' => [
            $stored,
            ['simple_action' => 'by_fixed', 'sub_is_enable' => '1', 'sub_simple_action' => 'to_percent'],
            null,
        ];
        // A rule stored with unknown actions before the check existed can still be saved, for example to disable it
        yield 'stored invalid rule, actions unchanged' => [$legacy, ['is_active' => 0], null];
        yield 'stored invalid rule, action fixed' => [$legacy, ['simple_action' => 'by_fixed'], null];
    }
}
