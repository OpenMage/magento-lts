<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Helper;

use PHPUnit\Framework\Attributes\Group;
use Generator;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Config;
use Mage_Core_Model_Email_Template;
use Mage_Customer_Helper_Data;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Item;
use Mage_Sales_Model_Quote_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

/**
 * The payment-failed email is HTML and goes to the store owner, so text typed by the customer at checkout
 * (name, email address) and the failure reason must reach it as escaped text, never as markup
 */
final class PaymentFailedEmailTest extends OpenMageTest
{
    private const TEMPLATE_ID = 'checkout_payment_failed_template';

    private const CUSTOMER_HELPER_KEY = '_helper/customer';

    private const NAME = 'Tom & Jerry <a href="https://attacker.example/login">Sign in</a>';

    private const EMAIL = 'x"><img src="https://attacker.example/e.gif">@example.com';

    private const REASON = '<b style="font-size:40px">Declined</b>';

    private const PRODUCT_NAME = '<img src="https://attacker.example/p.gif"> Widget';

    /**
     * The text variables of the email template before the fix, as a custom template copied from it still has them
     */
    private const LEGACY_TEMPLATE = '<p>{{var reason}}</p>'
        . '<p><a href="mailto:{{var customerEmail}}">{{var customer}}</a> &lt;{{var customerEmail}}&gt;</p>'
        . '<p>{{var items}}</p><p>{{var shippingMethod}}</p><p>{{var paymentMethod}}</p>';

    private mixed $previousCustomerHelper = null;

    /**
     * @var array<string, mixed>
     */
    private array $previousClassNameCache = [];

    protected function setUp(): void
    {
        parent::setUp();
        PaymentFailedEmailTemplateFixture::$templateText = null;
        PaymentFailedEmailTemplateFixture::$bodies = [];
    }

    protected function tearDown(): void
    {
        if ($this->previousClassNameCache !== []) {
            (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
                ->setValue(Mage::getConfig(), $this->previousClassNameCache);
            $this->previousClassNameCache = [];
        }

        Mage::unregister(self::CUSTOMER_HELPER_KEY);
        if ($this->previousCustomerHelper !== null) {
            Mage::register(self::CUSTOMER_HELPER_KEY, $this->previousCustomerHelper);
            $this->previousCustomerHelper = null;
        }

        PaymentFailedEmailTemplateFixture::$templateText = null;
        PaymentFailedEmailTemplateFixture::$bodies = [];
        parent::tearDown();
    }

    /**
     * The default template escapes its text variables itself, whatever the code that sends it passes
     */
    #[Group('Helper')]
    public function testDefaultTemplateEscapesTextVariables(): void
    {
        $template = Mage::getModel('core/email_template');
        self::assertInstanceOf(Mage_Core_Model_Email_Template::class, $template);
        $template->loadDefault(self::TEMPLATE_ID, 'en_US');
        self::assertFalse($template->isPlain());

        $body = (string) $template->getProcessedTemplate([
            'reason'          => self::REASON,
            'checkoutType'    => 'onepage',
            'customer'        => self::NAME,
            'customerEmail'   => self::EMAIL,
            'billingAddress'  => $this->createAddress(),
            'shippingAddress' => $this->createAddress(),
            'shippingMethod'  => '<i>Flat</i> Rate',
            'paymentMethod'   => '<i>Check</i> / Money order',
            'items'           => 'Widget  x 1  USD 10',
            'total'           => 'USD 10',
        ]);

        $this->assertNoInjectedMarkup($body);
        self::assertStringContainsString('&lt;i&gt;Flat&lt;/i&gt; Rate', $body);
        self::assertStringContainsString('&lt;i&gt;Check&lt;/i&gt; / Money order', $body);
    }

    /**
     * The helper passes the text variables escaped, which also protects a custom template that prints them with
     * {{var}}, and the default template, which escapes them again, prints them once escaped
     */
    #[DataProvider('provideTemplateText')]
    #[Group('Helper')]
    public function testHelperSendsTextVariablesEscaped(?string $templateText): void
    {
        PaymentFailedEmailTemplateFixture::$templateText = $templateText;
        $this->useEmailTemplateFixture();
        $this->useCustomerHelperStub();

        Mage::helper('checkout')->sendPaymentFailedEmail($this->createQuote(), self::REASON);

        self::assertCount(1, PaymentFailedEmailTemplateFixture::$bodies);
        $body = PaymentFailedEmailTemplateFixture::$bodies[0];
        $this->assertNoInjectedMarkup($body);
        self::assertStringContainsString('&lt;img src=&quot;https://attacker.example/p.gif&quot;&gt; Widget  x 2  USD 10', $body);
    }

    /**
     * Escaping turns invalid UTF-8 into an empty string, so it is replaced first: a failure reason from a gateway
     * that answers in another encoding still reaches the store owner
     */
    #[DataProvider('provideTemplateText')]
    #[Group('Helper')]
    public function testHelperKeepsTextWithInvalidUtf8(?string $templateText): void
    {
        PaymentFailedEmailTemplateFixture::$templateText = $templateText;
        $this->useEmailTemplateFixture();
        $this->useCustomerHelperStub();

        Mage::helper('checkout')->sendPaymentFailedEmail($this->createQuote(), "Karte abgelehnt: ung\xFCltig <b>");

        self::assertCount(1, PaymentFailedEmailTemplateFixture::$bodies);
        self::assertStringContainsString('Karte abgelehnt: ung?ltig &lt;b&gt;', PaymentFailedEmailTemplateFixture::$bodies[0]);
    }

    public static function provideTemplateText(): Generator
    {
        yield 'default template' => [null];
        yield 'custom template copied from the old default' => [self::LEGACY_TEMPLATE];
    }

    private function assertNoInjectedMarkup(string $body): void
    {
        self::assertStringNotContainsString('<a href="https://attacker', $body);
        self::assertStringNotContainsString('<img', $body);
        self::assertStringNotContainsString('<b style', $body);
        self::assertStringNotContainsString('<i>', $body);
        self::assertStringNotContainsString('"><', $body);

        // escaped once: shown as typed, not as entities
        self::assertDoesNotMatchRegularExpression('/&amp;(?:amp|lt|gt|quot);/', $body);
        self::assertStringContainsString(
            '>Tom &amp; Jerry &lt;a href=&quot;https://attacker.example/login&quot;&gt;Sign in&lt;/a&gt;</a>',
            $body,
        );
        $email = 'x&quot;&gt;&lt;img src=&quot;https://attacker.example/e.gif&quot;&gt;@example.com';
        self::assertStringContainsString('href="mailto:' . $email . '"', $body);
        self::assertStringContainsString('&lt;' . $email . '&gt;', $body);
        self::assertStringContainsString('&lt;b style=&quot;font-size:40px&quot;&gt;Declined&lt;/b&gt;', $body);
    }

    private function useEmailTemplateFixture(): void
    {
        $cache = new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
        $this->previousClassNameCache = $cache->getValue(Mage::getConfig());
        $override = $this->previousClassNameCache;
        $override['global/models']['core']['email_template'] = PaymentFailedEmailTemplateFixture::class;
        $cache->setValue(Mage::getConfig(), $override);
    }

    /**
     * The real helper reads the customer name attributes' configuration from the database
     */
    private function useCustomerHelperStub(): void
    {
        $this->previousCustomerHelper = Mage::registry(self::CUSTOMER_HELPER_KEY);
        $customerHelper = $this->createPartialMock(Mage_Customer_Helper_Data::class, ['getFullCustomerName']);
        $customerHelper->method('getFullCustomerName')->willReturnCallback(
            static fn(Mage_Sales_Model_Quote $quote): string => $quote->getCustomerFirstname() . ' ' . $quote->getCustomerLastname(),
        );
        Mage::unregister(self::CUSTOMER_HELPER_KEY);
        Mage::register(self::CUSTOMER_HELPER_KEY, $customerHelper);
    }

    private function createQuote(): Mage_Sales_Model_Quote
    {
        [$firstname, $lastname] = explode(' ', self::NAME, 2);

        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getFinalPrice']);
        $product->method('getFinalPrice')->willReturn(10);
        $product->setName(self::PRODUCT_NAME);

        $item = $this->createPartialMock(Mage_Sales_Model_Quote_Item::class, ['getProduct', 'getQty']);
        $item->method('getProduct')->willReturn($product);
        $item->method('getQty')->willReturn(2);

        $payment = new Mage_Sales_Model_Quote_Payment();
        $payment->setMethod('checkmo');

        $shippingAddress = $this->createAddress();
        $shippingAddress->setShippingMethod('flatrate_flatrate');

        $quote = $this->createPartialMock(
            Mage_Sales_Model_Quote::class,
            ['getAllVisibleItems', 'getBillingAddress', 'getShippingAddress', 'getPayment'],
        );
        $quote->method('getAllVisibleItems')->willReturn([$item]);
        $quote->method('getBillingAddress')->willReturn($this->createAddress());
        $quote->method('getShippingAddress')->willReturn($shippingAddress);
        $quote->method('getPayment')->willReturn($payment);
        $quote->addData([
            'customer_firstname'  => $firstname,
            'customer_lastname'   => $lastname,
            'customer_email'      => self::EMAIL,
            'store_currency_code' => 'USD',
            'grand_total'         => 20,
        ]);

        return $quote;
    }

    /**
     * Addresses are formatted, and escaped, by the address renderer, which needs the database
     */
    private function createAddress(): Mage_Sales_Model_Quote_Address
    {
        $address = $this->createPartialMock(Mage_Sales_Model_Quote_Address::class, ['format']);
        $address->method('format')->willReturn('Address');
        return $address;
    }
}
