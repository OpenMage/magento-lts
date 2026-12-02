<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Type;

use Mage;
use Mage_Checkout_Model_Type_Onepage as Subject;
use Mage_Checkout_Model_Session;
use Mage_Customer_Model_Session;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Type\OnepageTrait;
use OpenMage\Tests\Unit\Traits\ShippingRatesTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

final class OnepageTest extends OpenMageTest
{
    use OnepageTrait;
    use ShippingRatesTrait;

    /**
     * The onepage checkout must not call the deprecated Mage_Sales_Model_Quote::getCheckoutMethod()
     *
     * @param array<string, int|string> $quoteData
     * @group Model
     */
    #[DataProvider('provideQuoteData')]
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
     *
     * @group Model
     */
    #[DataProvider('provideShippingMethods')]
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
}
