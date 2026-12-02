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
use Mage_Catalog_Model_Product;
use Mage_Checkout_Helper_Data;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Paypal_ExpressController as Subject;
use Mage_Paypal_Model_Express_CurrencyLock;
use Mage_Paypal_Model_Express_ShortcutState;
use Mage_Paypal_Model_Helper;
use Mage_Paypal_Model_Payment;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use ReflectionProperty;

final class ExpressControllerTest extends OpenMageTest
{
    private const CHECKOUT_HELPER_KEY = '_helper/checkout';

    private const PAYPAL_SINGLETON_KEYS = [
        '_singleton/paypal/helper',
        '_singleton/paypal/express_shortcutState',
        '_singleton/paypal/express_currencyLock',
    ];

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        require_once Mage::getModuleDir('controllers', 'Mage_Paypal') . '/ExpressController.php';
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Zend_Controller_Request_Http::setPost() writes to the superglobal
        $_POST = [];
        Mage::getSingleton('checkout/session')->unsetData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::CHECKOUT_HELPER_KEY);
        foreach (self::PAYPAL_SINGLETON_KEYS as $key) {
            Mage::unregister($key);
        }

        unset($_GET['form_key'], $_GET['token']);
        Mage::getSingleton('checkout/session')->unsetData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
        $_POST = [];
        parent::tearDown();
    }

    /**
     * @group Controller
     */
    public function testBuyNowChecksGuestCheckoutOnTheBuyNowQuote(): void
    {
        $product = $this->findSalableSimpleProduct();
        $checkedProductIds = [];
        $checkoutHelper = $this->getMockBuilder(Mage_Checkout_Helper_Data::class)
            ->onlyMethods(['isAllowedGuestCheckout'])
            ->getMock();
        $checkoutHelper->method('isAllowedGuestCheckout')->willReturnCallback(
            static function (Mage_Sales_Model_Quote $quote) use (&$checkedProductIds): bool {
                foreach ($quote->getAllVisibleItems() as $item) {
                    $checkedProductIds[] = (int) $item->getProductId();
                }

                return false;
            },
        );
        Mage::unregister(self::CHECKOUT_HELPER_KEY);
        Mage::register(self::CHECKOUT_HELPER_KEY, $checkoutHelper);

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $request = new Mage_Core_Controller_Request_Http('http://localhost/paypal/express/start');
        $request->setModuleName('paypal')->setControllerName('express')->setActionName('start');
        $request->setPost([
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
            'shortcut_context' => 'product',
            'product' => (string) $product->getId(),
            'qty' => '1',
        ]);
        $response = new Mage_Core_Controller_Response_Http();

        (new Subject($request, $response))->startAction();

        self::assertSame(403, $response->getHttpResponseCode());
        self::assertSame([(int) $product->getId()], $checkedProductIds);
        self::assertNull(
            Mage::getSingleton('checkout/session')->getData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID),
        );
    }

    /**
     * @group Controller
     */
    public function testApproveRefusesAGetRequestEvenWithAValidFormKey(): void
    {
        $this->registerShortcutAttempt('5O190127TN364715T');

        $response = $this->dispatchGet('approve', [
            'token' => '5O190127TN364715T',
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
        ]);

        self::assertStringContainsString('checkout/cart', $this->getRedirectLocation($response));
    }

    /**
     * @group Controller
     */
    public function testReturnFromPaypalRedirectsToAReviewUrlWithoutTheFormKey(): void
    {
        $this->registerShortcutAttempt('5O190127TN364715T');

        $location = $this->getRedirectLocation($this->dispatchGet('return', ['token' => '5O190127TN364715T']));

        self::assertStringContainsString('paypal/express/review', $location);
        self::assertStringContainsString('5O190127TN364715T', $location);
        self::assertStringNotContainsString('form_key', $location);
    }

    /**
     * @group Controller
     */
    public function testReviewNeedsNoFormKeyAndDoesNotCallPaypal(): void
    {
        $this->registerShortcutAttempt('5O190127TN364715T');

        $response = $this->dispatchGet('review', ['token' => '5O190127TN364715T']);

        self::assertStringNotContainsString('checkout/cart', $this->getRedirectLocation($response));
    }

    private function registerShortcutAttempt(string $orderId): void
    {
        $helper = $this->createMock(Mage_Paypal_Model_Helper::class);
        $helper->expects(self::never())->method('getApi');
        $state = $this->createMock(Mage_Paypal_Model_Express_ShortcutState::class);
        $state->method('getOrderId')->willReturn($orderId);

        foreach ([
            '_singleton/paypal/helper' => $helper,
            '_singleton/paypal/express_shortcutState' => $state,
            '_singleton/paypal/express_currencyLock' => $this->createMock(Mage_Paypal_Model_Express_CurrencyLock::class),
        ] as $key => $value) {
            Mage::unregister($key);
            Mage::register($key, $value);
        }
    }

    /**
     * @param 'approve'|'return'|'review' $action
     * @param array<string, string>       $query
     */
    private function dispatchGet(string $action, array $query): Mage_Core_Controller_Response_Http
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $request = new Mage_Core_Controller_Request_Http('http://localhost/paypal/express/' . $action);
        $request->setModuleName('paypal')->setControllerName('express')->setActionName($action);
        foreach ($query as $name => $value) {
            $_GET[$name] = $value;
        }

        $response = new Mage_Core_Controller_Response_Http();
        $subject = new Subject($request, $response);
        $quote = Mage::getModel('sales/quote')->setQuoteCurrencyCode('USD');
        (new ReflectionProperty($subject, '_quote'))->setValue($subject, $quote);
        match ($action) {
            'approve' => $subject->approveAction(),
            'return' => $subject->returnAction(),
            'review' => $subject->reviewAction(),
        };

        return $response;
    }

    private function getRedirectLocation(Mage_Core_Controller_Response_Http $response): string
    {
        foreach ($response->getHeaders() as $header) {
            if (strcasecmp((string) $header['name'], 'Location') === 0) {
                return (string) $header['value'];
            }
        }

        return '';
    }

    private function findSalableSimpleProduct(): Mage_Catalog_Model_Product
    {
        $collection = Mage::getModel('catalog/product')->getCollection()
            ->addAttributeToFilter('type_id', 'simple')
            ->addAttributeToFilter('status', 1)
            ->setPageSize(20);
        foreach ($collection as $candidate) {
            $product = Mage::getModel('catalog/product')->load($candidate->getId());
            if ($product->isSalable() && !$product->getRequiredOptions()) {
                return $product;
            }
        }

        self::markTestSkipped('No salable simple product without required options in this instance.');
    }
}
