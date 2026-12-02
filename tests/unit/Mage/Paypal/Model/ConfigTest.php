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
use Mage_Paypal_Model_Config as Subject;
use Mage_Paypal_Model_System_Config_Source_FundingSources;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\ConfigTrait;

final class ConfigTest extends OpenMageTest
{
    use ConfigTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('paypal/config');
    }

    /**
     * @dataProvider provideApiTimeoutData
     */
    public function testGetApiTimeout(int $expectedResult, string $value): void
    {
        $this->setPaypalConfig('api_timeout', $value);

        self::assertSame($expectedResult, self::$subject->getApiTimeout());
    }

    /**
     * @dataProvider provideGetRetryConfigurationData
     * @param array{
     *     enabled: bool,
     *     number_of_retries: int,
     *     retry_interval: float,
     *     backoff_factor: float,
     *     maximum_retry_wait_time: int,
     *     retry_on_timeout: bool,
     *     http_status_codes: int[],
     *     http_methods: string[]
     * } $expectedResult
     * @param array<string, string> $configValues
     */
    public function testGetRetryConfiguration(array $expectedResult, array $configValues): void
    {
        foreach ($configValues as $field => $value) {
            $this->setPaypalConfig($field, $value);
        }

        self::assertSame($expectedResult, self::$subject->getRetryConfiguration());
    }

    /**
     * @dataProvider provideButtonTypeData
     * @group Model
     */
    public function testGetButtonType(string $expectedResult, string $label): void
    {
        $this->setPaypalConfig('button_label', $label);

        self::assertSame($expectedResult, self::$subject->getButtonType());
    }

    /**
     * @group Model
     */
    public function testGetSdkConfig(): void
    {
        $this->setPaypalConfig('sandbox_mode', '1');
        $this->setPaypalConfig('debug', '0');
        $this->setPaypalConfig('button_label', 'pay');
        $this->setPaypalConfig('funding_sources', 'paylater');

        $config = self::$subject->getSdkConfig(Subject::PAGE_TYPE_CART, 'USD', 42.5);

        self::assertSame('https://www.sandbox.paypal.com/web-sdk/v6/core', $config['sdkUrl']);
        self::assertSame(Subject::PAGE_TYPE_CART, $config['pageType']);
        self::assertSame('USD', $config['currencyCode']);
        self::assertSame('42.50', $config['amount']);
        self::assertSame('pay', $config['buttonType']);
        self::assertSame(
            [
                ['source' => 'paypal', 'label' => 'PayPal', 'tag' => 'paypal-button', 'session' => 'createPayPalOneTimePaymentSession', 'component' => '', 'fields' => []],
                ['source' => 'paylater', 'label' => 'Pay Later', 'tag' => 'paypal-pay-later-button', 'session' => 'createPayLaterOneTimePaymentSession', 'component' => '', 'fields' => []],
            ],
            $config['buttons'],
        );
        self::assertSame('', $config['testBuyerCountry']);
        self::assertStringNotContainsString('_', $config['locale']);
    }

    /**
     * A local payment method serves its own currencies and billing countries, needs the billing address of
     * the checkout, and PayPal completes its order on approval, which an authorization cannot follow.
     *
     * @dataProvider provideLocalPaymentMethodData
     * @group Model
     */
    public function testLocalPaymentMethodIsOfferedOnlyWhereItWorks(string $pageType, string $currency, string $country, string $paymentAction, bool $expectedResult): void
    {
        $this->setPaypalConfig('sandbox_mode', '1');
        $this->setPaypalConfig('payment_action', $paymentAction);
        $this->setPaypalConfig('funding_sources', 'eps');
        self::registerLocalPaymentMethod();

        try {
            $offered = array_key_exists('eps', self::$subject->getFundingSourcesFor($pageType, $currency, $country));
            $normalized = self::$subject->normalizeFundingSource('eps', $pageType, $currency, $country);
            $buttons = self::$subject->getSdkConfig($pageType, $currency, 10.0, null, $country)['buttons'];
        } finally {
            self::unregisterLocalPaymentMethod();
        }

        self::assertSame($expectedResult, $offered);
        self::assertSame($expectedResult ? 'eps' : 'paypal', $normalized);
        $button = ['source' => 'eps', 'label' => 'EPS', 'tag' => 'eps-button', 'session' => 'createEpsOneTimePaymentSession', 'component' => 'eps-payments', 'fields' => ['name']];
        $expectedResult ? self::assertContains($button, $buttons) : self::assertNotContains($button, $buttons);
    }

    /**
     * @group Model
     */
    public function testGetSdkConfigLetsTheCallerChooseTheButtonType(): void
    {
        $this->setPaypalConfig('button_label', 'pay');

        $config = self::$subject->getSdkConfig(Subject::PAGE_TYPE_PRODUCT, 'EUR', null, Subject::BUTTON_LABEL_BUYNOW);

        self::assertSame(Subject::BUTTON_LABEL_BUYNOW, $config['buttonType']);
        self::assertSame('', $config['amount']);
    }

    /**
     * The request names the funding source, so only one the store offers may reach the PayPal order.
     *
     * @dataProvider provideFundingSourceData
     * @group Model
     */
    public function testNormalizeFundingSource(?string $requested, string $expectedResult): void
    {
        $this->setPaypalConfig('funding_sources', 'paylater');

        self::assertSame($expectedResult, self::$subject->normalizeFundingSource($requested, Subject::PAGE_TYPE_CHECKOUT, 'USD', 'US'));
    }

    /**
     * @group Model
     */
    public function testModuleCanRegisterAFundingSource(): void
    {
        $this->setPaypalConfig('funding_sources', 'venmo');
        $config = Mage::app()->getConfig();
        $config->setNode(Subject::XML_PATH_FUNDING_SOURCES . '/venmo/label', 'Venmo');
        $config->setNode(Subject::XML_PATH_FUNDING_SOURCES . '/venmo/button_tag', 'venmo-button');
        $config->setNode(Subject::XML_PATH_FUNDING_SOURCES . '/venmo/session', 'createVenmoOneTimePaymentSession');
        $config->setNode(Subject::XML_PATH_FUNDING_SOURCES . '/venmo/sort_order', '5');
        $config->setNode(Subject::XML_PATH_FUNDING_SOURCES . '/venmo/payment_source_model', 'example/venmo');

        try {
            $sources = self::$subject->getFundingSources();
            $normalized = self::$subject->normalizeFundingSource('venmo', Subject::PAGE_TYPE_CART, 'USD', null);
            $options = (new Mage_Paypal_Model_System_Config_Source_FundingSources())->toOptionArray();
        } finally {
            $node = $config->getNode(Subject::XML_PATH_FUNDING_SOURCES);
            unset($node->venmo);
        }

        self::assertSame(['venmo', 'paypal'], array_keys($sources));
        self::assertSame('example/venmo', $sources['venmo']['payment_source_model']);
        self::assertSame('venmo', $normalized);
        self::assertContains(['value' => 'venmo', 'label' => 'Venmo'], $options);
    }

    /**
     * The PayPal wallet is always shown, so the merchant only picks the additional buttons.
     *
     * @group Model
     */
    public function testAdditionalButtonOptionsLeaveOutThePaypalWallet(): void
    {
        self::assertSame(
            [['value' => 'paylater', 'label' => 'Pay Later'], ['value' => 'credit', 'label' => 'PayPal Credit']],
            (new Mage_Paypal_Model_System_Config_Source_FundingSources())->toOptionArray(),
        );
    }

    public static function registerLocalPaymentMethod(): void
    {
        $config = Mage::app()->getConfig();
        foreach ([
            'label' => 'EPS',
            'type' => 'local',
            'sdk_component' => 'eps-payments',
            'button_tag' => 'eps-button',
            'session' => 'createEpsOneTimePaymentSession',
            'payment_fields' => 'name',
            'currencies' => 'EUR',
            'countries' => 'AT',
            'sort_order' => '110',
        ] as $field => $value) {
            $config->setNode(Subject::XML_PATH_FUNDING_SOURCES . '/eps/' . $field, $value);
        }
    }

    public static function unregisterLocalPaymentMethod(): void
    {
        $node = Mage::app()->getConfig()->getNode(Subject::XML_PATH_FUNDING_SOURCES);
        unset($node->eps);
    }

    /**
     * @return array<string, array{bool, string, bool}>
     */
    public static function providePayerActionUrls(): array
    {
        return [
            'live checkout page'           => [true, 'https://www.paypal.com/checkoutnow?token=5O190127TN364715T', false],
            'sandbox checkout page'        => [true, 'https://www.sandbox.paypal.com/checkoutnow?token=5O190127TN364715T', true],
            'sandbox page on a live store' => [false, 'https://www.sandbox.paypal.com/checkoutnow?token=5O190127TN364715T', false],
            'live page on a sandbox store' => [false, 'https://www.paypal.com/checkoutnow?token=5O190127TN364715T', true],
            'another host'                 => [false, 'https://evil.example/checkoutnow', false],
            'lookalike host'               => [false, 'https://www.paypal.com.evil.example/checkoutnow', false],
            'credentials in the url'       => [false, 'https://user@www.paypal.com/checkoutnow', false],
            'plain http'                   => [false, 'http://www.paypal.com/checkoutnow', false],
        ];
    }

    /**
     * @dataProvider providePayerActionUrls
     * @group Model
     */
    public function testIsPaypalCheckoutUrl(bool $expected, string $url, bool $isSandbox): void
    {
        $config = $this->getMockBuilder(Subject::class)->onlyMethods(['isSandbox'])->getMock();
        $config->method('isSandbox')->willReturn($isSandbox);

        self::assertSame($expected, $config->isPaypalCheckoutUrl($url));
    }

    private function setPaypalConfig(string $field, string $value): void
    {
        Mage::app()->getStore()->setConfig('payment/paypal/' . $field, $value);
    }
}
