<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Email;

use Mage;
use Mage_Core_Model_Email_Template;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Object;

/**
 * HTML transactional emails print text that comes from the customer or a third-party checkout (email address, name,
 * order comment, alert errors) escaped once, as the code that sends them passes it unescaped
 */
final class TemplateCustomerTextTest extends OpenMageTest
{
    private const TEXT = 'Tom & Jerry <a href="https://attacker.example/">Sign in</a>';

    /**
     * Inlining the CSS writes "&quot;" in text as a plain quote, which is the same text
     */
    private const ESCAPED = '#Tom &amp; Jerry &lt;a href=(?:"|&quot;)https://attacker\\.example/(?:"|&quot;)&gt;Sign in&lt;/a&gt;#';

    /**
     * @return iterable<string, array{string, string, array<string, mixed>}>
     */
    public static function provideTemplates(): iterable
    {
        $customer = new Varien_Object(['name' => 'Tom', 'email' => self::TEXT, 'is_change_email' => true]);
        $order = new Varien_Object(['increment_id' => '100000001', 'email_customer_note' => self::TEXT, 'customer_name' => 'Tom']);

        // template, variable as listed in the template's variables, variables
        yield 'new account' => ['customer_create_account_email_template', 'htmlescape var=$customer.email', ['customer' => $customer]];
        yield 'new account confirmation' => ['customer_create_account_email_confirmation_template', 'htmlescape var=$customer.email', ['customer' => $customer]];
        yield 'new account, password link' => ['customer_password_link_account_new_email_template', 'htmlescape var=$customer.email', ['customer' => $customer]];
        yield 'password or email changed' => ['customer_changed_account_password_or_email_template', 'htmlescape var=$customer.email', ['customer' => $customer]];
        yield 'product alert cron error' => ['catalog_productalert_cron_error_email_template', 'htmlescape var=$warnings', ['warnings' => self::TEXT]];
        yield 'price alert' => ['catalog_productalert_email_price_template', 'htmlescape var=$customerName', ['customerName' => self::TEXT]];
        yield 'stock alert' => ['catalog_productalert_email_stock_template', 'htmlescape var=$customerName', ['customerName' => self::TEXT]];
        yield 'new order' => ['sales_email_order_template', 'htmlescape var=$order.getEmailCustomerNote()', ['order' => $order]];
        yield 'new order, guest' => ['sales_email_order_guest_template', 'htmlescape var=$order.getEmailCustomerNote()', ['order' => $order]];
    }

    /**
     * @dataProvider provideTemplates
     * @param array<string, mixed> $variables
     */
    public function testCustomerTextIsEscapedOnce(string $templateId, string $variable, array $variables): void
    {
        $template = Mage::getModel('core/email_template');
        self::assertInstanceOf(Mage_Core_Model_Email_Template::class, $template);
        $template->loadDefault($templateId, 'en_US');
        // 20.18 renders the {{layout}} blocks of an email, such as the order items and totals, which need a real
        // order; they print none of the text this test checks
        $template->setTemplateText((string) preg_replace('/\{\{layout [^}]*\}\}/', '', (string) $template->getTemplateText()));

        $body = (string) $template->getProcessedTemplate($variables + ['store' => Mage::app()->getStore()]);

        self::assertMatchesRegularExpression(self::ESCAPED, $body);
        self::assertStringNotContainsString('<a href="https://attacker', $body);
        self::assertStringNotContainsString('&amp;lt;', $body);

        // The variables offered when an administrator edits a copy of the template
        self::assertContains('{{' . $variable . '}}', array_column($template->getVariablesOptionArray(), 'value'));
    }
}
