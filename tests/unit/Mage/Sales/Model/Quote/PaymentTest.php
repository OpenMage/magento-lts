<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Quote;

use PHPUnit\Framework\Attributes\Group;
use Mage_Payment_Model_Method_Checkmo;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Payment as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Quote\PaymentTrait;
use PHPUnit\Framework\MockObject\MockObject;

final class PaymentTest extends OpenMageTest
{
    use PaymentTrait;

    /**
     * Methods whose totals importData() collected, in order
     *
     * @var list<null|string>
     */
    private array $collectedFor = [];

    /**
     * Importing another method than the one the totals were collected for collects them again for the new method
     * (Payment Method cart rule conditions, the totals the method checks), and checks and assigns the new method.
     */
    #[Group('Model')]
    public function testImportDataOfAnotherMethodCollectsTheTotalsAgain(): void
    {
        $subject = new Subject();
        $quote = $this->createQuote($subject);
        $subject->setMethod('purchaseorder');
        $previous = $subject->getMethodInstance();
        // collected earlier in the request, for example when the quote was loaded
        $quote->setTotalsCollectedFlag(true);

        $subject->importData(['method' => 'checkmo']);

        self::assertSame(['checkmo'], $this->collectedFor);
        self::assertSame('checkmo', $subject->getMethod());
        self::assertNotSame($previous, $subject->getMethodInstance());
        self::assertInstanceOf(Mage_Payment_Model_Method_Checkmo::class, $subject->getMethodInstance());
    }

    /**
     * Importing the method the totals were collected for does not collect them again.
     */
    #[Group('Model')]
    public function testImportDataOfTheSameMethodKeepsTheCollectedTotals(): void
    {
        $subject = new Subject();
        $quote = $this->createQuote($subject);
        $subject->setMethod('checkmo');
        $quote->setTotalsCollectedFlag(true);

        $subject->importData(['method' => 'checkmo']);

        self::assertSame([], $this->collectedFor);
        self::assertTrue($quote->getTotalsCollectedFlag());
    }

    /**
     * A quote that collects its totals only when they are not collected yet, as Mage_Sales_Model_Quote does
     *
     * @return Mage_Sales_Model_Quote&MockObject
     */
    private function createQuote(Subject $payment): Mage_Sales_Model_Quote
    {
        $billingAddress = new Mage_Sales_Model_Quote_Address();
        $billingAddress->setCountryId('US');

        $quote = $this->getMockBuilder(Mage_Sales_Model_Quote::class)
            ->onlyMethods(['collectTotals', 'getBillingAddress', 'hasRecurringItems'])
            ->getMock();
        $quote->method('getBillingAddress')->willReturn($billingAddress);
        $quote->method('hasRecurringItems')->willReturn(false);
        $this->collectedFor = [];
        $quote->method('collectTotals')->willReturnCallback(function () use ($quote, $payment) {
            if (!$quote->getTotalsCollectedFlag()) {
                $this->collectedFor[] = $payment->getMethod();
                $quote->setTotalsCollectedFlag(true);
            }

            return $quote;
        });

        $payment->setQuote($quote);
        return $quote;
    }
}
