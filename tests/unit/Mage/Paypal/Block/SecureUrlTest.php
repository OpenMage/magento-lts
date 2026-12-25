<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Block;

use Iterator;
use Mage;
use Mage_Core_Model_Store;
use Mage_Paypal_Block_Express_Review;
use Mage_Paypal_Block_Express_Shortcut;
use Mage_Paypal_Block_Form;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\SeparateProcessErrorHandlerTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * The browser blocks a script on an https page from calling an http URL, so these URLs follow the current page
 */
final class SecureUrlTest extends OpenMageTest
{
    use SeparateProcessErrorHandlerTrait;

    private const HTTP = 'http://shop.test/';

    private const HTTPS = 'https://shop.test/';

    /**
     * @return Iterator<string, array{string, bool, string, string}>
     */
    public static function provideRequests(): Iterator
    {
        yield 'mixed base URLs, https request' => [self::HTTP, true, self::HTTPS, self::HTTPS];
        yield 'mixed base URLs, http request' => [self::HTTP, false, self::HTTP, self::HTTPS];
        yield 'https base URLs, https request' => [self::HTTPS, true, self::HTTPS, self::HTTPS];
        yield 'https base URLs behind a proxy that hides https' => [self::HTTPS, false, self::HTTPS, self::HTTPS];
    }

    /**
     * Base URLs are cached in the store and in the config, so each case gets its own process
     *
     * @group Block
     */
    #[DataProvider('provideRequests')]
    #[RunInSeparateProcess]
    public function testUrlScheme(string $unsecureBaseUrl, bool $isHttps, string $pageBaseUrl, string $reviewBaseUrl): void
    {
        $this->configureRequest($unsecureBaseUrl, $isHttps);

        $shortcut = (new Mage_Paypal_Block_Express_Shortcut())->getShortcutConfig();
        $review = new Mage_Paypal_Block_Express_Review();
        $payment = $this->getRenderedPaymentConfig();

        self::assertSame(
            [
                'start' => $pageBaseUrl . 'paypal/express/start/',
                'approve' => $pageBaseUrl . 'paypal/express/approve/',
                'cancel' => $pageBaseUrl . 'paypal/express/cancel/',
                'placeOrder' => $pageBaseUrl . 'paypal/express/placeOrder/',
                'saveShippingMethod' => $pageBaseUrl . 'paypal/express/saveShippingMethod/',
                'createOrder' => $pageBaseUrl . 'paypal/payment/create/',
                'capture' => $pageBaseUrl . 'paypal/payment/process/',
                'cancelPayment' => $pageBaseUrl . 'paypal/payment/cancel/',
                'review' => $reviewBaseUrl . 'paypal/express/review/token/ORDER/',
            ],
            [
                'start' => $shortcut['startUrl'],
                'approve' => $shortcut['approveUrl'],
                'cancel' => $shortcut['cancelUrl'],
                'placeOrder' => $review->getPlaceOrderUrl(),
                'saveShippingMethod' => $review->getSaveShippingMethodUrl(),
                'createOrder' => $payment['createOrderUrl'],
                'capture' => $payment['captureUrl'],
                'cancelPayment' => $payment['cancelUrl'],
                'review' => Mage::getUrl('paypal/express/review', ['token' => 'ORDER']),
            ],
        );
    }

    private function configureRequest(string $unsecureBaseUrl, bool $isHttps): void
    {
        unset($_SERVER['HTTP_X_FORWARDED_PROTO'], $_SERVER['SERVER_PORT']);
        $_SERVER['HTTPS'] = $isHttps ? 'on' : 'off';
        $_SESSION = [];

        $store = Mage::app()->getStore();
        $store->setConfig(Mage_Core_Model_Store::XML_PATH_UNSECURE_BASE_URL, $unsecureBaseUrl);
        $store->setConfig('web/unsecure/base_link_url', $unsecureBaseUrl);
        $store->setConfig(Mage_Core_Model_Store::XML_PATH_SECURE_BASE_URL, self::HTTPS);
        $store->setConfig('web/secure/base_link_url', self::HTTPS);
        $store->setConfig(Mage_Core_Model_Store::XML_PATH_SECURE_IN_FRONTEND, '1');
        $store->setConfig(Mage_Core_Model_Store::XML_PATH_USE_REWRITES, '1');
        $store->setConfig(Mage_Core_Model_Store::XML_PATH_STORE_IN_URL, '0');
    }

    /**
     * @return array<string, mixed>
     */
    private function getRenderedPaymentConfig(): array
    {
        $quote = Mage::getModel('sales/quote');
        $block = new Mage_Paypal_Block_Form();
        $block->setLayout(Mage::app()->getLayout())
            ->setArea('frontend')
            ->setMethod(Mage::getModel('paypal/paypal')->setInfoInstance($quote->getPayment()));

        self::assertSame(1, preg_match('/new PayPalPayment\(\s*(\{.*\})\);/s', $block->toHtml(), $matches));

        return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    }
}
