<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Controllers;

use Mage;
use Mage_Checkout_Helper_Data;
use Mage_Checkout_Model_Type_Onepage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Paypal_Model_Checkout_Placement;
use Mage_Paypal_Model_Helper;
use Mage_Paypal_Model_Paypal;
use Mage_Paypal_PaymentController as Subject;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use ReflectionProperty;
use RuntimeException;

final class PaymentControllerTest extends OpenMageTest
{
    private const REGISTRY_KEYS = [
        '_helper/checkout',
        '_singleton/paypal/helper',
        '_singleton/paypal/checkout_placement',
        '_singleton/checkout/type_onepage',
    ];

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        require_once Mage::getModuleDir('controllers', 'Mage_Paypal') . '/PaymentController.php';
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Zend_Controller_Request_Http::setPost() writes to the superglobal
        $_POST = [];
        $this->register('_helper/checkout', $this->createCheckoutHelper([], true));
        $this->register('_singleton/paypal/helper', $this->createMock(Mage_Paypal_Model_Helper::class));
        $this->register('_singleton/paypal/checkout_placement', $this->createMock(Mage_Paypal_Model_Checkout_Placement::class));
    }

    protected function tearDown(): void
    {
        foreach (self::REGISTRY_KEYS as $key) {
            Mage::unregister($key);
        }

        $_POST = [];
        parent::tearDown();
    }

    /**
     * @group Controller
     */
    public function testCreateReportsWhyPaypalRefusedTheOrder(): void
    {
        $paypal = $this->createMock(Mage_Paypal_Model_Paypal::class);
        $paypal->method('create')->willReturn([
            'success' => false,
            'error' => 'Selected currency code (XYZ) is not supported by PayPal',
        ]);

        $response = $this->dispatchCreate([], $paypal);

        self::assertSame(
            ['success' => false, 'error' => 'Selected currency code (XYZ) is not supported by PayPal', 'message' => 'Selected currency code (XYZ) is not supported by PayPal'],
            $this->decodeBody($response),
        );
    }

    /**
     * @group Controller
     */
    public function testCreateTreatsAScalarAgreementAsNotAccepted(): void
    {
        $this->register('_helper/checkout', $this->createCheckoutHelper([1], true));

        $response = $this->dispatchCreate(['agreement' => '1']);

        self::assertSame(
            ['success' => false, 'message' => 'Please agree to all the terms and conditions before placing the order.'],
            $this->decodeBody($response),
        );
    }

    /**
     * @group Controller
     */
    public function testCreateSendsAGuestToLoginWhenGuestCheckoutIsOff(): void
    {
        $this->register('_helper/checkout', $this->createCheckoutHelper([], false));
        Mage::getSingleton('customer/session')->unsBeforeAuthUrl();

        $response = $this->dispatchCreate([]);

        $result = $this->decodeBody($response);
        self::assertIsArray($result);
        self::assertFalse($result['success']);
        self::assertStringContainsString('customer/account/login', (string) $result['redirect_url']);
        self::assertFalse($response->isRedirect());
        self::assertStringContainsString('checkout/onepage', (string) Mage::getSingleton('customer/session')->getBeforeAuthUrl());
    }

    /**
     * @group Controller
     */
    public function testCreateSendsAGuestWithoutACheckoutMethodToLoginWhenGuestCheckoutIsOff(): void
    {
        $this->register('_helper/checkout', $this->createCheckoutHelper([], false));
        $quote = $this->createQuote();
        $this->register('_singleton/checkout/type_onepage', (new Mage_Checkout_Model_Type_Onepage())->setQuote($quote));

        $paypal = $this->createMock(Mage_Paypal_Model_Paypal::class);
        $paypal->method('create')->willReturn(['success' => true]);

        $response = $this->dispatchCreate([], $paypal, $quote);

        $result = $this->decodeBody($response);
        self::assertIsArray($result);
        self::assertFalse($result['success']);
        self::assertStringContainsString('customer/account/login', (string) $result['redirect_url']);
        self::assertNull($quote->getData('checkout_method'));
    }

    /**
     * @group Controller
     */
    public function testCreateHidesTheTextOfAnUnexpectedError(): void
    {
        $paypal = $this->createMock(Mage_Paypal_Model_Paypal::class);
        $paypal->method('create')->willThrowException(new RuntimeException('SQLSTATE[HY000]: General error: 3057'));

        $body = $this->decodeBody($this->dispatchCreate([], $paypal));

        self::assertIsArray($body);
        self::assertFalse($body['success']);
        self::assertSame('An error occurred while processing your PayPal checkout. Please try again.', $body['message']);
    }

    /**
     * @group Controller
     */
    public function testProcessRejectsAMalformedOrderIdBeforeTheLock(): void
    {
        $placement = $this->createMock(Mage_Paypal_Model_Checkout_Placement::class);
        $placement->expects(self::never())->method('placeApprovedOrder');
        $this->register('_singleton/paypal/checkout_placement', $placement);

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $request = new Mage_Core_Controller_Request_Http('http://localhost/paypal/payment/process');
        $request->setModuleName('paypal')->setControllerName('payment')->setActionName('process');
        $request->setPost([
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
            'order_id' => str_repeat('A', 100),
        ]);
        $response = new Mage_Core_Controller_Response_Http();

        $subject = new Subject($request, $response);
        (new ReflectionProperty($subject, '_quote'))->setValue($subject, $this->createQuote());
        $subject->processAction();

        $body = $this->decodeBody($response);
        self::assertIsArray($body);
        self::assertFalse($body['success']);
    }

    /**
     * @param array<string, mixed> $post
     */
    private function dispatchCreate(array $post, ?Mage_Paypal_Model_Paypal $paypal = null, ?Mage_Sales_Model_Quote $quote = null): Mage_Core_Controller_Response_Http
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $request = new Mage_Core_Controller_Request_Http('http://localhost/paypal/payment/create');
        $request->setModuleName('paypal')->setControllerName('payment')->setActionName('create');
        $request->setPost(['form_key' => Mage::getSingleton('core/session')->getFormKey()] + $post);
        $response = new Mage_Core_Controller_Response_Http();

        $subject = new Subject($request, $response);
        (new ReflectionProperty($subject, '_quote'))->setValue($subject, $quote ?? $this->createQuote());
        if ($paypal instanceof Mage_Paypal_Model_Paypal) {
            (new ReflectionProperty($subject, '_paypal'))->setValue($subject, $paypal);
        }

        $subject->createAction();

        return $response;
    }

    private function decodeBody(Mage_Core_Controller_Response_Http $response): mixed
    {
        $body = $response->getBody();
        self::assertIsString($body);

        return json_decode($body, true);
    }

    private function createQuote(): Mage_Sales_Model_Quote
    {
        $quote = $this->getMockBuilder(Mage_Sales_Model_Quote::class)
            ->onlyMethods(['hasItems', 'save'])
            ->getMock();
        $quote->method('hasItems')->willReturn(true);
        $quote->setQuoteCurrencyCode('USD');

        return $quote;
    }

    /**
     * @param list<int> $requiredAgreementIds
     */
    private function createCheckoutHelper(array $requiredAgreementIds, bool $allowsGuests): Mage_Checkout_Helper_Data
    {
        $helper = $this->getMockBuilder(Mage_Checkout_Helper_Data::class)
            ->onlyMethods(['getRequiredAgreementIds', 'isAllowedGuestCheckout'])
            ->getMock();
        $helper->method('getRequiredAgreementIds')->willReturn($requiredAgreementIds);
        $helper->method('isAllowedGuestCheckout')->willReturn($allowsGuests);

        return $helper;
    }

    private function register(string $key, object $value): void
    {
        Mage::unregister($key);
        Mage::register($key, $value);
    }
}
