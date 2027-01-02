<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\SalesRule\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Store;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Item;
use Mage_Sales_Model_Quote_Payment;
use Mage_SalesRule_Model_Observer;
use Mage_SalesRule_Model_Quote_Discount;
use Mage_SalesRule_Model_Rule;
use Mage_SalesRule_Model_Validator as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\SalesRule\Model\ValidatorTrait;
use ReflectionMethod;
use ReflectionProperty;
use Varien_Event;
use Varien_Event_Observer;

final class ValidatorTest extends OpenMageTest
{
    use ValidatorTrait;

    private const RULE_ID = 5;

    /**
     * A whole-cart fixed discount applied to shipping is granted once per quote, not once per
     * multishipping address.
     *
     * @param list<int>         $addressIds  addresses in collect order
     * @param null|int          $usedByItems address whose items already took the rule
     * @param array<int, float> $expected    shipping discount per address id
     */
    #[DataProvider('provideCartFixedShippingData')]
    #[Group('Model')]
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
            // the rule is applied only where it gave the discount
            self::assertSame($expected[$addressId] > 0 ? (string) self::RULE_ID : '', (string) $address->getAppliedRuleIds());
        }

        self::assertSame($expected, $actual);
    }

    /**
     * A rule valid in one totals collection is validated again in the next collection of the same request,
     * so that it follows a change of the quote in between (here the payment method). Within one collection
     * the result stays cached and shared by the collectors.
     */
    #[Group('Model')]
    public function testRulesAreValidatedAgainOnEachCollectionOfTheAddress(): void
    {
        $registryKey = '_singleton/salesrule/validator';
        $previous = Mage::registry($registryKey);
        Mage::unregister($registryKey);
        $subject = new Subject();
        Mage::register($registryKey, $subject);

        try {
            $rule = $this->paymentMethodRule('checkmo');
            $otherRule = $this->paymentMethodRule('checkmo');
            // rules loaded for two website, customer group and coupon combinations
            (new ReflectionProperty($subject, '_rules'))->setValue($subject, ['1_1_' => [$rule], '1_2_' => [$otherRule]]);

            $payment = new Mage_Sales_Model_Quote_Payment();
            $payment->setMethod('checkmo');
            $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getPayment']);
            $quote->method('getPayment')->willReturn($payment);
            $quote->setIdFieldName('entity_id');

            $address = new Mage_Sales_Model_Quote_Address();
            $address->setIdFieldName('address_id')->setId(7)->setQuote($quote);
            // another address of a multishipping quote
            $otherAddress = new Mage_Sales_Model_Quote_Address();
            $otherAddress->setIdFieldName('address_id')->setId(8)->setQuote($quote);

            $canProcessRule = new ReflectionMethod($subject, '_canProcessRule');

            Mage::dispatchEvent('sales_quote_address_collect_totals_before', ['quote_address' => $address]);
            self::assertTrue($canProcessRule->invoke($subject, $rule, $address));
            self::assertTrue($canProcessRule->invoke($subject, $otherRule, $address));
            self::assertTrue($canProcessRule->invoke($subject, $rule, $otherAddress));

            $payment->setMethod('banktransfer');

            // same collection: the cached result is reused
            self::assertTrue($canProcessRule->invoke($subject, $rule, $address));

            Mage::dispatchEvent('sales_quote_address_collect_totals_before', ['quote_address' => $address]);
            self::assertFalse($rule->hasIsValidForAddress($address));
            self::assertFalse($otherRule->hasIsValidForAddress($address));
            self::assertTrue($rule->hasIsValidForAddress($otherAddress));
            self::assertFalse($canProcessRule->invoke($subject, $rule, $address));
            self::assertFalse($canProcessRule->invoke($subject, $otherRule, $address));
        } finally {
            Mage::unregister($registryKey);
            if ($previous !== null) {
                Mage::register($registryKey, $previous);
            }
        }
    }

    /**
     * The applied rules of an address come from its latest collection only, and from every discount collector of
     * that collection: the nominal items' discount collector resets the validator before the regular one does.
     */
    #[Group('Model')]
    public function testAppliedRulesOfTheAddressComeFromAllCollectorsOfItsLatestCollection(): void
    {
        $subject = new Subject();
        $quote = new Mage_Sales_Model_Quote();
        $address = new Mage_Sales_Model_Quote_Address();
        $address->setQuote($quote);

        // first collection of the request
        $subject->resetAddressValidation($address);
        $subject->reset($address);

        $address->setAppliedRuleIds('5');
        $quote->setAppliedRuleIds('5');

        // next collection: the nominal discount collector applies rule 6, then the regular one runs
        $subject->resetAddressValidation($address);
        self::assertSame('', $address->getAppliedRuleIds());
        $subject->reset($address);
        $address->setAppliedRuleIds('6');
        $subject->reset($address);

        self::assertSame('6', $address->getAppliedRuleIds());
        // the quote gathers the rules of all its addresses, it is cleared when its own collection starts
        self::assertSame('5', $quote->getAppliedRuleIds());
    }

    /**
     * When a rule stops applying between two collections of the same request, the second collection gives no
     * discount, also on the original price the tax may be calculated from, and the address keeps neither the
     * rule, its coupon code nor its label, so the quote drops the coupon and the order does not use it.
     */
    #[Group('Model')]
    public function testDiscountAndCouponFollowARuleThatStopsApplying(): void
    {
        $applies = true;
        $subject = $this->createPartialMock(Subject::class, ['_canProcessRule', '_getItemOriginalPrice', '_getItemBaseOriginalPrice']);
        $subject->method('_canProcessRule')->willReturnCallback(static function () use (&$applies): bool {
            return $applies;
        });
        $subject->method('_getItemOriginalPrice')->willReturn(100.0);
        $subject->method('_getItemBaseOriginalPrice')->willReturn(100.0);

        $rule = new Mage_SalesRule_Model_Rule();
        $rule->setIdFieldName('rule_id')
            ->setId(self::RULE_ID)
            ->setRuleId(self::RULE_ID)
            ->setSimpleAction(Mage_SalesRule_Model_Rule::BY_PERCENT_ACTION)
            ->setDiscountAmount(10)
            ->setCouponType(Mage_SalesRule_Model_Rule::COUPON_TYPE_SPECIFIC)
            ->setStoreLabels([0 => 'Spring sale']);

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getStore', 'getAllAddresses', 'getItemVirtualQty']);
        $quote->method('getStore')->willReturn($this->createStore());
        $quote->method('getItemVirtualQty')->willReturn(0);
        $quote->setIdFieldName('entity_id')->setCustomerGroupId(1)->setCouponCode('SPRING');

        $item = $this->createItem($quote);

        $address = $this->createPartialMock(Mage_Sales_Model_Quote_Address::class, ['getAllNonNominalItems']);
        $address->method('getAllNonNominalItems')->willReturn([$item]);
        $address->setIdFieldName('address_id')->setId(7)->setQuote($quote);
        $quote->method('getAllAddresses')->willReturn([$address]);

        $websiteId = Mage::app()->getStore($quote->getStoreId())->getWebsiteId();
        (new ReflectionProperty($subject, '_rules'))->setValue($subject, [$websiteId . '_1_SPRING' => [$rule]]);

        $this->withValidator($subject, function () use ($address, $item, &$applies): void {
            $collector = new Mage_SalesRule_Model_Quote_Discount();

            Mage::dispatchEvent('sales_quote_address_collect_totals_before', ['quote_address' => $address]);
            $collector->collect($address);

            self::assertEqualsWithDelta(-10.0, (float) $address->getDiscountAmount(), 0.0001);
            self::assertEqualsWithDelta(10.0, (float) $item->getDiscountAmount(), 0.0001);
            self::assertEqualsWithDelta(10.0, (float) $item->getOriginalDiscountAmount(), 0.0001);
            self::assertEqualsWithDelta(10.0, (float) $item->getBaseOriginalDiscountAmount(), 0.0001);
            self::assertSame('SPRING', $address->getCouponCode());
            self::assertSame('Spring sale', $address->getDiscountDescription());
            self::assertSame((string) self::RULE_ID, $address->getAppliedRuleIds());

            // for example the payment method of a Payment Method condition changed
            $applies = false;
            Mage::dispatchEvent('sales_quote_address_collect_totals_before', ['quote_address' => $address]);
            $collector->collect($address);

            self::assertEqualsWithDelta(0.0, (float) $address->getDiscountAmount(), 0.0001);
            self::assertEqualsWithDelta(0.0, (float) $item->getDiscountAmount(), 0.0001);
            self::assertEqualsWithDelta(0.0, (float) $item->getOriginalDiscountAmount(), 0.0001);
            self::assertEqualsWithDelta(0.0, (float) $item->getBaseOriginalDiscountAmount(), 0.0001);
            self::assertFalse($address->hasCouponCode());
            self::assertSame('', $address->getDiscountDescription());
            self::assertSame('', $address->getAppliedRuleIds());
        });

        (new ReflectionMethod($quote, '_validateCouponCode'))->invoke($quote);
        self::assertSame('', $quote->getCouponCode());
    }

    /**
     * A percent discount with a rounding remainder rounds the same in every collection of the quote's totals:
     * the remainder of one collection is not carried into the next.
     *
     * @group Model
     */
    public function testPercentDiscountRoundsTheSameInEachCollectionOfTheQuote(): void
    {
        $subject = $this->createPartialMock(Subject::class, ['_canProcessRule', '_getItemOriginalPrice', '_getItemBaseOriginalPrice']);
        $subject->method('_canProcessRule')->willReturn(true);
        $subject->method('_getItemOriginalPrice')->willReturn(159.99);
        $subject->method('_getItemBaseOriginalPrice')->willReturn(159.99);

        $rule = new Mage_SalesRule_Model_Rule();
        $rule->setIdFieldName('rule_id')
            ->setId(self::RULE_ID)
            ->setRuleId(self::RULE_ID)
            ->setSimpleAction(Mage_SalesRule_Model_Rule::BY_PERCENT_ACTION)
            ->setDiscountAmount(45);

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getStore', 'getAllAddresses', 'getItemVirtualQty']);
        $quote->method('getStore')->willReturn($this->createStore());
        $quote->method('getItemVirtualQty')->willReturn(0);
        $quote->setIdFieldName('entity_id')->setCustomerGroupId(1);

        $item = $this->createItem($quote);
        $item->setDiscountCalculationPrice(159.99)->setBaseDiscountCalculationPrice(159.99);

        $address = $this->createPartialMock(Mage_Sales_Model_Quote_Address::class, ['getAllNonNominalItems']);
        $address->method('getAllNonNominalItems')->willReturn([$item]);
        $address->setIdFieldName('address_id')->setId(7)->setQuote($quote);
        $quote->method('getAllAddresses')->willReturn([$address]);

        $websiteId = Mage::app()->getStore($quote->getStoreId())->getWebsiteId();
        (new ReflectionProperty($subject, '_rules'))->setValue($subject, [$websiteId . '_1_' => [$rule]]);

        $this->withValidator($subject, function () use ($quote, $address, $item): void {
            $collector = new Mage_SalesRule_Model_Quote_Discount();

            // 45 % of 159.99 is 71.9955
            for ($collection = 1; $collection <= 3; $collection++) {
                Mage::dispatchEvent('sales_quote_collect_totals_before', ['quote' => $quote]);
                Mage::dispatchEvent('sales_quote_address_collect_totals_before', ['quote_address' => $address]);
                $collector->collect($address);

                self::assertEqualsWithDelta(72.0, (float) $item->getDiscountAmount(), 0.0001, "collection $collection");
                self::assertEqualsWithDelta(72.0, (float) $item->getBaseDiscountAmount(), 0.0001, "collection $collection");
            }
        });
    }

    /**
     * An item excluded from discounts keeps no original price discount of an earlier collection.
     */
    #[Group('Model')]
    public function testItemWithoutDiscountKeepsNoOriginalPriceDiscount(): void
    {
        $subject = $this->createPartialMock(Subject::class, ['reset', 'init', 'initTotals', 'sortItemsByPriority', 'prepareDescription']);
        foreach (['reset', 'init', 'initTotals', 'prepareDescription'] as $method) {
            $subject->method($method)->willReturnSelf();
        }

        $subject->method('sortItemsByPriority')->willReturnArgument(0);

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getStore']);
        $quote->method('getStore')->willReturn($this->createStore());
        $quote->setIdFieldName('entity_id');

        $item = new Mage_Sales_Model_Quote_Item();
        $item->setNoDiscount(true)->setDiscountAmount(10)->setOriginalDiscountAmount(10)->setBaseOriginalDiscountAmount(10);

        $address = $this->createPartialMock(Mage_Sales_Model_Quote_Address::class, ['getAllNonNominalItems']);
        $address->method('getAllNonNominalItems')->willReturn([$item]);
        $address->setQuote($quote);

        $collector = new Mage_SalesRule_Model_Quote_Discount();
        (new ReflectionProperty($collector, '_calculator'))->setValue($collector, $subject);
        $collector->collect($address);

        self::assertSame(0, $item->getDiscountAmount());
        self::assertSame(0, $item->getOriginalDiscountAmount());
        self::assertSame(0, $item->getBaseOriginalDiscountAmount());
    }

    /**
     * A whole-cart fixed rule of a multishipping quote that went to an address in an earlier collection goes to
     * the address it applies to in the next one, and an address it did not go to does not record it as applied.
     */
    #[Group('Model')]
    public function testCartFixedRuleFollowsTheAddressItAppliesToInEachCollection(): void
    {
        $subject = $this->createPartialMock(Subject::class, ['_canProcessRule', '_getItemOriginalPrice', '_getItemBaseOriginalPrice']);
        $subject->method('_canProcessRule')->willReturn(true);
        $subject->method('_getItemOriginalPrice')->willReturn(100.0);
        $subject->method('_getItemBaseOriginalPrice')->willReturn(100.0);

        $rule = new Mage_SalesRule_Model_Rule();
        $rule->setIdFieldName('rule_id')
            ->setId(self::RULE_ID)
            ->setRuleId(self::RULE_ID)
            ->setSimpleAction(Mage_SalesRule_Model_Rule::CART_FIXED_ACTION)
            ->setDiscountAmount(30)
            ->setCouponType(Mage_SalesRule_Model_Rule::COUPON_TYPE_NO_COUPON)
            ->setStopRulesProcessing(true)
            ->setStoreLabels([]);
        $subject->setWebsiteId(1)->setCustomerGroupId(1)->setCouponCode('');
        (new ReflectionProperty($subject, '_rules'))->setValue($subject, ['1_1_' => [$rule]]);

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getStore']);
        $quote->method('getStore')->willReturn($this->createStore());
        $quote->setIdFieldName('entity_id')->setIsMultiShipping(true);

        // address 1 took the rule in an earlier collection of the request
        $subject->setCartFixedRuleUsedForAddress(self::RULE_ID, 1);

        [$refusedAddress, $refusedItem] = $this->createAddressWithItem($quote, 2);
        $subject->initTotals([$refusedItem], $refusedAddress);
        $subject->reset($refusedAddress);
        $subject->process($refusedItem);

        self::assertEqualsWithDelta(0.0, (float) $refusedItem->getDiscountAmount(), 0.0001);
        self::assertSame('', $refusedItem->getAppliedRuleIds());
        self::assertSame('', (string) $refusedAddress->getAppliedRuleIds());

        // the next collection of the quote starts (sales_quote_collect_totals_before)
        $this->withValidator($subject, static function () use ($quote): void {
            $event = new Varien_Event_Observer(['event' => new Varien_Event(['quote' => $quote])]);
            (new Mage_SalesRule_Model_Observer())->resetQuoteRuleValidation($event);
        });

        [$grantedAddress, $grantedItem] = $this->createAddressWithItem($quote, 2);
        $subject->initTotals([$grantedItem], $grantedAddress);
        $subject->reset($grantedAddress);
        $subject->process($grantedItem);

        self::assertEqualsWithDelta(30.0, (float) $grantedItem->getDiscountAmount(), 0.0001);
        self::assertSame((string) self::RULE_ID, $grantedItem->getAppliedRuleIds());
        self::assertSame(2, $subject->getCartFixedRuleUsedForAddress(self::RULE_ID));
    }

    /**
     * A whole-cart fixed rule that stops further rules processing keeps the lower-priority rules from every
     * address of a multishipping quote, also from an address it did not go to, so the quote gets the same
     * discount as when its items ship to one address. A rule that does not stop them keeps none.
     */
    #[DataProvider('provideCartFixedRuleStopsLowerPriorityRulesData')]
    #[Group('Model')]
    public function testCartFixedRuleOfAnotherAddressStillStopsLowerPriorityRules(
        bool $stopRulesProcessing,
        float $expectedFirstAddressDiscount,
        float $expectedOtherAddressDiscount,
        float $expectedOtherAddressShippingDiscount,
        float $expectedTotalDiscount
    ): void {
        $percentRuleId = (string) (self::RULE_ID + 1);

        // multishipping: one item of 100 to each of two addresses, address 1 takes the rule
        $subject = $this->createCartFixedAndPercentRuleValidator($stopRulesProcessing);
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getStore']);
        $quote->method('getStore')->willReturn($this->createStore());
        $quote->setIdFieldName('entity_id')->setIsMultiShipping(true);

        $multiShippingDiscount = 0.0;
        $items = [];
        foreach ([1, 2] as $addressId) {
            [$address, $item] = $this->createAddressWithItem($quote, $addressId);
            $address->setShippingAmount(20)->setBaseShippingAmount(20);
            $subject->initTotals([$item], $address);
            $subject->reset($address);
            $subject->process($item);
            $subject->processShippingAmount($address);
            $multiShippingDiscount += (float) $item->getDiscountAmount();
            $items[$addressId] = [$address, $item];
        }

        [$firstAddress, $firstItem] = $items[1];
        [$otherAddress, $otherItem] = $items[2];
        self::assertSame(1, $subject->getCartFixedRuleUsedForAddress(self::RULE_ID));
        self::assertEqualsWithDelta($expectedFirstAddressDiscount, (float) $firstItem->getDiscountAmount(), 0.0001);
        self::assertStringStartsWith((string) self::RULE_ID, (string) $firstAddress->getAppliedRuleIds());
        self::assertEqualsWithDelta($expectedOtherAddressDiscount, (float) $otherItem->getDiscountAmount(), 0.0001);
        self::assertEqualsWithDelta($expectedOtherAddressShippingDiscount, (float) $otherAddress->getBaseShippingDiscountAmount(), 0.0001);
        // the cart fixed rule is never recorded on the address it did not go to
        $expectedOtherRuleIds = $stopRulesProcessing ? '' : $percentRuleId;
        self::assertSame($expectedOtherRuleIds, $otherItem->getAppliedRuleIds());
        self::assertSame($expectedOtherRuleIds, (string) $otherAddress->getAppliedRuleIds());

        // the same two items shipped to a single address
        $subject = $this->createCartFixedAndPercentRuleValidator($stopRulesProcessing);
        $singleQuote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getStore']);
        $singleQuote->method('getStore')->willReturn($this->createStore());
        $singleQuote->setIdFieldName('entity_id')->setIsMultiShipping(false);
        [$singleAddress, $singleItem] = $this->createAddressWithItem($singleQuote, 3);
        $secondItem = $this->createItem($singleQuote);
        $subject->initTotals([$singleItem, $secondItem], $singleAddress);
        $subject->reset($singleAddress);
        $subject->process($singleItem);
        $subject->process($secondItem);

        $singleAddressDiscount = (float) $singleItem->getDiscountAmount() + (float) $secondItem->getDiscountAmount();

        self::assertEqualsWithDelta($expectedTotalDiscount, $singleAddressDiscount, 0.0001);
        self::assertEqualsWithDelta($singleAddressDiscount, $multiShippingDiscount, 0.0001);
    }

    /**
     * Validator with a whole-cart fixed rule of 30 (priority 0) and a 20% rule (priority 1), both also for shipping
     */
    private function createCartFixedAndPercentRuleValidator(bool $stopRulesProcessing): Subject
    {
        $subject = $this->createPartialMock(Subject::class, ['_canProcessRule', '_getItemOriginalPrice', '_getItemBaseOriginalPrice']);
        $subject->method('_canProcessRule')->willReturn(true);
        $subject->method('_getItemOriginalPrice')->willReturn(100.0);
        $subject->method('_getItemBaseOriginalPrice')->willReturn(100.0);

        $cartFixedRule = new Mage_SalesRule_Model_Rule();
        $cartFixedRule->setIdFieldName('rule_id')
            ->setId(self::RULE_ID)
            ->setRuleId(self::RULE_ID)
            ->setSimpleAction(Mage_SalesRule_Model_Rule::CART_FIXED_ACTION)
            ->setDiscountAmount(30)
            ->setApplyToShipping(1)
            ->setCouponType(Mage_SalesRule_Model_Rule::COUPON_TYPE_NO_COUPON)
            ->setStopRulesProcessing($stopRulesProcessing)
            ->setStoreLabels([]);

        $percentRule = new Mage_SalesRule_Model_Rule();
        $percentRule->setIdFieldName('rule_id')
            ->setId(self::RULE_ID + 1)
            ->setRuleId(self::RULE_ID + 1)
            ->setSimpleAction(Mage_SalesRule_Model_Rule::BY_PERCENT_ACTION)
            ->setDiscountAmount(20)
            ->setApplyToShipping(1)
            ->setCouponType(Mage_SalesRule_Model_Rule::COUPON_TYPE_NO_COUPON)
            ->setStopRulesProcessing(false)
            ->setStoreLabels([]);

        $subject->setWebsiteId(1)->setCustomerGroupId(1)->setCouponCode('');
        (new ReflectionProperty($subject, '_rules'))->setValue($subject, ['1_1_' => [$cartFixedRule, $percentRule]]);

        return $subject;
    }

    /**
     * Address of the quote with one item of 100
     *
     * @return array{Mage_Sales_Model_Quote_Address, Mage_Sales_Model_Quote_Item}
     */
    private function createAddressWithItem(Mage_Sales_Model_Quote $quote, int $addressId): array
    {
        $address = new Mage_Sales_Model_Quote_Address();
        $address->setIdFieldName('address_id')->setId($addressId)->setQuote($quote);

        return [$address, $this->createItem($quote)];
    }

    /**
     * Item of the quote, one of 100
     */
    private function createItem(Mage_Sales_Model_Quote $quote): Mage_Sales_Model_Quote_Item
    {
        $item = new Mage_Sales_Model_Quote_Item();
        $item->setQty(1)
            ->setDiscountCalculationPrice(100)
            ->setBaseDiscountCalculationPrice(100)
            ->setData('product', new Mage_Catalog_Model_Product());
        $item->setQuote($quote);

        return $item;
    }

    private function createStore(): Mage_Core_Model_Store
    {
        $store = $this->createPartialMock(Mage_Core_Model_Store::class, ['getId', 'convertPrice', 'roundPrice']);
        $store->method('getId')->willReturn(1);
        $store->method('convertPrice')->willReturnArgument(0);
        $store->method('roundPrice')->willReturnCallback(static fn($price): float => round((float) $price, 2));

        return $store;
    }

    /**
     * Run code with a validator as the salesrule/validator singleton
     */
    private function withValidator(Subject $validator, callable $callback): void
    {
        $registryKey = '_singleton/salesrule/validator';
        $previous = Mage::registry($registryKey);
        Mage::unregister($registryKey);
        Mage::register($registryKey, $validator);

        try {
            $callback();
        } finally {
            Mage::unregister($registryKey);
            if ($previous !== null) {
                Mage::register($registryKey, $previous);
            }
        }
    }

    private function paymentMethodRule(string $method): Mage_SalesRule_Model_Rule
    {
        $rule = $this->createPartialMock(Mage_SalesRule_Model_Rule::class, ['afterLoad']);
        $rule->method('afterLoad')->willReturnSelf();
        $rule->setIdFieldName('rule_id')
            ->setId(self::RULE_ID)
            ->setCouponType(Mage_SalesRule_Model_Rule::COUPON_TYPE_NO_COUPON)
            ->setUsesPerCustomer(0);
        $rule->getConditions()->loadArray([
            'type' => 'salesrule/rule_condition_combine',
            'aggregator' => 'all',
            'value' => '1',
            'conditions' => [[
                'type' => 'salesrule/rule_condition_address',
                'attribute' => 'payment_method',
                'operator' => '==',
                'value' => $method,
            ]],
        ]);

        return $rule;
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

    /**
     * @return Generator<string, array{bool, float, float, float, float}>
     */
    public static function provideCartFixedRuleStopsLowerPriorityRulesData(): Generator
    {
        // 30 off the cart, nothing more
        yield 'cart fixed rule stops further rules' => [true, 30.0, 0.0, 0.0, 30.0];
        // 30 off the cart, then 20% off what is left of each item: 30 + 70 * 20% and 100 * 20% (2 * (15 + 85 * 20%))
        yield 'cart fixed rule does not stop further rules' => [false, 44.0, 20.0, 4.0, 64.0];
    }
}
