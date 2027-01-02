<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\SalesRule\Model\Rule\Condition;

use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Payment;
use Mage_SalesRule_Model_Rule;
use Mage_SalesRule_Model_Rule_Condition_Address as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\SalesRule\Model\Rule\Condition\AddressTrait;

final class AddressTest extends OpenMageTest
{
    use AddressTrait;

    #[DataProvider('provideCartAmounts')]
    #[Group('Model')]
    public function testCartAmountSurvivesRuleEditorPost(string $attribute, string $value): void
    {
        $rule = new Mage_SalesRule_Model_Rule();
        $rule->loadPost(['conditions' => [
            '1' => ['type' => 'salesrule/rule_condition_combine', 'aggregator' => 'all', 'value' => '1'],
            '1--1' => [
                'type' => 'salesrule/rule_condition_address',
                'attribute' => $attribute,
                'operator' => '==',
                'value' => $value,
            ],
        ]]);
        $restored = new Mage_SalesRule_Model_Rule();
        $restored->setConditionsSerialized(serialize($rule->getConditions()->asArray()));
        $condition = $restored->getConditions()->getConditions()[0];
        self::assertInstanceOf(Subject::class, $condition);
        self::assertSame($attribute, $condition->getAttribute());
        self::assertSame('numeric', $condition->getInputType());

        $address = (new Mage_Sales_Model_Quote())->getShippingAddress();
        $address->setBaseSubtotal(100)->setBaseSubtotalInclTax(122)
            ->setBaseShippingAmount(10)->setBaseShippingInclTax(12.20)
            ->setBaseGrandTotal(90)->setSubtotalInclTax(150)->setShippingInclTax(15);
        self::assertTrue($restored->validate($address));
    }

    /** @return Generator<string, array{string, string}> */
    public static function provideCartAmounts(): Generator
    {
        yield 'unchanged subtotal' => ['base_subtotal', '100.00'];
        yield 'merchandise including tax' => ['base_subtotal_incl_tax', '122.00'];
        yield 'with shipping excluding tax' => ['base_cart_total_excl_tax', '110.00'];
        yield 'with shipping including tax' => ['base_cart_total_incl_tax', '134.20'];
    }

    #[Group('Model')]
    public function testCartTotalUsesStorePrecisionAndDistinguishesZeroFromMissingAmounts(): void
    {
        $address = (new Mage_Sales_Model_Quote())->getShippingAddress();
        $condition = new Subject();
        $condition->setAttribute('base_cart_total_incl_tax')->setOperator('<')->setValue('0.80');
        self::assertFalse($condition->validate($address));
        $address->setBaseSubtotalInclTax(0);
        self::assertTrue($condition->validate($address));
        $address->setBaseSubtotalInclTax(0.70)->setBaseShippingInclTax(0.10);
        self::assertFalse($condition->validate($address));
    }

    #[DataProvider('provideThresholdFormats')]
    public function testCartAmountParsesAThresholdBeforeComparing(string $operator, string $value, bool $matches): void
    {
        $address = (new Mage_Sales_Model_Quote())->getShippingAddress();
        $address->setBaseSubtotalInclTax(122.42);
        $condition = new Subject();
        $condition->setAttribute('base_subtotal_incl_tax')->setOperator($operator)->setValue($value);
        self::assertSame($matches, $condition->validate($address));
    }

    /** @return Generator<string, array{string, string, bool}> */
    public static function provideThresholdFormats(): Generator
    {
        yield 'point equality' => ['==', '122.42', true];
        yield 'comma equality' => ['==', '122,42', true];
        yield 'one cent below minimum' => ['>=', '122,43', false];
        yield 'nonnumeric threshold' => ['<', 'no amount', false];
        yield 'empty inequality' => ['!=', '', false];
        yield 'overflow' => ['<=', '1e1000', false];
    }

    /**
     * A payment method condition follows a change of the quote's payment method on the same address object
     */
    #[Group('Model')]
    public function testPaymentMethodIsReadFromTheQuoteOnEveryValidation(): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('salesrule/rule_condition_address');
        $subject->setAttribute('payment_method')->setOperator('==')->setValue('checkmo');

        $payment = new Mage_Sales_Model_Quote_Payment();
        $payment->setMethod('checkmo');

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getPayment']);
        $quote->method('getPayment')->willReturn($payment);
        $quote->setIdFieldName('entity_id');
        $address = new Mage_Sales_Model_Quote_Address();
        $address->setQuote($quote);

        self::assertTrue($subject->validate($address));

        $payment->setMethod('banktransfer');

        self::assertFalse($subject->validate($address));
    }

    /**
     * A payment method set on the address itself still takes precedence over the quote payment
     */
    #[Group('Model')]
    public function testPaymentMethodOfTheAddressTakesPrecedence(): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('salesrule/rule_condition_address');
        $subject->setAttribute('payment_method')->setOperator('==')->setValue('checkmo');

        $payment = new Mage_Sales_Model_Quote_Payment();
        $payment->setMethod('banktransfer');

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getPayment']);
        $quote->method('getPayment')->willReturn($payment);
        $quote->setIdFieldName('entity_id');
        $address = new Mage_Sales_Model_Quote_Address();
        $address->setQuote($quote)->setPaymentMethod('checkmo');

        self::assertTrue($subject->validate($address));
    }
}
