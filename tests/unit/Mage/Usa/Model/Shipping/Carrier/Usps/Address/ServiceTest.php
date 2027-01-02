<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Usa\Model\Shipping\Carrier\Usps\Address;

use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Checkout_Model_Session;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Usa_Model_Shipping_Carrier_Usps_Address_Service as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Usa\Model\Shipping\Carrier\Usps\Address\ServiceTrait;

#[CoversMethod(Subject::class, 'isEnabled()')]
#[CoversMethod(Subject::class, 'applyCorrectionToQuote()')]
final class ServiceTest extends OpenMageTest
{
    use ServiceTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('usa/shipping_carrier_usps_address_service');
    }

    #[DoesNotPerformAssertions]
    #[Group('Model')]
    public function testIsEnabled(): void
    {
        self::$subject->isEnabled();
        self::markTestSkipped('');
    }

    /**
     * The corrected address gets new shipping rates instead of keeping the rates of the previous address.
     */
    #[Group('Model')]
    public function testApplyCorrectionToQuoteRequestsNewShippingRates(): void
    {
        $address = new Mage_Sales_Model_Quote_Address();
        $address->setCountryId('US')->setPostcode('90001');

        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getId', 'getShippingAddress', 'collectTotals', 'save']);
        $quote->method('getId')->willReturn(7);
        $quote->method('getShippingAddress')->willReturn($address);
        $quote->setTotalsCollectedFlag(true);
        $quote->expects(self::once())->method('collectTotals')->willReturnCallback(static function () use ($quote, $address) {
            self::assertTrue($address->getCollectShippingRates());
            self::assertFalse($quote->getTotalsCollectedFlag());
            return $quote;
        });
        $quote->expects(self::once())->method('save')->willReturnSelf();

        $session = $this->createPartialMock(Mage_Checkout_Model_Session::class, ['getQuote']);
        $session->method('getQuote')->willReturn($quote);

        $key = '_singleton/checkout/session';
        $previous = Mage::registry($key);
        Mage::unregister($key);
        Mage::register($key, $session);
        try {
            $result = self::$subject->applyCorrectionToQuote(['street1' => '1 Main St', 'postcode' => '99801']);
        } finally {
            Mage::unregister($key);
            if ($previous !== null) {
                Mage::register($key, $previous);
            }
        }

        self::assertTrue($result['success']);
        self::assertSame('99801', $address->getPostcode());
    }
}
