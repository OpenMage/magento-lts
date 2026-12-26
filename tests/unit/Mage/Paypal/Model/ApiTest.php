<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model;

use Mage;
use Mage_Paypal_Model_Api as Subject;
use Mage_Paypal_Model_Config;
use Mage_Sales_Model_Order;
use OpenMage\Tests\Unit\OpenMageTest;
use PaypalServerSdkLib\Authentication\ClientCredentialsAuthManager;
use PaypalServerSdkLib\Controllers\OrdersController;
use PaypalServerSdkLib\Controllers\PaymentsController;
use PaypalServerSdkLib\Http\ApiResponse;
use PaypalServerSdkLib\Models\OAuthToken;
use PaypalServerSdkLib\PaypalServerSdkClient;

final class ApiTest extends OpenMageTest
{
    /**
     * @return iterable<string, array{string, string, callable(Subject, Mage_Sales_Model_Order): mixed}>
     */
    public static function provideMoneyMovingCalls(): iterable
    {
        yield 'authorize order' => ['orders', 'authorizeOrder', static fn(Subject $api, Mage_Sales_Model_Order $order) => $api->authorizeOrder('ORDER-1', $order)];
        yield 'capture order' => ['orders', 'captureOrder', static fn(Subject $api, Mage_Sales_Model_Order $order) => $api->captureOrder('ORDER-1', $order)];
        yield 'reauthorize' => ['payments', 'reauthorizePayment', static fn(Subject $api, Mage_Sales_Model_Order $order) => $api->reAuthorizeOrder('AUTH-1', $order)];
        yield 'capture authorization' => ['payments', 'captureAuthorizedPayment', static fn(Subject $api, Mage_Sales_Model_Order $order) => $api->captureAuthorizedPayment('AUTH-1', $order)];
        yield 'refund' => ['payments', 'refundCapturedPayment', static fn(Subject $api, Mage_Sales_Model_Order $order) => $api->refundCapturedPayment('CAP-1', 5.0, 'USD', $order)];
        yield 'void' => ['payments', 'voidPayment', static fn(Subject $api, Mage_Sales_Model_Order $order) => $api->voidPayment('AUTH-1', $order)];
    }

    /**
     * @dataProvider provideMoneyMovingCalls
     * @param callable(Subject, Mage_Sales_Model_Order): mixed $call
     * @group Model
     */
    public function testMoneyMovingCallsSendAFreshPaypalRequestId(string $controller, string $sdkMethod, callable $call): void
    {
        $sent = [];
        $controllerMock = $this->createMock($controller === 'orders' ? OrdersController::class : PaymentsController::class);
        $controllerMock->method($sdkMethod)->willReturnCallback(function (array $options) use (&$sent): ApiResponse {
            $sent[] = $options;
            return $this->createMock(ApiResponse::class);
        });

        $client = $this->createMock(PaypalServerSdkClient::class);
        $client->method($controller === 'orders' ? 'getOrdersController' : 'getPaymentsController')->willReturn($controllerMock);

        $api = $this->getMockBuilder(Subject::class)->onlyMethods(['getClient'])->getMock();
        $api->method('getClient')->willReturn($client);

        $order = Mage::getModel('sales/order');
        $call($api, $order);
        $call($api, $order);

        self::assertCount(2, $sent);
        self::assertIsString($sent[0]['paypalRequestId'] ?? null);
        self::assertNotSame('', $sent[0]['paypalRequestId']);
        self::assertNotSame($sent[0]['paypalRequestId'], $sent[1]['paypalRequestId'] ?? null);
    }

    /**
     * @group Model
     */
    public function testCaptureOrderKeepsACallerSuppliedRequestId(): void
    {
        $sent = [];
        $orders = $this->createMock(OrdersController::class);
        $orders->method('captureOrder')->willReturnCallback(function (array $options) use (&$sent): ApiResponse {
            $sent[] = $options;
            return $this->createMock(ApiResponse::class);
        });

        $client = $this->createMock(PaypalServerSdkClient::class);
        $client->method('getOrdersController')->willReturn($orders);

        $api = $this->getMockBuilder(Subject::class)->onlyMethods(['getClient'])->getMock();
        $api->method('getClient')->willReturn($client);

        $api->captureOrder('ORDER-1', Mage::getModel('sales/order'), 'REQ-1');

        self::assertSame('REQ-1', $sent[0]['paypalRequestId'] ?? null);
    }

    /**
     * @group Model
     */
    public function testAccessTokenIsFetchedOnceAndCachedEncrypted(): void
    {
        $clientId = 'client-' . bin2hex(random_bytes(8));
        $config = $this->createMock(Mage_Paypal_Model_Config::class);
        $config->method('getApiCredentials')->willReturn(['client_id' => $clientId, 'client_secret' => 'secret']);
        $config->method('isSandbox')->willReturn(true);
        Mage::unregister('_singleton/paypal/config');
        Mage::register('_singleton/paypal/config', $config);

        $token = new OAuthToken('ACCESS-TOKEN-1', 'Bearer');
        $token->setExpiresIn(32400);

        $auth = $this->createMock(ClientCredentialsAuthManager::class);
        $auth->expects(self::once())->method('fetchToken')->willReturn($token);
        $client = $this->createMock(PaypalServerSdkClient::class);
        $client->method('getClientCredentialsAuth')->willReturn($auth);

        try {
            $first = $this->getMockBuilder(Subject::class)->onlyMethods(['getClient'])->getMock();
            $first->method('getClient')->willReturn($client);
            $second = $this->getMockBuilder(Subject::class)->onlyMethods(['getClient'])->getMock();
            $second->method('getClient')->willReturn($client);

            self::assertSame('ACCESS-TOKEN-1', $first->getAccessToken());
            self::assertSame('ACCESS-TOKEN-1', $second->getAccessToken());

            $cacheKey = 'paypal_access_token_' . hash('sha256', $clientId . '|sandbox');
            $cached = Mage::app()->loadCache($cacheKey);
            self::assertIsString($cached);
            self::assertStringNotContainsString('ACCESS-TOKEN-1', $cached);
            Mage::app()->removeCache($cacheKey);
        } finally {
            Mage::unregister('_singleton/paypal/config');
        }
    }
}
