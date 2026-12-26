<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Controllers;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Iterator;
use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Config;
use Mage_Paypal_Controller_Express_Abstract;
use Mage_Paypal_ExpressController;
use Mage_Paypal_Model_Config;
use Mage_Paypal_Model_Express_Checkout;
use Mage_Paypal_PayflowadvancedController;
use Mage_PaypalUk_ExpressController;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionProperty;

/**
 * The PayPal Express shipping options callback is called by PayPal without a customer session.
 * It must answer only for the active quote its signed URL names, and only while the method
 * sends shipping options to PayPal.
 */
#[Group('Controller')]
final class ShippingOptionsCallbackTest extends OpenMageTest
{
    private const QUOTE_ID = 42;

    private const RESPONSE_BODY = 'METHOD=CallbackResponse';

    private ?string $originalCryptKey = null;

    protected function setUp(): void
    {
        parent::setUp();
        $_GET = [];
        $_POST = [];
        $this->originalCryptKey = (string) $this->getConfig()->getNode('global/crypt/key');
        $this->getConfig()->setNode('global/crypt/key', 'shipping-options-callback-test-key');
    }

    protected function tearDown(): void
    {
        if ($this->originalCryptKey !== null) {
            $this->getConfig()->setNode('global/crypt/key', $this->originalCryptKey);
            $this->originalCryptKey = null;
        }

        $_GET = [];
        $_POST = [];
        parent::tearDown();
    }

    /**
     * @return Iterator<string, array{class-string<Mage_Paypal_Controller_Express_Abstract>, string}>
     */
    public static function provideControllers(): Iterator
    {
        yield 'PayPal Express' => [Mage_Paypal_ExpressController::class, Mage_Paypal_Model_Config::METHOD_WPP_EXPRESS];
        yield 'Payflow Express' => [Mage_PaypalUk_ExpressController::class, Mage_Paypal_Model_Config::METHOD_WPP_PE_EXPRESS];
        yield 'Payflow Advanced' => [Mage_Paypal_PayflowadvancedController::class, Mage_Paypal_Model_Config::METHOD_PAYFLOWADVANCED];
    }

    /**
     * @param class-string<Mage_Paypal_Controller_Express_Abstract> $class
     */
    #[DataProvider('provideControllers')]
    public function testSignedCallbackForActiveQuoteGetsShippingOptions(string $class, string $methodCode): void
    {
        $quote = $this->createQuote(self::QUOTE_ID, true);
        $request = $this->createRequest((string) self::QUOTE_ID, $this->sign($methodCode, self::QUOTE_ID));
        $subject = $this->createSubject($class, $request, $methodCode, $quote, true);

        $subject->shippingOptionsCallbackAction();

        self::assertSame(200, $subject->getResponse()->getHttpResponseCode());
        self::assertSame(self::RESPONSE_BODY, $subject->getResponse()->getBody());
        self::assertSame($quote, (new ReflectionProperty($subject, '_quote'))->getValue($subject));
    }

    /**
     * @return Iterator<string, array{(null|string), (null|string)}>
     */
    public static function provideBadSignatures(): Iterator
    {
        yield 'no signature' => [(string) self::QUOTE_ID, null];
        yield 'empty signature' => [(string) self::QUOTE_ID, ''];
        yield 'wrong signature' => [(string) self::QUOTE_ID, str_repeat('0', 64)];
        yield 'signature of another quote' => [(string) self::QUOTE_ID, 'quote:43'];
        yield 'signature of the other Express method' => [(string) self::QUOTE_ID, 'method'];
        yield 'signature under another key' => [(string) self::QUOTE_ID, 'key'];
        yield 'no quote id' => [null, 'quote:42'];
        yield 'quote id with suffix' => ['42abc', 'quote:42'];
        yield 'zero quote id' => ['0', 'quote:0'];
    }

    #[DataProvider('provideBadSignatures')]
    public function testUnsignedOrMissignedCallbackIsRefused(?string $quoteId, ?string $signature): void
    {
        foreach (self::provideControllers() as [$class, $methodCode]) {
            $otherMethod = $methodCode === Mage_Paypal_Model_Config::METHOD_WPP_EXPRESS
                ? Mage_Paypal_Model_Config::METHOD_WPP_PE_EXPRESS
                : Mage_Paypal_Model_Config::METHOD_WPP_EXPRESS;
            $value = match ($signature) {
                'quote:42' => $this->sign($methodCode, 42),
                'quote:43' => $this->sign($methodCode, 43),
                'quote:0' => $this->sign($methodCode, 0),
                'method' => $this->sign($otherMethod, self::QUOTE_ID),
                'key' => $this->signWithKey('another-key', $methodCode, self::QUOTE_ID),
                default => $signature,
            };

            $request = $this->createRequest($quoteId, $value);
            $subject = $this->createSubject($class, $request, $methodCode, null, false);

            $subject->shippingOptionsCallbackAction();

            $this->assertRefused($subject);
        }
    }

    /**
     * @return Iterator<string, array{(null|int), bool}>
     */
    public static function provideUnusableQuotes(): Iterator
    {
        yield 'quote not found' => [null, true];
        yield 'inactive quote' => [self::QUOTE_ID, false];
    }

    #[DataProvider('provideUnusableQuotes')]
    public function testCallbackForInactiveOrMissingQuoteIsRefused(?int $loadedId, bool $active): void
    {
        foreach (self::provideControllers() as [$class, $methodCode]) {
            $quote = new Mage_Sales_Model_Quote();
            $quote->setId($loadedId);
            $quote->setIsActive($active ? 1 : 0);
            $request = $this->createRequest((string) self::QUOTE_ID, $this->sign($methodCode, self::QUOTE_ID));
            $subject = $this->createSubject($class, $request, $methodCode, $quote, false);

            $subject->shippingOptionsCallbackAction();

            $this->assertRefused($subject);
        }
    }

    /**
     * @return Iterator<string, array{bool, string, string}>
     */
    public static function provideDisabledFeatures(): Iterator
    {
        yield 'method inactive' => [false, '1', '1'];
        yield 'line items off' => [true, '0', '1'];
        yield 'shipping options off' => [true, '1', '0'];
        yield 'shipping options not set' => [true, '1', ''];
    }

    #[DataProvider('provideDisabledFeatures')]
    public function testCallbackIsRefusedWhileShippingOptionsAreNotSent(
        bool $active,
        string $lineItems,
        string $transferShippingOptions
    ): void {
        foreach (self::provideControllers() as [$class, $methodCode]) {
            $request = $this->createRequest((string) self::QUOTE_ID, $this->sign($methodCode, self::QUOTE_ID));
            $subject = $this->createSubject(
                $class,
                $request,
                $methodCode,
                $this->createQuote(self::QUOTE_ID, true),
                false,
                $active,
                $lineItems,
                $transferShippingOptions,
            );

            $subject->shippingOptionsCallbackAction();

            $this->assertRefused($subject);
        }
    }

    private function assertRefused(Mage_Paypal_Controller_Express_Abstract $subject): void
    {
        self::assertSame(403, $subject->getResponse()->getHttpResponseCode());
        self::assertSame('', $subject->getResponse()->getBody());
        self::assertFalse((new ReflectionProperty($subject, '_quote'))->getValue($subject));
    }

    private function sign(string $methodCode, int $quoteId): string
    {
        $signature = Mage_Paypal_Model_Express_Checkout::getShippingOptionsCallbackSignature($methodCode, $quoteId);
        // Quote id 0 has no signature; send something that looks like one
        return $signature ?? str_repeat('a', 64);
    }

    private function signWithKey(string $key, string $methodCode, int $quoteId): string
    {
        $original = (string) $this->getConfig()->getNode('global/crypt/key');
        $this->getConfig()->setNode('global/crypt/key', $key);
        try {
            return $this->sign($methodCode, $quoteId);
        } finally {
            $this->getConfig()->setNode('global/crypt/key', $original);
        }
    }

    private function createQuote(int $id, bool $active): Mage_Sales_Model_Quote
    {
        $quote = new Mage_Sales_Model_Quote();
        $quote->setId($id);
        $quote->setIsActive($active ? 1 : 0);
        return $quote;
    }

    private function createRequest(?string $quoteId, ?string $signature): Mage_Core_Controller_Request_Http
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $request = new Mage_Core_Controller_Request_Http('http://localhost/paypal/express/shippingOptionsCallback');
        $request->setModuleName('paypal');
        $request->setControllerName('express');
        $request->setActionName('shippingOptionsCallback');
        if ($quoteId !== null) {
            $request->setParam('quote_id', $quoteId);
        }

        if ($signature !== null) {
            $request->setParam(Mage_Paypal_Model_Express_Checkout::SHIPPING_OPTIONS_CALLBACK_SIGNATURE, $signature);
        }

        $request->setPost('SHIPTOCOUNTRY', 'US');
        $request->setPost('SHIPTOZIP', '90210');
        return $request;
    }

    /**
     * @param  class-string<Mage_Paypal_Controller_Express_Abstract> $class
     * @return Mage_Paypal_Controller_Express_Abstract&MockObject
     */
    private function createSubject(
        string $class,
        Mage_Core_Controller_Request_Http $request,
        string $methodCode,
        ?Mage_Sales_Model_Quote $quote,
        bool $allowed,
        bool $active = true,
        string $lineItems = '1',
        string $transferShippingOptions = '1'
    ): Mage_Paypal_Controller_Express_Abstract {
        $subject = $this->getMockBuilder($class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods(['_initCheckout', 'loadShippingOptionsCallbackQuote'])
            ->getMock();

        $config = $this->getMockBuilder(Mage_Paypal_Model_Config::class)
            ->setConstructorArgs([[$methodCode]])
            ->onlyMethods(['isMethodActive'])
            ->getMock();
        $config->method('isMethodActive')->with($methodCode)->willReturn($active);
        (new ReflectionProperty(Mage_Paypal_Model_Config::class, '_config'))->setValue($config, [
            'line_items_enabled' => $lineItems,
            'transfer_shipping_options' => $transferShippingOptions,
        ]);
        (new ReflectionProperty(Mage_Paypal_Controller_Express_Abstract::class, '_config'))->setValue($subject, $config);

        if ($quote instanceof Mage_Sales_Model_Quote) {
            $subject->method('loadShippingOptionsCallbackQuote')->with(self::QUOTE_ID)->willReturn($quote);
        } else {
            $subject->expects(self::never())->method('loadShippingOptionsCallbackQuote');
        }

        if ($allowed) {
            $checkout = $this->createMock(Mage_Paypal_Model_Express_Checkout::class);
            $checkout->expects(self::once())->method('getShippingOptionsCallbackResponse')
                ->with(self::callback(static fn(array $params): bool => ($params['SHIPTOZIP'] ?? null) === '90210'))
                ->willReturn(self::RESPONSE_BODY);
            (new ReflectionProperty(Mage_Paypal_Controller_Express_Abstract::class, '_checkout'))->setValue($subject, $checkout);
            $subject->expects(self::once())->method('_initCheckout')->willReturn($checkout);
        } else {
            $subject->expects(self::never())->method('_initCheckout');
        }

        return $subject;
    }

    private function getConfig(): Mage_Core_Model_Config
    {
        $config = Mage::getConfig();
        self::assertInstanceOf(Mage_Core_Model_Config::class, $config);
        return $config;
    }
}
