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
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Paypal_Model_Config;
use Mage_Paypal_WebhookController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;

final class WebhookControllerTest extends OpenMageTest
{
    private const CONFIG_KEY = '_singleton/paypal/config';

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        require_once Mage::getModuleDir('controllers', 'Mage_Paypal') . '/WebhookController.php';
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::CONFIG_KEY);
        parent::tearDown();
    }

    /**
     * @group Controller
     */
    public function testARefusedWebhookLeavesTheReasonInThePaypalLog(): void
    {
        $config = $this->createMock(Mage_Paypal_Model_Config::class);
        $config->method('isWebhookEnabled')->willReturn(true);
        $config->method('getWebhookId')->willReturn('WH-123');
        Mage::unregister(self::CONFIG_KEY);
        Mage::register(self::CONFIG_KEY, $config);

        $headers = [
            'PAYPAL-AUTH-ALGO'         => 'none',
            'PAYPAL-CERT-URL'          => 'https://api-m.paypal.com/v1/notifications/certs/CERT-1',
            'PAYPAL-TRANSMISSION-ID'   => 'transmission-id',
            'PAYPAL-TRANSMISSION-SIG'  => 'signature',
            'PAYPAL-TRANSMISSION-TIME' => gmdate('Y-m-d\TH:i:s\Z'),
        ];
        $request = $this->getMockBuilder(Mage_Core_Controller_Request_Http::class)
            ->onlyMethods(['isPost', 'getRawBody', 'getHeader'])
            ->getMock();
        $request->method('isPost')->willReturn(true);
        $request->method('getRawBody')->willReturn('{"id":"WH-EVENT-1","event_type":"PAYMENT.CAPTURE.COMPLETED"}');
        $request->method('getHeader')->willReturnCallback(static fn(string $name): string => $headers[$name] ?? '');

        $logFile = Mage::getBaseDir('log') . DS . 'paypal.log';
        $sizeBefore = is_file($logFile) ? (int) filesize($logFile) : 0;

        $response = new Mage_Core_Controller_Response_Http();
        (new Subject($request, $response))->indexAction();

        self::assertSame(400, $response->getHttpResponseCode());
        clearstatcache();
        $logged = (string) file_get_contents($logFile, false, null, $sizeBefore);
        self::assertStringContainsString('Unsupported PayPal webhook signature algorithm.', $logged);
    }
}
