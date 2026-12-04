<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\SalesRule\Model;

use Mage;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_SalesRule_Model_Observer as Subject;
use Mage_SalesRule_Model_Rule;
use Mage_SalesRule_Model_Validator;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;
use Varien_Event;
use Varien_Event_Observer;

final class ObserverTest extends OpenMageTest
{
    /**
     * The quote gathers the applied rules of its addresses, so a new collection of its totals starts empty, and a
     * whole-cart fixed rule goes again to the first address of the quote it applies to in that collection
     *
     * @group Model
     */
    public function testQuoteRuleValidationIsResetWhenItsCollectionStarts(): void
    {
        $config = Mage::app()->getConfig()->getNode('global/events/sales_quote_collect_totals_before/observers/salesrule');
        self::assertNotFalse($config);
        self::assertSame('salesrule/observer', (string) $config->class);
        self::assertSame('resetQuoteRuleValidation', (string) $config->method);

        $quote = new Mage_Sales_Model_Quote();
        $quote->setAppliedRuleIds('5,6');

        $validator = new Mage_SalesRule_Model_Validator();
        $validator->setCartFixedRuleUsedForAddress(5, 71);

        $observer = new Varien_Event_Observer(['event' => new Varien_Event(['quote' => $quote])]);

        $subject = new Subject();
        $this->withValidator($validator, function () use ($subject, $observer): void {
            self::assertSame($subject, $subject->resetQuoteRuleValidation($observer));
        });

        self::assertSame('', $quote->getAppliedRuleIds());
        self::assertNull($validator->getCartFixedRuleUsedForAddress(5));
    }

    /**
     * A collection of the address totals starts without the rule validations, applied rules, coupon code and
     * discount labels of an earlier collection
     *
     * @group Model
     */
    public function testAddressRuleValidationIsResetWhenItsCollectionStarts(): void
    {
        $config = Mage::app()->getConfig()->getNode('global/events/sales_quote_address_collect_totals_before/observers/salesrule');
        self::assertNotFalse($config);
        self::assertSame('salesrule/observer', (string) $config->class);
        self::assertSame('resetAddressRuleValidation', (string) $config->method);

        $address = new Mage_Sales_Model_Quote_Address();
        $address->setIdFieldName('address_id')
            ->setId(7)
            ->setAppliedRuleIds('5')
            ->setCouponCode('SPRING')
            ->setDiscountDescriptionArray([5 => 'SPRING']);

        $rule = new Mage_SalesRule_Model_Rule();
        $rule->setIsValidForAddress($address, true);

        $validator = new Mage_SalesRule_Model_Validator();
        (new ReflectionProperty($validator, '_rules'))->setValue($validator, ['1_1_SPRING' => [$rule]]);

        $observer = new Varien_Event_Observer(['event' => new Varien_Event(['quote_address' => $address])]);

        $subject = new Subject();
        $this->withValidator($validator, function () use ($subject, $observer): void {
            self::assertSame($subject, $subject->resetAddressRuleValidation($observer));
        });

        self::assertFalse($rule->hasIsValidForAddress($address));
        self::assertSame('', $address->getAppliedRuleIds());
        self::assertFalse($address->hasCouponCode());
        self::assertSame([], $address->getDiscountDescriptionArray());
    }

    /**
     * Run code with a validator as the salesrule/validator singleton
     */
    private function withValidator(Mage_SalesRule_Model_Validator $validator, callable $callback): void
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
}
