<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Type;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Checkout_Helper_Data;
use Mage_Checkout_Model_Type_Onepage as Subject;
use Mage_Checkout_Model_Session;
use Mage_Core_Exception;
use Mage_Customer_Model_Session;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Service_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Type\OnepageTrait;
use OpenMage\Tests\Unit\Traits\ShippingRatesTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionProperty;

final class OnepageTest extends OpenMageTest
{
    use OnepageTrait;
    use ShippingRatesTrait;

    private const QUOTE_ID = 42;

    /**
     * The onepage checkout must not call the deprecated Mage_Sales_Model_Quote::getCheckoutMethod()
     *
     * @param array<string, int|string> $quoteData
     */
    #[DataProvider('provideQuoteData')]
    #[Group('Model')]
    public function testGetCheckoutMethodWithoutDeprecatedQuoteMethod(array $quoteData, string $expected): void
    {
        $customerSession = $this->getMockWithCalledMethods(Mage_Customer_Model_Session::class, [
            'isLoggedIn' => false,
        ]);

        $quote = Mage::getModel('sales/quote');
        $quote->setData($quoteData);

        $subject = $this->getMockWithCalledMethods(Subject::class, [
            'getCustomerSession' => $customerSession,
            'getQuote'           => $quote,
        ]);
        (new ReflectionProperty(Subject::class, '_helper'))->setValue($subject, Mage::helper('checkout'));

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $method = $subject->getCheckoutMethod();
        } finally {
            restore_error_handler();
        }

        self::assertSame($expected, $method);
        self::assertSame([], $deprecations);
    }

    /**
     * A carrier error row ("Show Method if Not Applicable") is listed at the shipping method step, but cannot be selected.
     */
    #[DataProvider('provideShippingMethods')]
    #[Group('Model')]
    public function testSaveShippingMethodAcceptsOnlyOfferedRates(string $method, bool $accepted): void
    {
        $address = new Mage_Sales_Model_Quote_Address();
        $this->setShippingRates($address, [
            $this->createShippingRate('flatrate_flatrate', 5.0),
            $this->createCarrierErrorRate('tablerate'),
        ]);
        $quote = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, ['getShippingAddress' => $address]);
        $checkout = $this->getMockWithCalledMethods(Mage_Checkout_Model_Session::class, ['setStepData' => self::WILL_RETURN_SELF]);
        $subject = $this->getMockWithCalledMethods(Subject::class, ['getQuote' => $quote, 'getCheckout' => $checkout]);

        $result = $subject->saveShippingMethod($method);

        if ($accepted) {
            self::assertSame([], $result);
            self::assertSame($method, $address->getShippingMethod());
        } else {
            self::assertSame(-1, $result['error'] ?? null);
            self::assertSame('Invalid shipping method.', $result['message']);
            self::assertNull($address->getShippingMethod());
        }
    }

    /**
     * Only "guest" and "register" can be chosen, and "guest" only where guest checkout is allowed
     */
    #[DataProvider('provideCheckoutMethods')]
    #[Group('Model')]
    public function testSaveCheckoutMethodAcceptsOnlyGuestAndRegister(mixed $method, bool $guestAllowed, ?string $error): void
    {
        $quote = $this->createQuote(['checkout_method' => 'previous']);
        $checkout = $this->createCheckoutSession();
        $subject = $this->createSubject($quote, $checkout, false, $guestAllowed);

        $result = $subject->saveCheckoutMethod($method);

        if ($error === null) {
            self::assertSame([], $result);
            self::assertSame($method, $quote->getData('checkout_method'));
            self::assertTrue($checkout->getStepData('billing', 'allow'));
        } else {
            self::assertSame(-1, $result['error'] ?? null);
            self::assertSame($error, $result['message']);
            self::assertSame('previous', $quote->getData('checkout_method'));
            self::assertFalse($checkout->getStepData('billing', 'allow'));
        }
    }

    /**
     * Changing the checkout method requires the billing information, which was checked for the previous method,
     * to be saved again; choosing the same method again keeps it
     */
    #[Group('Model')]
    public function testSaveCheckoutMethodChangeRequiresBillingAgain(): void
    {
        $quote = $this->createQuote(['checkout_method' => Subject::METHOD_GUEST, 'password_hash' => 'hash']);
        $checkout = $this->createCheckoutSession(Subject::METHOD_GUEST);
        $checkout->setStepData('billing', 'complete', true);

        $subject = $this->createSubject($quote, $checkout, false, true);

        self::assertSame([], $subject->saveCheckoutMethod(Subject::METHOD_GUEST));
        self::assertTrue($checkout->getStepData('billing', 'complete'));
        self::assertSame('hash', $quote->getPasswordHash());
        $subject->validate();

        self::assertSame([], $subject->saveCheckoutMethod(Subject::METHOD_REGISTER));
        self::assertFalse($checkout->getStepData('billing', 'complete'));
        self::assertNull($quote->getPasswordHash());

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Your checkout method has changed. Please enter your billing information again.');
        $subject->validate();
    }

    /**
     * The checkout session keeps one quote per website: the method each quote's billing information was saved under
     * is recorded and forgotten for that quote only
     */
    #[Group('Model')]
    public function testBillingCheckoutMethodIsRecordedPerQuote(): void
    {
        $quote = $this->createQuote(['checkout_method' => Subject::METHOD_GUEST]);
        $checkout = $this->createCheckoutSession([7 => Subject::METHOD_REGISTER]);
        $subject = $this->createSubject($quote, $checkout, false, true);

        $subject->recordBillingCheckoutMethod();
        self::assertSame(
            [7 => Subject::METHOD_REGISTER, self::QUOTE_ID => Subject::METHOD_GUEST],
            $checkout->getData('billing_checkout_method'),
        );
        $subject->validate();

        // choosing another method forgets only this quote's record
        self::assertSame([], $subject->saveCheckoutMethod(Subject::METHOD_REGISTER));
        self::assertSame([7 => Subject::METHOD_REGISTER], $checkout->getData('billing_checkout_method'));

        $subject->forgetBillingCheckoutMethod(7);
        self::assertNull($checkout->getData('billing_checkout_method'));
    }

    /**
     * Placing the order keeps the billing record: a payment declined after the order was placed, on a hosted
     * payment page, restores the quote, and the shopper places the order again without changing anything
     */
    #[Group('Model')]
    public function testSaveOrderKeepsBillingCheckoutMethod(): void
    {
        $billing = new Mage_Sales_Model_Quote_Address();
        $billing->setEmail('guest@example.com');

        $quote = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, [
            'getId'                 => self::QUOTE_ID,
            'validateMinimumAmount' => true,
            'getBillingAddress'     => $billing,
        ]);
        $quote->setCheckoutMethod(Subject::METHOD_GUEST)->setInventoryProcessed(true);
        $checkout = $this->createCheckoutSession(Subject::METHOD_GUEST);

        $service = $this->getMockBuilder(Mage_Sales_Model_Service_Quote::class)
            ->setConstructorArgs([$quote])
            ->onlyMethods(['submitAll', 'getOrder', 'getRecurringPaymentProfiles'])
            ->getMock();
        $service->expects(self::once())->method('submitAll')->willReturnSelf();
        $service->method('getOrder')->willReturn(null);
        $service->method('getRecurringPaymentProfiles')->willReturn([]);
        $subject = $this->createSubject($quote, $checkout, false, true, ['createQuoteService' => $service]);
        (new ReflectionProperty(Subject::class, '_checkoutSession'))->setValue($subject, $checkout);

        $subject->saveOrder();

        self::assertSame([self::QUOTE_ID => Subject::METHOD_GUEST], $checkout->getData('billing_checkout_method'));
        $subject->validate();
    }

    /**
     * The order is placed only as a guest or a new customer, and only with the checkout method the billing
     * information was saved under
     *
     * @param array<string, int|string>      $quoteData
     * @param null|array<int, string>|string $billingMethod
     */
    #[DataProvider('provideValidateCheckoutMethod')]
    #[Group('Model')]
    public function testValidateRefusesMethodNotSavedWithBilling(
        array $quoteData,
        bool $isLoggedIn,
        null|array|string $billingMethod,
        ?string $gotoSection,
    ): void {
        $quote = $this->createQuote($quoteData);
        $checkout = $this->createCheckoutSession($billingMethod);
        $subject = $this->createSubject($quote, $checkout, $isLoggedIn, true);

        if ($gotoSection === null) {
            $subject->validate();
            self::assertNull($checkout->getGotoSection());
            return;
        }

        try {
            $subject->validate();
            self::fail('The order must be refused.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame($gotoSection, $checkout->getGotoSection());
            self::assertSame(
                $gotoSection === 'login'
                    ? 'Please choose to register or to checkout as a guest'
                    : 'Your checkout method has changed. Please enter your billing information again.',
                $mageCoreException->getMessage(),
            );
        }
    }

    /**
     * The Minimum Order Amount is checked again when the order is placed, also for a logged-in customer
     */
    #[DataProvider('provideMinimumAmount')]
    #[Group('Model')]
    public function testValidateRefusesOrderBelowMinimumAmount(bool $isLoggedIn, bool $minimumAmountReached): void
    {
        $quote = $this->createQuote(['checkout_method' => Subject::METHOD_GUEST], $minimumAmountReached);
        $subject = $this->createSubject($quote, $this->createCheckoutSession(Subject::METHOD_GUEST), $isLoggedIn, true);

        if (!$minimumAmountReached) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('Subtotal must exceed minimum order amount');
        }

        $subject->validate();
        self::assertTrue($minimumAmountReached);
    }

    /**
     * @param array<string, int|string> $data
     */
    private function createQuote(array $data, bool $minimumAmountReached = true): Mage_Sales_Model_Quote&MockObject
    {
        $quote = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, [
            'getId'                 => self::QUOTE_ID,
            'save'                  => self::WILL_RETURN_SELF,
            'validateMinimumAmount' => $minimumAmountReached,
        ]);
        $quote->addData($data);

        return $quote;
    }

    /**
     * @param null|array<int, string>|string $billingMethod method the current quote's billing information was saved under, or the raw session value
     */
    private function createCheckoutSession(null|array|string $billingMethod = null): Mage_Checkout_Model_Session&MockObject
    {
        $checkout = $this->getMockWithCalledMethods(Mage_Checkout_Model_Session::class, [], null);
        if (is_string($billingMethod)) {
            $checkout->setData('billing_checkout_method', [self::QUOTE_ID => $billingMethod]);
        } elseif (is_array($billingMethod)) {
            $checkout->setData('billing_checkout_method', $billingMethod);
        }

        return $checkout;
    }

    /**
     * @param array<non-empty-string, mixed> $methods further methods to mock, with their return values
     */
    private function createSubject(
        Mage_Sales_Model_Quote $quote,
        Mage_Checkout_Model_Session $checkout,
        bool $isLoggedIn,
        bool $guestAllowed,
        array $methods = [],
    ): Subject {
        $customerSession = $this->getMockWithCalledMethods(Mage_Customer_Model_Session::class, [
            'isLoggedIn' => $isLoggedIn,
        ]);
        $helper = $this->getMockWithCalledMethods(Mage_Checkout_Helper_Data::class, [
            'isAllowedGuestCheckout' => $guestAllowed,
        ]);

        $subject = $this->getMockWithCalledMethods(Subject::class, [
            'getQuote'           => $quote,
            'getCheckout'        => $checkout,
            'getCustomerSession' => $customerSession,
        ] + $methods);
        (new ReflectionProperty(Subject::class, '_helper'))->setValue($subject, $helper);

        return $subject;
    }
}
