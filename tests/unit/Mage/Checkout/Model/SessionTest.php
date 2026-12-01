<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model;

use Mage;
use Mage_Checkout_Model_Session as Subject;
use Mage_Core_Model_Config;
use Mage_Customer_Model_Customer;
use Mage_Customer_Model_Session;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\SessionTrait;
use ReflectionProperty;

/**
 * Logging in recollects the cart with new shipping rates, so a rate quoted for the guest or the saved cart is not
 * kept for the merged cart.
 */
final class SessionTest extends OpenMageTest
{
    use SessionTrait;

    private const CUSTOMER_SESSION_KEY = '_singleton/customer/session';

    private mixed $previousCustomerSession = null;

    /**
     * @var array<string, mixed>
     */
    private array $previousClassNameCache = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousCustomerSession = Mage::registry(self::CUSTOMER_SESSION_KEY);

        $customerSession = $this->getPartialMockWithCalledMethods(Mage_Customer_Model_Session::class, [
            'getCustomerId' => 5,
            'getCustomer' => new Mage_Customer_Model_Customer(),
        ]);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        Mage::register(self::CUSTOMER_SESSION_KEY, $customerSession);

        // Mage::getModel('sales/quote') creates the fixture
        $cache = new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
        $this->previousClassNameCache = $cache->getValue(Mage::getConfig());
        $override = $this->previousClassNameCache;
        $override['global/models']['sales']['quote'] = SessionTestQuoteFixture::class;
        $cache->setValue(Mage::getConfig(), $override);

        SessionTestQuoteFixture::$shippingAddress = new Mage_Sales_Model_Quote_Address();
        SessionTestQuoteFixture::$calls = [];
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
            ->setValue(Mage::getConfig(), $this->previousClassNameCache);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        if ($this->previousCustomerSession !== null) {
            Mage::register(self::CUSTOMER_SESSION_KEY, $this->previousCustomerSession);
        }

        SessionTestQuoteFixture::$customerQuoteId = null;
        parent::tearDown();
    }

    /**
     * @group Model
     */
    public function testMergeRequestsNewShippingRates(): void
    {
        SessionTestQuoteFixture::$customerQuoteId = 20;
        $subject = $this->getPartialMockWithCalledMethods(Subject::class, [
            'getQuoteId' => 10,
            'getQuote' => $this->createMock(Mage_Sales_Model_Quote::class),
            'setQuoteId' => self::WILL_RETURN_SELF,
        ]);

        $subject->loadCustomerQuote();

        self::assertSame(['merge', 'collectTotals with new rates'], SessionTestQuoteFixture::$calls);
    }

    /**
     * Without a saved cart the guest cart becomes the customer's: the customer group can change its rates.
     *
     * @group Model
     */
    public function testGuestCartOfCustomerRequestsNewShippingRates(): void
    {
        SessionTestQuoteFixture::$customerQuoteId = null;
        $address = new Mage_Sales_Model_Quote_Address();
        $guestQuote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getBillingAddress', 'getShippingAddress', 'setCustomer', 'collectTotals', 'save']);
        $guestQuote->method('getBillingAddress')->willReturn(new Mage_Sales_Model_Quote_Address());
        $guestQuote->method('getShippingAddress')->willReturn($address);
        $guestQuote->method('setCustomer')->willReturnSelf();
        $guestQuote->expects(self::once())->method('collectTotals')->willReturnCallback(
            static function () use ($guestQuote, $address) {
                self::assertTrue($address->getCollectShippingRates());
                return $guestQuote;
            },
        );
        $guestQuote->method('save')->willReturnSelf();

        $subject = $this->getPartialMockWithCalledMethods(Subject::class, [
            'getQuoteId' => 10,
            'getQuote' => $guestQuote,
        ]);

        $subject->loadCustomerQuote();
    }
}
