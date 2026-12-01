<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\SalesRule\Model;

use Generator;
use Mage_Core_Model_Store;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_SalesRule_Model_Rule;
use Mage_SalesRule_Model_Validator as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\SalesRule\Model\ValidatorTrait;
use ReflectionProperty;

final class ValidatorTest extends OpenMageTest
{
    use ValidatorTrait;

    private const RULE_ID = 5;

    /**
     * A whole-cart fixed discount applied to shipping is granted once per quote, not once per
     * multishipping address.
     *
     * @dataProvider provideCartFixedShippingData
     * @param list<int>         $addressIds  addresses in collect order
     * @param null|int          $usedByItems address whose items already took the rule
     * @param array<int, float> $expected    shipping discount per address id
     * @group Model
     */
    public function testCartFixedShippingDiscount(bool $isMultiShipping, array $addressIds, ?int $usedByItems, array $expected): void
    {
        $subject = $this->createPartialMock(Subject::class, ['_canProcessRule', '_maintainAddressCouponCode', '_addDiscountDescription']);
        $subject->method('_canProcessRule')->willReturn(true);
        $subject->method('_maintainAddressCouponCode')->willReturnSelf();
        $subject->method('_addDiscountDescription')->willReturnSelf();

        $rule = new Mage_SalesRule_Model_Rule();
        $rule->setIdFieldName('rule_id')
            ->setId(self::RULE_ID)
            ->setRuleId(self::RULE_ID)
            ->setSimpleAction(Mage_SalesRule_Model_Rule::CART_FIXED_ACTION)
            ->setDiscountAmount(50)
            ->setApplyToShipping(1);
        $subject->setWebsiteId(1)->setCustomerGroupId(1)->setCouponCode('');
        (new ReflectionProperty($subject, '_rules'))->setValue($subject, ['1_1_' => [$rule]]);

        if ($usedByItems !== null) {
            $subject->setCartFixedRuleUsedForAddress(self::RULE_ID, $usedByItems);
        }

        $store = $this->createPartialMock(Mage_Core_Model_Store::class, ['convertPrice', 'roundPrice']);
        $store->method('convertPrice')->willReturnArgument(0);
        $store->method('roundPrice')->willReturnCallback(static fn($price): float => round((float) $price, 2));

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getStore']);
        $quote->method('getStore')->willReturn($store);
        $quote->setIdFieldName('entity_id')->setIsMultiShipping($isMultiShipping);

        $actual = [];
        foreach ($addressIds as $addressId) {
            $address = new Mage_Sales_Model_Quote_Address();
            $address->setIdFieldName('address_id')
                ->setId($addressId)
                ->setQuote($quote)
                ->setCartFixedRules([])
                ->setShippingAmount(20)
                ->setBaseShippingAmount(20)
                ->setShippingDiscountAmount(0)
                ->setBaseShippingDiscountAmount(0);

            $subject->processShippingAmount($address);
            $actual[$addressId] = (float) $address->getBaseShippingDiscountAmount();
        }

        self::assertSame($expected, $actual);
    }

    /**
     * @return Generator<string, array<mixed>>
     */
    public static function provideCartFixedShippingData(): Generator
    {
        yield 'single address' => [false, [1], null, [1 => 20.0]];
        yield 'multishipping: first address only' => [true, [1, 2, 3], null, [1 => 20.0, 2 => 0.0, 3 => 0.0]];
        yield 'multishipping: address whose items took the rule' => [true, [1, 2, 3], 2, [1 => 0.0, 2 => 20.0, 3 => 0.0]];
    }
}
