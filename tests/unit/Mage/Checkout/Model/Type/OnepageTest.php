<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Type;

use Mage_Checkout_Model_Type_Onepage as Subject;
use Mage_Checkout_Model_Session;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Type\OnepageTrait;
use OpenMage\Tests\Unit\Traits\ShippingRatesTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class OnepageTest extends OpenMageTest
{
    use OnepageTrait;
    use ShippingRatesTrait;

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
