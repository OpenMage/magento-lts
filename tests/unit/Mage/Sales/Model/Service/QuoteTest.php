<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Service;

use Mage_Core_Exception;
use Mage_Payment_Model_Info_Exception;
use Mage_Payment_Model_Method_Checkmo;
use Mage_Sales_Model_Convert_Quote;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Address_Rate;
use Mage_Sales_Model_Quote_Address_Rate_Exception;
use Mage_Sales_Model_Quote_Item;
use Mage_Sales_Model_Quote_Payment;
use Mage_Sales_Model_Service_Quote as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Service\QuoteTrait;
use OpenMage\Tests\Unit\Traits\ShippingRatesTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Submitting an order requests the shipping rates again. The order is refused when the selected method is no longer
 * offered, is a carrier error row, or costs a different amount than the one stored on the quote.
 */
final class QuoteTest extends OpenMageTest
{
    use QuoteTrait;
    use ShippingRatesTrait;

    private const METHOD = 'tablerate_bestway';

    /**
     * @group Model
     */
    public function testRevalidateAcceptsUnchangedRate(): void
    {
        $address = $this->createAddress(self::METHOD, 5.0);
        $quote = $this->createQuote($address, function () use ($address): void {
            // a difference below the four stored decimals is rounding, not a new price
            $this->recollect($address, [$this->createShippingRate(self::METHOD, 5.00004)], 5.00004);
        });
        $quote->expects(self::never())->method('save');

        (new Subject($quote))->revalidateShippingRates();

        self::assertSame(self::METHOD, $address->getShippingMethod());
    }

    /**
     * @group Model
     */
    public function testRevalidateRefusesChangedShippingAmount(): void
    {
        $address = $this->createAddress(self::METHOD, 5.0);
        $quote = $this->createQuote($address, function () use ($address): void {
            $this->recollect($address, [$this->createShippingRate(self::METHOD, 80.0)], 80.0);
        });
        // the new rates are kept, so the customer can review them
        $quote->expects(self::once())->method('save');

        $this->expectException(Mage_Sales_Model_Quote_Address_Rate_Exception::class);
        $this->expectExceptionMessage('The shipping cost of your order has changed.');

        (new Subject($quote))->revalidateShippingRates();
    }

    /**
     * @group Model
     */
    public function testRevalidateRefusesMethodNoLongerOffered(): void
    {
        $address = $this->createAddress(self::METHOD, 5.0);
        $quote = $this->createQuote($address, function () use ($address): void {
            // what collectShippingRates() does when the selected method is not among the new rates
            $this->recollect($address, [$this->createShippingRate('flatrate_flatrate', 5.0)], 0.0);
            $address->setShippingMethod('');
        });
        $quote->expects(self::once())->method('save');

        $this->expectException(Mage_Sales_Model_Quote_Address_Rate_Exception::class);
        $this->expectExceptionMessage('The selected shipping method is no longer available.');

        (new Subject($quote))->revalidateShippingRates();
    }

    /**
     * @group Model
     */
    public function testRevalidateRefusesCarrierErrorRow(): void
    {
        $address = $this->createAddress('tablerate_error', 0.0);
        $quote = $this->createQuote($address, function () use ($address): void {
            $this->recollect($address, [$this->createCarrierErrorRate('tablerate')], 0.0);
        });

        $this->expectException(Mage_Sales_Model_Quote_Address_Rate_Exception::class);
        $this->expectExceptionMessage('The selected shipping method is no longer available.');

        (new Subject($quote))->revalidateShippingRates();
    }

    /**
     * Admin order create and edit keep the shipping method and price the admin selected.
     *
     * @group Model
     */
    public function testRevalidateSkipsSuperModeQuote(): void
    {
        $address = $this->createAddress(self::METHOD, 5.0);
        $quote = $this->createQuote($address, null);
        $quote->setIsSuperMode(true);
        $quote->expects(self::never())->method('collectTotals');

        (new Subject($quote))->revalidateShippingRates();

        self::assertNull($address->getCollectShippingRates());
    }

    /**
     * @group Model
     */
    public function testSubmitOrderRefusesStaleRateBeforeCreatingTheOrder(): void
    {
        $address = $this->createAddress(self::METHOD, 5.0);
        $quote = $this->createQuote($address, function () use ($address): void {
            $this->recollect($address, [$this->createShippingRate(self::METHOD, 80.0)], 80.0);
        });

        $subject = new Subject($quote);
        $convertor = $this->createMock(Mage_Sales_Model_Convert_Quote::class);
        $convertor->expects(self::never())->method('addressToOrder');
        $subject->setConvertor($convertor);

        $this->expectException(Mage_Sales_Model_Quote_Address_Rate_Exception::class);

        $subject->submitOrder();
    }

    /**
     * The rate is checked before any recurring payment profile is submitted.
     *
     * @group Model
     */
    public function testSubmitAllRefusesStaleRateFirst(): void
    {
        $address = $this->createAddress(self::METHOD, 5.0);
        $quote = $this->createQuote($address, function () use ($address): void {
            $this->recollect($address, [$this->createShippingRate(self::METHOD, 80.0)], 80.0);
        });
        $item = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Item::class, ['isNominal' => false]);
        $quote->method('getAllVisibleItems')->willReturn([$item]);
        $quote->expects(self::never())->method('getPayment');

        $this->expectException(Mage_Sales_Model_Quote_Address_Rate_Exception::class);

        (new Subject($quote))->submitAll();
    }

    /**
     * A carrier error row is refused also where the rates are not requested again (admin order create).
     *
     * @group Model
     */
    public function testSubmitOrderRefusesCarrierErrorRowAsShippingMethod(): void
    {
        $address = $this->createAddress('tablerate_error', 0.0);
        $this->setShippingRates($address, [$this->createCarrierErrorRate('tablerate')]);
        $quote = $this->createQuote($address, null);
        $quote->setIsSuperMode(true);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Please specify a shipping method.');

        (new Subject($quote))->submitOrder();
    }

    /**
     * The payment method's Minimum and Maximum Order Total, and the zero total check, are applied again at submit:
     * the cart can change after the method was chosen. Admin order create (super mode) checks the method itself.
     *
     * @group Model
     */
    #[DataProvider('providePaymentMethodTotals')]
    public function testSubmitRefusesPaymentMethodThatDoesNotAcceptTheTotal(
        float $total,
        string $minTotal,
        string $maxTotal,
        bool $superMode,
        bool $accepted,
    ): void {
        $method = $this->createPartialMock(Mage_Payment_Model_Method_Checkmo::class, ['getConfigData']);
        $method->method('getConfigData')->willReturnCallback(static fn(string $field): ?string => match ($field) {
            'min_order_total' => $minTotal,
            'max_order_total' => $maxTotal,
            default => null,
        });
        $payment = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Payment::class, ['getMethodInstance' => $method]);
        $payment->setMethod('checkmo');

        $billing = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Address::class, ['validate' => true]);
        $quote = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, [
            'isVirtual' => true,
            'getBillingAddress' => $billing,
            'getShippingAddress' => new Mage_Sales_Model_Quote_Address(),
            'getPayment' => $payment,
            'hasRecurringItems' => false,
            'prepareRecurringPaymentProfiles' => [],
            'getAllVisibleItems' => [],
        ]);
        $quote->setBaseGrandTotal($total)->setBaseSubtotal($total)->setIsSuperMode($superMode);

        if (!$accepted) {
            $this->expectException(Mage_Payment_Model_Info_Exception::class);
            $this->expectExceptionMessage('The requested Payment Method is not available.');
        }

        (new Subject($quote))->submitNominalItems();
        self::assertTrue($accepted);
    }

    /**
     * @return Mage_Sales_Model_Quote_Address&MockObject
     */
    private function createAddress(string $method, float $baseShippingAmount): Mage_Sales_Model_Quote_Address
    {
        $address = $this->createPartialMock(Mage_Sales_Model_Quote_Address::class, ['validate']);
        $address->method('validate')->willReturn(true);
        $address->setShippingMethod($method);
        $address->setBaseShippingAmount($baseShippingAmount);
        $this->setShippingRates($address, [$this->createShippingRate($method, $baseShippingAmount)]);

        return $address;
    }

    /**
     * @return Mage_Sales_Model_Quote&MockObject
     */
    private function createQuote(Mage_Sales_Model_Quote_Address $address, ?callable $collectTotals): Mage_Sales_Model_Quote
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, [
            'isVirtual', 'getAllShippingAddresses', 'getShippingAddress', 'collectTotals', 'save',
            'getAllVisibleItems', 'getPayment', 'getId',
        ]);
        $quote->method('getId')->willReturn(42);
        $quote->method('isVirtual')->willReturn(false);
        $quote->method('getAllShippingAddresses')->willReturn([$address]);
        $quote->method('getShippingAddress')->willReturn($address);
        $collect = $quote->method('collectTotals');
        if ($collectTotals !== null) {
            $collect->willReturnCallback(static function () use ($quote, $collectTotals) {
                $collectTotals();
                return $quote;
            });
        } else {
            $collect->willReturnSelf();
        }

        return $quote;
    }

    /**
     * @param list<Mage_Sales_Model_Quote_Address_Rate> $rates
     */
    private function recollect(Mage_Sales_Model_Quote_Address $address, array $rates, float $baseShippingAmount): void
    {
        self::assertTrue($address->getCollectShippingRates(), 'collectTotals() must request new rates');
        $this->setShippingRates($address, $rates);
        $address->setBaseShippingAmount($baseShippingAmount);
    }
}
