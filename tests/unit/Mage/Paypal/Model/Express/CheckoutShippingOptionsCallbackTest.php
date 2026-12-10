<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model\Express;

use Mage;
use Mage_Core_Model_Config;
use Mage_Core_Model_Logger;
use Mage_Customer_Model_Session;
use Mage_Paypal_Model_Api_Nvp;
use Mage_Paypal_Model_Config;
use Mage_Paypal_Model_Express_Checkout as Subject;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Item;
use Mage_Sales_Model_Quote_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionProperty;
use Varien_Object;

/**
 * The shipping options callback URL that start() sends to PayPal is signed for its quote and method.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 * @group Model
 */
final class CheckoutShippingOptionsCallbackTest extends OpenMageTest
{
    private const KEY = 'shipping-options-callback-test-key';

    private const EXPRESS = Mage_Paypal_Model_Config::METHOD_WPP_EXPRESS;

    private ?string $originalCryptKey = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalCryptKey = (string) $this->getConfig()->getNode('global/crypt/key');
        $this->getConfig()->setNode('global/crypt/key', self::KEY);
    }

    protected function tearDown(): void
    {
        if ($this->originalCryptKey !== null) {
            $this->getConfig()->setNode('global/crypt/key', $this->originalCryptKey);
        }

        Mage::unregister('_singleton/core/logger');
        parent::tearDown();
    }

    /**
     * start() sends PayPal the signed callback URL with the shipping options
     */
    public function testStartSendsSignedCallbackUrlWithShippingOptions(): void
    {
        $option = new Varien_Object(['is_default' => true, 'name' => 'Flat Rate', 'code' => 'flatrate_flatrate', 'amount' => 5.0]);
        [$subject, $api] = $this->createStartSubject([$option]);

        self::assertSame('EC-TOKEN', $subject->start('https://example.com/return', 'https://example.com/cancel'));

        $url = $api->getData('shipping_options_callback_url');
        self::assertIsString($url);
        self::assertSame($subject->getShippingOptionsCallbackUrl(), $url);
        self::assertStringContainsString('/' . Subject::SHIPPING_OPTIONS_CALLBACK_SIGNATURE . '/', $url);
        self::assertSame([$option], $api->getData('shipping_options'));
    }

    /**
     * Without a URL that can be signed, start() sends PayPal neither a callback URL nor shipping options, and PayPal
     * offers the shipping method the customer chose in the store
     */
    public function testStartSendsNoCallbackUrlOrShippingOptionsWhenTheUrlCannotBeSigned(): void
    {
        $this->getConfig()->setNode('global/crypt/key', '');
        [$subject, $api] = $this->createStartSubject(null);

        self::assertSame('EC-TOKEN', $subject->start('https://example.com/return', 'https://example.com/cancel'));

        self::assertNull($api->getData('shipping_options_callback_url'));
        self::assertNull($api->getData('shipping_options'));
    }

    /**
     * The callback's signature, a credential for the quote, is left out of the payment log, which is always written
     */
    public function testCallbackLogLeavesOutTheSignature(): void
    {
        $signature = (string) Subject::getShippingOptionsCallbackSignature(self::EXPRESS, 42);
        $logged = [];
        $logger = $this->createPartialMock(Mage_Core_Model_Logger::class, ['log']);
        $logger->method('log')->willReturnCallback(static function (mixed $message) use (&$logged): void {
            $logged[] = $message;
        });
        Mage::unregister('_singleton/core/logger');
        Mage::register('_singleton/core/logger', $logger);

        $quote = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, [
            'getShippingAddress' => new Mage_Sales_Model_Quote_Address(),
        ]);
        $api = $this->getMockWithCalledMethods(Mage_Paypal_Model_Api_Nvp::class, [
            'prepareShippingOptionsCallbackAddress' => false,
            'formatShippingOptionsCallback'         => 'METHOD=CallbackResponse',
        ]);
        $subject = new Subject([
            'quote' => $quote,
            'config' => Mage::getModel('paypal/config', [self::EXPRESS]),
            'session' => $this->createMock(Mage_Customer_Model_Session::class),
        ]);
        (new ReflectionProperty(Subject::class, '_api'))->setValue($subject, $api);

        $response = $subject->getShippingOptionsCallbackResponse([
            'quote_id' => '42',
            Subject::SHIPPING_OPTIONS_CALLBACK_SIGNATURE => $signature,
            'SHIPTOZIP' => '90210',
        ]);

        self::assertSame('METHOD=CallbackResponse', $response);
        self::assertCount(1, $logged);
        self::assertIsArray($logged[0]);
        self::assertSame('****', $logged[0]['request'][Subject::SHIPPING_OPTIONS_CALLBACK_SIGNATURE]);
        self::assertSame('90210', $logged[0]['request']['SHIPTOZIP']);
        self::assertStringNotContainsString($signature, (string) json_encode($logged));
    }

    public function testSignatureIsBoundToQuoteMethodAndKey(): void
    {
        $signature = Subject::getShippingOptionsCallbackSignature(self::EXPRESS, 42);

        self::assertIsString($signature);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $signature);
        self::assertSame($signature, Subject::getShippingOptionsCallbackSignature(self::EXPRESS, 42));
        self::assertNotSame($signature, Subject::getShippingOptionsCallbackSignature(self::EXPRESS, 43));
        self::assertNotSame(
            $signature,
            Subject::getShippingOptionsCallbackSignature(Mage_Paypal_Model_Config::METHOD_WPP_PE_EXPRESS, 42),
        );

        $this->getConfig()->setNode('global/crypt/key', 'another-key');
        self::assertNotSame($signature, Subject::getShippingOptionsCallbackSignature(self::EXPRESS, 42));
    }

    public function testNoSignatureWithoutEncryptionKeyOrQuoteId(): void
    {
        self::assertNull(Subject::getShippingOptionsCallbackSignature(self::EXPRESS, 0));

        $this->getConfig()->setNode('global/crypt/key', '');
        self::assertNull(Subject::getShippingOptionsCallbackSignature(self::EXPRESS, 42));
        self::assertFalse(Subject::isValidShippingOptionsCallbackSignature(self::EXPRESS, 42, ''));
        self::assertNull($this->createSubject(42)->getShippingOptionsCallbackUrl());
    }

    public function testSignatureCheck(): void
    {
        $signature = Subject::getShippingOptionsCallbackSignature(self::EXPRESS, 42);

        self::assertTrue(Subject::isValidShippingOptionsCallbackSignature(self::EXPRESS, 42, $signature));
        self::assertFalse(Subject::isValidShippingOptionsCallbackSignature(self::EXPRESS, 43, $signature));
        self::assertFalse(Subject::isValidShippingOptionsCallbackSignature(Mage_Paypal_Model_Config::METHOD_WPP_PE_EXPRESS, 42, $signature));
        self::assertFalse(Subject::isValidShippingOptionsCallbackSignature(self::EXPRESS, 42, null));
        self::assertFalse(Subject::isValidShippingOptionsCallbackSignature(self::EXPRESS, 42, ''));
        self::assertFalse(Subject::isValidShippingOptionsCallbackSignature(self::EXPRESS, 42, [$signature]));
        self::assertFalse(Subject::isValidShippingOptionsCallbackSignature(self::EXPRESS, 42, strtoupper((string) $signature)));
    }

    public function testCallbackUrlCarriesQuoteIdAndItsSignature(): void
    {
        $url = $this->createSubject(42)->getShippingOptionsCallbackUrl();

        self::assertIsString($url);
        self::assertStringContainsString('/quote_id/42/', $url);
        $signature = preg_match('#/' . Subject::SHIPPING_OPTIONS_CALLBACK_SIGNATURE . '/([0-9a-f]{64})/#', $url, $matches) === 1
            ? $matches[1] : null;
        self::assertNotNull($signature);
        self::assertTrue(Subject::isValidShippingOptionsCallbackSignature(self::EXPRESS, 42, $signature));
    }

    private function createSubject(int $quoteId): Subject
    {
        $quote = new Mage_Sales_Model_Quote();
        $quote->setId($quoteId);

        return new Subject([
            'quote' => $quote,
            'config' => Mage::getModel('paypal/config', [self::EXPRESS]),
            'session' => $this->createMock(Mage_Customer_Model_Session::class),
        ]);
    }

    /**
     * Express checkout ready to start for a quote with one item, with a mocked PayPal API
     *
     * @param  null|list<Varien_Object>                                        $shippingOptions shipping options of the quote, null if they must not be prepared
     * @return array{MockObject&Subject, Mage_Paypal_Model_Api_Nvp&MockObject}
     */
    private function createStartSubject(?array $shippingOptions): array
    {
        $item = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Item::class, ['isNominal' => false]);
        $item->addData(['qty' => 1, 'base_calculation_price' => 10.0, 'base_row_total' => 10.0, 'name' => 'Item', 'sku' => 'item']);

        $address = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Address::class, ['validate' => ['incomplete']]);
        $address->addData(['base_tax_amount' => 0.0, 'base_shipping_amount' => 0.0, 'base_discount_amount' => 0.0]);

        $quote = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, [
            'collectTotals'                   => self::WILL_RETURN_SELF,
            'reserveOrderId'                  => self::WILL_RETURN_SELF,
            'save'                            => self::WILL_RETURN_SELF,
            'getShippingAddress'              => $address,
            'getPayment'                      => $this->getMockWithCalledMethods(Mage_Sales_Model_Quote_Payment::class, ['save' => self::WILL_RETURN_SELF]),
            'getAllItems'                     => [$item],
            'hasNominalItems'                 => false,
            'prepareRecurringPaymentProfiles' => [],
            'getId'                           => 42,
            'getIsVirtual'                    => 0,
        ]);
        $quote->addData([
            'grand_total' => 10.0,
            'base_grand_total' => 10.0,
            'base_subtotal' => 10.0,
            'base_currency_code' => 'USD',
            'reserved_order_id' => '100000042',
        ]);

        $config = $this->getMockBuilder(Mage_Paypal_Model_Config::class)
            ->setConstructorArgs([[self::EXPRESS]])
            ->onlyMethods(['getMerchantCountry', 'exportExpressCheckoutStyleSettings', 'getPayPalBasicStartUrl'])
            ->getMock();
        $config->method('getMerchantCountry')->willReturn('US');
        $config->method('getPayPalBasicStartUrl')->willReturn('https://www.paypal.com/start');
        (new ReflectionProperty(Mage_Paypal_Model_Config::class, '_config'))->setValue($config, [
            'line_items_enabled' => '1',
            'transfer_shipping_options' => '1',
            'solution_type' => Mage_Paypal_Model_Config::EC_SOLUTION_TYPE_MARK,
            'payment_action' => Mage_Paypal_Model_Config::PAYMENT_ACTION_AUTH,
            'require_billing_address' => (string) Mage_Paypal_Model_Config::REQUIRE_BILLING_ADDRESS_NO,
        ]);

        $api = $this->getMockWithCalledMethods(Mage_Paypal_Model_Api_Nvp::class, ['callSetExpressCheckout' => null]);
        // what SetExpressCheckout imports from PayPal's response
        $api->setToken('EC-TOKEN');

        $subject = $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([[
                'quote' => $quote,
                'config' => $config,
                'session' => $this->createMock(Mage_Customer_Model_Session::class),
            ]])
            ->onlyMethods(['_prepareShippingOptions'])
            ->getMock();
        if ($shippingOptions === null) {
            $subject->expects(self::never())->method('_prepareShippingOptions');
        } else {
            $subject->expects(self::once())->method('_prepareShippingOptions')->willReturn($shippingOptions);
        }

        (new ReflectionProperty(Subject::class, '_api'))->setValue($subject, $api);

        return [$subject, $api];
    }

    private function getConfig(): Mage_Core_Model_Config
    {
        $config = Mage::getConfig();
        self::assertInstanceOf(Mage_Core_Model_Config::class, $config);
        return $config;
    }
}
