<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Rule\Model;

use Mage_Core_Exception;
use Mage_SalesRule_Model_Rule as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * The rule editor prints a condition's attribute back into the page. A posted condition tree may only hold rule
 * conditions with an attribute the condition offers, whichever request key the tree is posted under, and a
 * posted serialized tree is never taken.
 */
final class LoadPostConditionTest extends OpenMageTest
{
    private const PAYLOAD = 'x" onmouseover="alert(1)';

    public function testOfferedAttributeIsLoaded(): void
    {
        $rule = (new Subject())->loadPost(['conditions' => $this->conditions('base_subtotal')]);

        $conditions = $rule->getConditions()->getConditions();
        self::assertCount(1, $conditions);
        self::assertSame('base_subtotal', $conditions[0]->getAttribute());
    }

    public function testConditionAttributeNotOfferedIsRefused(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('The condition attribute "x&quot; onmouseover=&quot;alert(1)" is not available.');

        (new Subject())->loadPost(['conditions' => $this->conditions(self::PAYLOAD)]);
    }

    public function testActionAttributeNotOfferedIsRefused(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('is not available.');

        (new Subject())->loadPost(['actions' => $this->conditions(self::PAYLOAD, 'salesrule/rule_condition_product_combine')]);
    }

    public function testMissingAttributeIsRefused(): void
    {
        $conditions = $this->conditions('base_subtotal');
        unset($conditions['1--1']['attribute']);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('is not available.');

        (new Subject())->loadPost(['conditions' => $conditions]);
    }

    public function testNodeThatIsNotAConditionIsRefused(): void
    {
        $conditions = $this->conditions('base_subtotal');
        $conditions['1--1']['type'] = 'rule/action_collection';

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('The rule condition is not valid.');

        (new Subject())->loadPost(['conditions' => $conditions]);
    }

    public function testAttributeTheRuleAlreadyHadIsKept(): void
    {
        $rule = $this->storedRule('legacy_code')->loadPost(['conditions' => $this->conditions('legacy_code')]);

        self::assertSame('legacy_code', $rule->getConditions()->getConditions()[0]->getAttribute());
    }

    public function testOtherAttributeNotOfferedIsRefusedOnAStoredRule(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('is not available.');

        $this->storedRule('legacy_code')->loadPost(['conditions' => $this->conditions('other_code')]);
    }

    public function testStoredAttributeThatIsNotAnAttributeCodeIsRefused(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('is not available.');

        $this->storedRule(self::PAYLOAD)->loadPost(['conditions' => $this->conditions(self::PAYLOAD)]);
    }

    public function testPostedSerializedTreeIsIgnored(): void
    {
        $serialized = serialize([
            'type' => 'salesrule/rule_condition_combine',
            'aggregator' => 'all',
            'value' => '1',
            'conditions' => [['type' => 'salesrule/rule_condition_address', 'attribute' => self::PAYLOAD]],
        ]);

        $rule = (new Subject())->loadPost(['conditions_serialized' => $serialized, 'actions_serialized' => $serialized]);

        self::assertFalse($rule->hasConditionsSerialized());
        self::assertFalse($rule->hasActionsSerialized());
        self::assertSame([], $rule->getConditions()->getConditions());
    }

    /**
     * A condition tree as the rule editor posts it
     *
     * @return array<int|string, array<string, string>>
     */
    private function conditions(string $attribute, string $rootType = 'salesrule/rule_condition_combine'): array
    {
        return [
            '1' => ['type' => $rootType, 'aggregator' => 'all', 'value' => '1', 'new_child' => ''],
            '1--1' => [
                'type' => 'salesrule/rule_condition_address',
                'attribute' => $attribute,
                'operator' => '==',
                'value' => '100',
            ],
        ];
    }

    private function storedRule(string $attribute): Subject
    {
        return (new Subject())->setConditionsSerialized(serialize([
            'type' => 'salesrule/rule_condition_combine',
            'attribute' => null,
            'operator' => null,
            'value' => '1',
            'is_value_processed' => null,
            'aggregator' => 'all',
            'conditions' => [[
                'type' => 'salesrule/rule_condition_address',
                'attribute' => $attribute,
                'operator' => '==',
                'value' => '100',
                'is_value_processed' => false,
            ]],
        ]));
    }
}
