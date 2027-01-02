<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\SalesRule\Model\Rule\Condition;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Payment;
use Mage_SalesRule_Model_Rule_Condition_Address as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\SalesRule\Model\Rule\Condition\AddressTrait;

final class AddressTest extends OpenMageTest
{
    use AddressTrait;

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
