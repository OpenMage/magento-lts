<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Controllers;

use Iterator;
use Mage;
use Mage_Checkout_Model_Session;
use Mage_Core_Block_Template;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Abstract;
use Mage_Paypal_Helper_Checkout;
use Mage_Paypal_Model_Config;
use Mage_Paypal_PayflowadvancedController;
use Mage_Paypal_PayflowController;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Order_Payment;
use Mage_Sales_Model_Resource_Order;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * The Payflow Link / Payments Advanced return URL is opened by the buyer's browser after PayPal
 * approved or declined the card. The order is still pending_payment until the silent post has
 * been processed, so the return must not cancel the order of an approved payment.
 *
 * @group Controller
 */
final class PayflowReturnUrlTest extends OpenMageTest
{
    private const ORDER_INCREMENT_ID = '100000001';

    private const SESSION_SINGLETON = '_singleton/checkout/session';

    private const ORDER_RESOURCE_SINGLETON = '_resource_singleton/sales/order';

    private const PAYPAL_CHECKOUT_HELPER = '_helper/paypal/checkout';

    private const DECLINED_MESSAGE = 'Payment has been declined. Please try again.';

    private Mage_Checkout_Model_Session&MockObject $session;

    protected function setUp(): void
    {
        parent::setUp();
        $_GET = [];
        $_POST = [];

        $this->session = $this->getMockBuilder(Mage_Checkout_Model_Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getLastRealOrder'])
            ->getMock();
        Mage::unregister(self::SESSION_SINGLETON);
        Mage::register(self::SESSION_SINGLETON, $this->session);
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::SESSION_SINGLETON);
        Mage::unregister(self::ORDER_RESOURCE_SINGLETON);
        Mage::unregister(self::PAYPAL_CHECKOUT_HELPER);
        $_GET = [];
        $_POST = [];
        parent::tearDown();
    }

    /**
     * @return Iterator<string, array{class-string<Mage_Paypal_PayflowadvancedController|Mage_Paypal_PayflowController>, string, (null|string), string, string, bool}>
     */
    public static function provideReturns(): Iterator
    {
        $controllers = [
            'Payflow Link' => [Mage_Paypal_PayflowController::class, Mage_Paypal_Model_Config::METHOD_PAYFLOWLINK],
            'Payments Advanced' => [Mage_Paypal_PayflowadvancedController::class, Mage_Paypal_Model_Config::METHOD_PAYFLOWADVANCED],
        ];
        $returns = [
            'approved, silent post not processed' => ['0', 'Approved', Mage_Sales_Model_Order::STATE_PENDING_PAYMENT, false],
            'held by the fraud filter' => ['126', 'Under review by Fraud Service', Mage_Sales_Model_Order::STATE_PAYMENT_REVIEW, false],
            'declined' => ['12', 'Declined', Mage_Sales_Model_Order::STATE_PENDING_PAYMENT, true],
            'no result' => [null, '', Mage_Sales_Model_Order::STATE_PENDING_PAYMENT, true],
        ];

        foreach ($controllers as $controllerName => [$class, $methodCode]) {
            foreach ($returns as $returnName => [$result, $message, $state, $cancel]) {
                yield $controllerName . ', ' . $returnName => [$class, $methodCode, $result, $message, $state, $cancel];
            }
        }
    }

    /**
     * @param class-string<Mage_Paypal_PayflowadvancedController|Mage_Paypal_PayflowController> $class
     * @dataProvider provideReturns
     */
    public function testReturnCancelsTheOrderOnlyForADeclinedPayment(
        string $class,
        string $methodCode,
        ?string $result,
        string $message,
        string $state,
        bool $cancel
    ): void {
        $order = $this->createOrder($methodCode, $state, $cancel ? $message : null);
        $helper = $this->getMockBuilder(Mage_Paypal_Helper_Checkout::class)
            ->onlyMethods(['restoreQuote'])
            ->getMock();
        $helper->expects($cancel ? self::once() : self::never())->method('restoreQuote')->willReturn(true);
        Mage::register(self::PAYPAL_CHECKOUT_HELPER, $helper);

        $this->session->setLastRealOrderId(self::ORDER_INCREMENT_ID);
        $this->session->method('getLastRealOrder')->willReturn($order);
        $nonce = $helper->getCancelNonce(self::ORDER_INCREMENT_ID);

        $request = $this->createRequest($nonce, $result, $message);
        $block = $this->getMockBuilder(Mage_Core_Block_Template::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['_toHtml'])
            ->getMock();
        $block->method('_toHtml')->willReturn('');
        $subject = $this->getMockBuilder($class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods(['_getIframeBlock'])
            ->getMock();
        $subject->method('_getIframeBlock')->willReturn($block);

        $subject->returnUrlAction();

        if ($cancel) {
            self::assertSame('payment', $block->getGotoSection());
            self::assertSame(self::DECLINED_MESSAGE, $block->getErrorMsg());
            self::assertNull($block->getGotoSuccessPage());
        } else {
            self::assertTrue($block->getGotoSuccessPage());
            self::assertNull($block->getErrorMsg());
            self::assertNull($this->session->getLastRealOrderId());
            self::assertSame($state, $order->getState());
        }
    }

    private function createOrder(string $methodCode, string $state, ?string $cancelComment): Mage_Sales_Model_Order
    {
        $data = [
            'entity_id' => 1,
            'increment_id' => self::ORDER_INCREMENT_ID,
            'quote_id' => 2,
            'state' => $state,
        ];

        $resource = $this->getMockBuilder(Mage_Sales_Model_Resource_Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['load'])
            ->getMock();
        $resource->method('load')->willReturnCallback(
            static function (Mage_Core_Model_Abstract $object, $value, $field = null) use ($resource, $data) {
                if ($field === 'increment_id' && (string) $value === self::ORDER_INCREMENT_ID) {
                    $object->addData($data);
                }

                return $resource;
            },
        );
        Mage::unregister(self::ORDER_RESOURCE_SINGLETON);
        Mage::register(self::ORDER_RESOURCE_SINGLETON, $resource);

        $payment = new Mage_Sales_Model_Order_Payment();
        $payment->setMethod($methodCode);

        $order = $this->createPartialMock(Mage_Sales_Model_Order::class, ['getPayment', 'registerCancellation', 'save']);
        $order->setIdFieldName('entity_id');
        $order->setData($data);
        $order->method('getPayment')->willReturn($payment);
        if ($cancelComment !== null) {
            $order->expects(self::once())->method('registerCancellation')->with($cancelComment)->willReturnSelf();
            $order->expects(self::once())->method('save')->willReturnSelf();
        } else {
            $order->expects(self::never())->method('registerCancellation');
            $order->expects(self::never())->method('save');
        }

        return $order;
    }

    private function createRequest(string $nonce, ?string $result, string $message): Mage_Core_Controller_Request_Http
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $request = new Mage_Core_Controller_Request_Http('http://localhost/paypal/payflow/returnUrl');
        $request->setModuleName('paypal');
        $request->setActionName('returnUrl');
        $request->setParam(Mage_Paypal_Helper_Checkout::CANCEL_NONCE_PARAM, $nonce);
        if ($result !== null) {
            $request->setQuery('RESULT', $result);
            $request->setQuery('RESPMSG', $message);
        }

        return $request;
    }
}
