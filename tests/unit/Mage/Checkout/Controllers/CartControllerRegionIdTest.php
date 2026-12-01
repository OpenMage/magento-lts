<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Controllers;

use PHPUnit\Framework\MockObject\MockObject;
use Mage;
use Mage_Checkout_CartController as Subject;
use Mage_Checkout_Model_Cart;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Config;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;
use RuntimeException;

/**
 * The cart shipping estimate keeps the region id as an integer, so it cannot reach the region drop-down script
 * of checkout/cart/shipping.phtml as markup.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a
 * session, which the session refuses after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class CartControllerRegionIdTest extends OpenMageTest
{
    private const PAYLOAD = '"-alert(document.domain)-"';

    /** @var array<string, array<string, array<string, string>>> */
    private array $classNameCache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->classNameCache = $this->getClassNameCacheProperty()->getValue(Mage::getConfig());
        $cache = $this->classNameCache;
        $cache['global/models']['directory']['country'] = CartControllerCountryStub::class;
        $this->getClassNameCacheProperty()->setValue(Mage::getConfig(), $cache);
    }

    protected function tearDown(): void
    {
        $this->getClassNameCacheProperty()->setValue(Mage::getConfig(), $this->classNameCache);
        Mage::getSingleton('checkout/session')->unsetData('estimated_shipping_address_data');
        Mage::getSingleton('checkout/session')->unsetData('cart_coupon_code');
        parent::tearDown();
    }

    public static function provideRegionIds(): iterable
    {
        yield 'region id' => ['12', 12];
        yield 'integer' => [12, 12];
        yield 'script payload' => [self::PAYLOAD, null];
        yield 'number followed by markup' => ['12"><script>', null];
        yield 'empty' => ['', null];
        yield 'zero' => ['0', null];
        yield 'negative' => ['-3', null];
        yield 'array' => [['12'], null];
    }

    /**
     * @dataProvider provideRegionIds
     * @group Controller
     */
    public function testEstimatePostStoresIntegerRegionId(mixed $regionId, ?int $expected): void
    {
        $request = new Mage_Core_Controller_Request_Http('http://localhost/checkout/cart/estimatePost');
        $request->setActionName('estimatePost');
        $request->setParams([
            'country_id'        => 'US',
            'estimate_postcode' => '90210',
            'estimate_city'     => 'Beverly Hills',
            'region_id'         => $regionId,
        ]);

        $address = Mage::getModel('sales/quote_address');
        $quote = $this->createQuote($address);
        $quote->expects(self::once())->method('save');

        $subject = $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods(['_getQuote', '_goBack'])
            ->getMock();
        $subject->method('_getQuote')->willReturn($quote);

        $subject->estimatePostAction();

        self::assertSame($expected, $address->getData('region_id'));
        $sessionData = Mage::getSingleton('checkout/session')->getEstimatedShippingAddressData();
        self::assertSame($expected, $sessionData['region_id']);
    }

    /**
     * Estimates stored in the session before the upgrade may hold any string.
     *
     * @dataProvider provideRegionIds
     * @group Controller
     */
    public function testIndexAppliesIntegerRegionIdFromSession(mixed $regionId, ?int $expected): void
    {
        $session = Mage::getSingleton('checkout/session');
        $session->setEstimatedShippingAddressData([
            'country_id' => 'US',
            'postcode'   => '90210',
            'city'       => 'Beverly Hills',
            'region_id'  => $regionId,
            'region'     => '',
        ]);
        $session->setCartCouponCode('COUPON');

        $address = Mage::getModel('sales/quote_address');
        $quote = $this->createQuote($address);
        $quote->setItemsCount(1);

        $cart = $this->createPartialMock(Mage_Checkout_Model_Cart::class, ['getQuote', 'init', 'save']);
        $cart->method('getQuote')->willReturn($quote);
        // Stop after the estimate is applied; the rest of the action renders the cart page
        $cart->method('save')->willThrowException(new RuntimeException('estimate applied'));

        $request = new Mage_Core_Controller_Request_Http('http://localhost/checkout/cart');
        $request->setActionName('index');

        $subject = $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods(['_getCart'])
            ->getMock();
        $subject->method('_getCart')->willReturn($cart);

        try {
            $subject->indexAction();
            self::fail('Expected the cart to be saved');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('estimate applied', $runtimeException->getMessage());
        }

        self::assertSame($expected, $address->getData('region_id'));
    }

    /**
     * @return Mage_Sales_Model_Quote&MockObject
     */
    private function createQuote(Mage_Sales_Model_Quote_Address $address): Mage_Sales_Model_Quote
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getShippingAddress', 'save']);
        $quote->method('getShippingAddress')->willReturn($address);
        return $quote;
    }

    private function getClassNameCacheProperty(): ReflectionProperty
    {
        return new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
    }
}
