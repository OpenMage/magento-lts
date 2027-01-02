<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\SalesRule\Model\Quote;

use Generator;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Store;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Address_Rate_Exception;
use Mage_Sales_Model_Quote_Item;
use Mage_Sales_Model_Service_Quote;
use Mage_SalesRule_Model_Rule;
use Mage_SalesRule_Model_Rule_Condition_Product_Combine;
use Mage_SalesRule_Model_Validator;
use Mage_Tax_Model_Calculation;
use Mage_Weee_Helper_Data;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use ReflectionProperty;
use Varien_Object;

#[Group('Model')]
final class CartAmountsTest extends OpenMageTest
{
    private Mage_Core_Model_Store $store;
    private Mage_SalesRule_Model_Validator $validator;

    /** @var array<string, mixed> */
    private array $singletons = [];

    /** @var array<string, string> */
    private array $settings = [];

    #[Override]
    protected function setUp(): void
    {
        $store = Mage::app()->getDefaultStoreView();
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $this->store = $store;
        foreach ([
            'carriers/flatrate/active' => '1',
            'carriers/flatrate/type' => 'O',
            'carriers/flatrate/price' => '15',
            'carriers/freeshipping/active' => '0',
            'carriers/freeshipping/free_shipping_subtotal' => '9999',
            'tax/classes/shipping_tax_class' => '2',
            'tax/calculation/based_on' => 'shipping',
            'tax/calculation/price_includes_tax' => '0',
            'tax/calculation/shipping_includes_tax' => '0',
            'tax/calculation/discount_tax' => '0',
            'tax/calculation/apply_after_discount' => '1',
            'tax/weee/enable' => '0',
            'tax/weee/include_in_subtotal' => '0',
        ] as $path => $value) {
            $this->settings[$path] = (string) $this->store->getConfig($path);
            $this->store->setConfig($path, $value);
        }
        $this->validator = new Mage_SalesRule_Model_Validator();
        foreach ([
            '_singleton/salesrule/validator',
            '_singleton/sales/quote_address_total_collector',
            '_singleton/sales/quote_address_total_nominal_collector',
            '_singleton/tax/calculation',
            '_singleton/tax/config',
            '_helper/tax',
            '_helper/weee',
        ] as $key) {
            $this->singletons[$key] = Mage::registry($key);
            Mage::unregister($key);
        }
        Mage::register('_singleton/salesrule/validator', $this->validator);

        // Keep the tax and shipping collectors intact, replacing just the installation's rate lookup.
        $calculator = $this->getMockBuilder(Mage_Tax_Model_Calculation::class)
            ->onlyMethods(['getRate', 'getAppliedRates'])->getMock();
        $rate = static fn(Varien_Object $request): float => $request->getPostcode() === '97201' ? 0.0 : 8.25;
        $calculator->method('getRate')->willReturnCallback($rate);
        $calculator->method('getAppliedRates')->willReturnCallback(
            static fn(Varien_Object $request): array => $rate($request) === 0.0
                ? []
                : [['id' => 'CA', 'percent' => $rate($request), 'rates' => []]],
        );
        Mage::register('_singleton/tax/calculation', $calculator);
    }

    #[Override]
    protected function tearDown(): void
    {
        foreach ($this->settings as $path => $value) {
            $this->store->setConfig($path, $value);
        }
        foreach ($this->singletons as $key => $previous) {
            Mage::unregister($key);
            if ($previous !== null) {
                Mage::register($key, $previous);
            }
        }
    }

    /**
     * At 8.25% tax, a 100 item plus 15 taxable shipping gives
     * three different thresholds. Charging zero for delivery must leave the threshold intact.
     */
    #[DataProvider('provideAmounts')]
    public function testThresholdBeforeCartPromotions(string $attribute, string $threshold, ?int $addressId): void
    {
        $address = $this->createCart($addressId);
        $rule = $this->createRule($attribute, $threshold);
        $this->setRules($rule);

        $this->collect($address);
        self::assertEquals(-10, $address->getBaseDiscountAmount());
        self::assertTrue((bool) $address->getFreeShipping());
        self::assertEquals(0, $address->getBaseShippingAmount());
        self::assertEquals(0, $address->getBaseShippingTaxAmount());
        self::assertEquals(97.43, $address->getBaseGrandTotal());

        $this->collect($address);
        self::assertEquals(-10, $address->getBaseDiscountAmount());
        self::assertEquals(0, $address->getBaseShippingAmount());

        $address->getQuote()->getAllItems()[0]->setCustomPrice(99.99)->setOriginalCustomPrice(99.99);
        $this->collect($address);
        self::assertEquals(0, $address->getBaseDiscountAmount());
        self::assertFalse((bool) $address->getFreeShipping());
        self::assertEquals(15, $address->getBaseShippingAmount());
        self::assertEquals(124.48, $address->getBaseGrandTotal());
    }

    /** @return Generator<string, array{string, string, ?int}> */
    public static function provideAmounts(): Generator
    {
        foreach (['saved' => 7, 'new' => null] as $label => $id) {
            yield "$label subtotal" => ['base_subtotal_incl_tax', '108.25', $id];
            yield "$label total excluding tax" => ['base_cart_total_excl_tax', '115.00', $id];
            yield "$label total including tax" => ['base_cart_total_incl_tax', '124.49', $id];
        }
    }

    public function testShippingMethodChangesOnTheSameAddress(): void
    {
        $address = $this->createCart(7);
        $rule = $this->createRule('base_cart_total_incl_tax', '110.00');
        $rule->setSimpleFreeShipping(0);
        $this->setRules($rule);

        $address->setShippingMethod('');
        $this->collect($address);
        self::assertEquals(0, $address->getBaseDiscountAmount());

        $address->setShippingMethod('flatrate_flatrate');
        $this->collect($address);
        self::assertEquals(-10, $address->getBaseDiscountAmount());
        self::assertEquals(15, $address->getBaseShippingAmount());

        $address->setShippingMethod('');
        $this->collect($address);
        self::assertEquals(0, $address->getBaseDiscountAmount());
    }

    public function testFixedProductTaxDoesNotReplaceTheMerchandiseSubtotal(): void
    {
        $this->store->setConfig('tax/weee/enable', '1')->setConfig('tax/weee/include_in_subtotal', '1');
        $weee = $this->createPartialMock(Mage_Weee_Helper_Data::class, ['getProductWeeeAttributes']);
        $weee->method('getProductWeeeAttributes')->willReturn([
            new Varien_Object(['amount' => 5, 'name' => 'Fee', 'code' => 'fee']),
        ]);
        Mage::register('_helper/weee', $weee);

        $address = $this->createCart(null);
        $rule = $this->createRule('base_subtotal_incl_tax', '108.25');
        $rule->getConditions()->getConditions()[0]->setOperator('==');
        $this->setRules($rule);
        $this->collect($address);
        self::assertEquals(105, $address->getBaseSubtotal());
        self::assertSame('1', $address->getAppliedRuleIds());
        self::assertTrue((bool) $address->getFreeShipping());
    }

    public function testRemovingTheCouponRestoresTheDeliveryCharge(): void
    {
        $address = $this->createCart(7);
        $quote = $address->getQuote();
        $key = $this->store->getWebsiteId() . '_0_';
        $rule = $this->createRule('base_cart_total_incl_tax', '120');
        (new ReflectionProperty($this->validator, '_rules'))->setValue($this->validator, [
            $key . 'OFFER' => [$rule],
            $key => [],
        ]);
        $quote->setCouponCode('OFFER');
        $this->collect($address);
        self::assertEquals(0, $address->getBaseShippingAmount());

        $quote->setCouponCode('');
        $this->collect($address);
        self::assertEquals(15, $address->getBaseShippingAmount());
        self::assertEquals(0, $address->getBaseDiscountAmount());
    }

    public function testStopProcessingAlsoStopsFreeShipping(): void
    {
        $address = $this->createCart(7);
        $first = $this->createRule('base_cart_total_excl_tax', '115');
        $first->setSimpleFreeShipping(0)->setStopRulesProcessing(1);
        $second = $this->createRule('base_subtotal', '50');
        $second->setId(2)->setDiscountAmount(5);
        $this->setRules($first, $second);

        $this->collect($address);
        self::assertEquals(-10, $address->getBaseDiscountAmount());
        self::assertEquals(15, $address->getBaseShippingAmount());
        self::assertSame('1', $address->getAppliedRuleIds());
    }

    public function testItemFreeShippingUsesTheFullDeliveryChargeForItsThreshold(): void
    {
        $this->store->setConfig('carriers/flatrate/type', 'I');
        $address = $this->createCart(7);
        $quote = $address->getQuote();
        $first = $quote->getAllItems()[0];
        $second = clone $first;
        $second->setQuote($quote)->setId(2);
        $first->setData('qty', 2);
        $quote->setItemsCollection([$first, $second]);

        $rule = $this->createRule('base_cart_total_excl_tax', '345');
        $rule->setSimpleFreeShipping(Mage_SalesRule_Model_Rule::FREE_SHIPPING_ITEM);
        $actions = $rule->getActions();
        self::assertInstanceOf(Mage_SalesRule_Model_Rule_Condition_Product_Combine::class, $actions);
        $actions->addCondition(Mage::getModel('salesrule/rule_condition_product')
            ->setAttribute('quote_item_qty')->setOperator('>=')->setValue('2'));
        $this->setRules($rule);

        $this->collect($address);
        self::assertEquals(15, $address->getBaseShippingAmount());
        self::assertFalse((bool) $address->getFreeShipping());
        $this->collect($address);
        self::assertEquals(15, $address->getBaseShippingAmount());

        $first->setData('qty', 1);
        $this->collect($address);
        self::assertEquals(30, $address->getBaseShippingAmount());
        self::assertEquals(0, $address->getBaseDiscountAmount());
    }

    public function testExistingRuleKeepsItsOriginalSubtotalWhenCatalogPricesIncludeTax(): void
    {
        $this->store->setConfig('tax/calculation/price_includes_tax', '1');
        $address = $this->createCart(7);
        $existing = $this->createRule('base_subtotal', '99.00');
        $new = $this->createRule('base_cart_total_excl_tax', '200');
        $new->setId(2);
        $this->setRules($existing, $new);

        $this->collect($address);
        self::assertLessThan(99, $address->getBaseSubtotal());
        self::assertSame('1', $address->getAppliedRuleIds());
        self::assertEquals(0, $address->getBaseShippingAmount());
    }

    public function testANestedConditionFollowsTheTaxDestination(): void
    {
        $address = $this->createCart(7);
        $rule = $this->createRule('base_subtotal_incl_tax', '105');
        $group = $rule->getConditions();
        $rule->setConditions($rule->getConditionsInstance()->setPrefix('conditions')->addCondition($group));
        $this->setRules($rule);
        $this->collect($address);
        self::assertEquals(-10, $address->getBaseDiscountAmount());

        $address->setPostcode('97201');
        $this->collect($address);
        self::assertEquals(0, $address->getBaseDiscountAmount());
        self::assertEquals(15, $address->getBaseShippingAmount());
    }

    /** @return Generator<string, array{string, bool}> */
    public static function provideDeliveryRules(): Generator
    {
        yield 'existing rule alone' => ['base_subtotal', false];
        yield 'existing rule with an unrelated new rule' => ['base_subtotal', true];
        yield 'gross merchandise' => ['base_subtotal_incl_tax', false];
        yield 'net cart' => ['base_cart_total_excl_tax', false];
        yield 'gross cart' => ['base_cart_total_incl_tax', false];
    }

    #[DataProvider('provideDeliveryRules')]
    public function testSelectedPromotionalMethodSurvivesOrderRevalidation(string $attribute, bool $addRule): void
    {
        $rule = $this->createRule($attribute, '99');
        if ($addRule) {
            $other = $this->createRule('base_cart_total_incl_tax', '9999');
            $other->setId(2)->setSimpleFreeShipping(0);
            $this->setRules($rule, $other);
        } else {
            $this->setRules($rule);
        }

        $address = $this->selectPromotionalMethod();
        (new Mage_Sales_Model_Service_Quote($address->getQuote()))->revalidateShippingRates();

        self::assertSame('freeshipping_freeshipping', $address->getShippingMethod());
        self::assertNotFalse($address->getSelectableShippingRateByCode('freeshipping_freeshipping'));
        self::assertEquals(0, $address->getBaseShippingAmount());
    }

    public function testFallingBelowTheThresholdRemovesThePromotionalMethod(): void
    {
        $this->setRules($this->createRule('base_subtotal_incl_tax', '105'));
        $address = $this->selectPromotionalMethod();
        $address->setPostcode('97201');
        $this->collect($address);

        self::assertSame('', $address->getShippingMethod());
        self::assertFalse($address->getSelectableShippingRateByCode('freeshipping_freeshipping'));
        self::assertEquals(0, $address->getBaseDiscountAmount());
    }

    public function testPromotionalMethodDoesNotInheritThePreviousMethodsCharge(): void
    {
        $this->store->setConfig('carriers/freeshipping/active', '1');
        $this->setRules($this->createRule('base_cart_total_excl_tax', '115'));
        $address = $this->createCart(7);
        $this->collect($address);
        self::assertNotFalse($address->getSelectableShippingRateByCode('freeshipping_freeshipping'));

        $address->setShippingMethod('freeshipping_freeshipping');
        $this->collect($address);
        self::assertSame('', $address->getShippingMethod());
        self::assertFalse($address->getSelectableShippingRateByCode('freeshipping_freeshipping'));
        self::assertEquals(0, $address->getBaseDiscountAmount());
    }

    public function testOrderRevalidationStillRejectsADisabledCarrier(): void
    {
        $this->setRules($this->createRule('base_subtotal_incl_tax', '105'));
        $address = $this->selectPromotionalMethod();
        $this->store->setConfig('carriers/freeshipping/active', '0');
        $this->expectException(Mage_Sales_Model_Quote_Address_Rate_Exception::class);
        (new Mage_Sales_Model_Service_Quote($address->getQuote()))->revalidateShippingRates();
    }

    public function testNewAmountAndSelectedShippingMethodInOneRule(): void
    {
        $free = $this->createRule('base_subtotal_incl_tax', '105');
        $free->setDiscountAmount(0);
        $discount = $this->createRule('base_subtotal_incl_tax', '105');
        $discount->setId(2)->setSimpleFreeShipping(0);
        $discount->getConditions()->addCondition(
            Mage::getModel('salesrule/rule_condition_address')
                ->setAttribute('shipping_method')->setOperator('==')->setValue('freeshipping_freeshipping'),
        );
        $this->setRules($free, $discount);

        $address = $this->selectPromotionalMethod();
        self::assertEquals(0, $address->getBaseDiscountAmount());
        $this->collect($address);
        self::assertEquals(-10, $address->getBaseDiscountAmount());
    }

    private function selectPromotionalMethod(): Mage_Sales_Model_Quote_Address
    {
        $this->store->setConfig('carriers/freeshipping/active', '1');
        $address = $this->createCart(null);
        $address->getQuote()->setIsSuperMode(false);
        $address->setShippingMethod('');
        $this->collect($address);
        self::assertNotFalse($address->getSelectableShippingRateByCode('freeshipping_freeshipping'));
        $address->setShippingMethod('freeshipping_freeshipping');
        return $address;
    }

    /** @return Generator<string, array{string, string, string, ?int}> */
    public static function provideCombinedAmounts(): Generator
    {
        foreach (['net' => '0', 'gross' => '1'] as $label => $includeTax) {
            foreach (['saved' => 7, 'new' => null] as $state => $addressId) {
                foreach (['base_subtotal', 'quote_item_price', 'quote_item_row_total'] as $original) {
                    foreach (['base_subtotal_incl_tax', 'base_cart_total_excl_tax', 'base_cart_total_incl_tax'] as $added) {
                        yield "$label $state $original + $added" => [$original, $added, $includeTax, $addressId];
                    }
                }
            }
        }
    }

    #[DataProvider('provideCombinedAmounts')]
    public function testAnExtraSatisfiedConditionPreservesTheExistingPriceCheck(
        string $original,
        string $added,
        string $includeTax,
        ?int $addressId,
    ): void {
        $this->store->setConfig('tax/calculation/price_includes_tax', $includeTax);
        $address = $this->createCart($addressId);
        $address->getQuote()->setIsSuperMode(false);
        $first = $this->createRule('base_subtotal', '99.00');
        $first->setSimpleFreeShipping(0);
        $second = $this->createRule($added, '0.01');
        $second->setId(2)->setSimpleFreeShipping(0);

        $tree = $first->getConditions()->asArray();
        if ($original !== 'base_subtotal') {
            $tree['conditions'] = [[
                'type' => 'salesrule/rule_condition_product_found',
                'aggregator' => 'all',
                'value' => '1',
                'conditions' => [[
                    'type' => 'salesrule/rule_condition_product',
                    'attribute' => $original,
                    'operator' => '>=',
                    'value' => '99.00',
                ]],
            ]];
        }
        $extra = $second->getConditions()->asArray()['conditions'][0];
        $first->setConditions($first->getConditionsInstance()->setRule($first)->setPrefix('conditions'));
        $first->setConditionsSerialized(serialize($tree));
        $tree['conditions'][] = $extra;
        $second->setConditions($second->getConditionsInstance()->setRule($second)->setPrefix('conditions'));
        $second->setConditionsSerialized(serialize($tree));
        $this->setRules($first, $second);
        $this->collect($address);

        $applied = $includeTax === '1' && $addressId === null ? '' : '1,2';
        self::assertSame($applied, $address->getAppliedRuleIds());
    }

    public function testNestedAnyConditionUsesOriginalSubtotalAlongsideATotalThreshold(): void
    {
        $this->store->setConfig('tax/calculation/price_includes_tax', '1');
        $address = $this->createCart(7);
        $rule = $this->createRule('base_cart_total_incl_tax', '9999');
        $alternatives = $rule->getConditions();
        $alternatives->setAggregator('any')->addCondition(
            Mage::getModel('salesrule/rule_condition_address')
                ->setAttribute('base_subtotal')->setOperator('>=')->setValue('99'),
        );
        $rule->setConditions($rule->getConditionsInstance()->setPrefix('conditions')->addCondition($alternatives));
        $this->setRules($rule);

        $this->collect($address);
        self::assertSame('1', $address->getAppliedRuleIds());
        self::assertEquals(0, $address->getBaseShippingAmount());
    }

    private function createCart(?int $addressId): Mage_Sales_Model_Quote_Address
    {
        $quote = new Mage_Sales_Model_Quote();
        $quote->setStore($this->store)->setIsSuperMode(true)->setCustomerGroupId(0)->setCouponCode('');
        $address = $quote->getShippingAddress();
        $address->setId($addressId)->setCountryId('US')->setPostcode('90001')
            ->setShippingMethod('flatrate_flatrate')->setCollectShippingRates(true);

        $product = $this->getMockBuilder(Mage_Catalog_Model_Product::class)
            ->onlyMethods(['getFinalPrice'])->getMock();
        $product->method('getFinalPrice')->willReturn(100);
        $product->setStatus(1)->setTypeId('simple')->setTaxClassId(2)->setStoreId($this->store->getId());
        $item = new Mage_Sales_Model_Quote_Item();
        $item->setQuote($quote)->setData('product', $product)->setData('qty', 1)->setWeight(1)->setId(1);
        $quote->setItemsCollection([$item]);
        return $address;
    }

    private function createRule(string $attribute, string $value): Mage_SalesRule_Model_Rule
    {
        $rule = $this->createPartialMock(Mage_SalesRule_Model_Rule::class, ['afterLoad']);
        $rule->method('afterLoad')->willReturnSelf();
        $rule->setIdFieldName('rule_id')->setId(1)->setSimpleAction(Mage_SalesRule_Model_Rule::BY_PERCENT_ACTION)
            ->setDiscountAmount(10)->setSimpleFreeShipping(Mage_SalesRule_Model_Rule::FREE_SHIPPING_ADDRESS)
            ->setCouponType(Mage_SalesRule_Model_Rule::COUPON_TYPE_NO_COUPON)->setStoreLabels([]);
        $rule->getConditions()->loadArray([
            'type' => 'salesrule/rule_condition_combine',
            'aggregator' => 'all',
            'value' => '1',
            'conditions' => [[
                'type' => 'salesrule/rule_condition_address',
                'attribute' => $attribute,
                'operator' => '>=',
                'value' => $value,
            ]],
        ]);
        return $rule;
    }

    private function setRules(Mage_SalesRule_Model_Rule ...$rules): void
    {
        $key = $this->store->getWebsiteId() . '_0_';
        (new ReflectionProperty($this->validator, '_rules'))->setValue($this->validator, [$key => $rules]);
    }

    private function collect(Mage_Sales_Model_Quote_Address $address): void
    {
        $address->getQuote()->setTotalsCollectedFlag(false)->collectTotals();
    }
}
