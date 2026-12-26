<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Controllers\System\Email;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Adminhtml_Model_Email_Template;
use Mage_Adminhtml_Model_Session;
use Mage_Adminhtml_System_Email_TemplateController as Subject;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionProperty;

/**
 * The transactional email editor accepts only known default template ids as the original template code.
 */
final class TemplateControllerTest extends OpenMageTest
{
    private const SESSION_KEY = '_singleton/adminhtml/session';

    private const INJECTED_CODE = 'x" or "1"="1';

    private mixed $previousSession = null;

    /** @var Mage_Adminhtml_Model_Session&MockObject */
    private MockObject $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousSession = Mage::registry(self::SESSION_KEY);
        Mage::unregister(self::SESSION_KEY);
        $this->session = $this->createPartialMock(Mage_Adminhtml_Model_Session::class, ['addError', 'addSuccess']);
        Mage::register(self::SESSION_KEY, $this->session);
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::SESSION_KEY);
        if ($this->previousSession !== null) {
            Mage::register(self::SESSION_KEY, $this->previousSession);
        }

        parent::tearDown();
    }

    #[Group('Controller')]
    public function testDefaultTemplateRefusesUnknownCode(): void
    {
        $template = new Mage_Adminhtml_Model_Email_Template();
        $subject = $this->createSubject($template, ['code' => self::INJECTED_CODE]);

        $subject->defaultTemplateAction();

        $body = $subject->getResponse()->getBody();
        self::assertIsString($body);
        $response = Mage::helper('core')->jsonDecode($body);
        self::assertTrue($response['error'] ?? null);
        self::assertArrayNotHasKey('orig_template_used_default_for', $response);
        self::assertNull($template->getOrigTemplateCode());
    }

    #[Group('Controller')]
    #[DataProvider('provideSaveOrigTemplateCodeData')]
    public function testSaveKeepsOrigTemplateCodeToKnownDefaults(
        ?string $storedCode,
        string $submittedCode,
        ?string $expectedCode,
    ): void {
        $template = $this->createPartialMock(Mage_Adminhtml_Model_Email_Template::class, ['save']);
        $template->method('save')->willReturnSelf();
        $template->setData(['template_id' => 7, 'orig_template_code' => $storedCode]);

        $subject = $this->createSubject($template, [
            'id' => '7',
            'template_code' => 'My order email',
            'template_subject' => 'Order',
            'template_text' => 'Hello',
            'orig_template_code' => $submittedCode,
        ]);
        $this->session->expects(self::never())->method('addError');
        $this->session->expects(self::once())->method('addSuccess');

        $subject->saveAction();

        self::assertSame($expectedCode, $template->getOrigTemplateCode());
    }

    /**
     * @return Generator<string, array{null|string, string, null|string}>
     */
    public static function provideSaveOrigTemplateCodeData(): Generator
    {
        yield 'known code is stored' => [null, 'sales_email_order_template', 'sales_email_order_template'];
        yield 'known code replaces stored one' => ['sales_email_order_template', 'sales_email_invoice_template', 'sales_email_invoice_template'];
        yield 'injected code on a new template' => [null, self::INJECTED_CODE, null];
        yield 'injected code keeps the stored one' => ['sales_email_order_template', self::INJECTED_CODE, 'sales_email_order_template'];
        yield 'unknown code keeps the stored one' => ['sales_email_order_template', 'not_a_default_template', 'sales_email_order_template'];
    }

    /**
     * @param  array<string, string> $params
     * @return MockObject&Subject
     */
    private function createSubject(Mage_Adminhtml_Model_Email_Template $template, array $params): MockObject
    {
        $subject = $this->createPartialMock(Subject::class, ['_initTemplate', '_redirect', '_forward']);
        $subject->method('_initTemplate')->willReturn($template);

        $request = new Mage_Core_Controller_Request_Http();
        $request->setParams($params);

        (new ReflectionProperty($subject, '_request'))->setValue($subject, $request);
        (new ReflectionProperty($subject, '_response'))->setValue($subject, new Mage_Core_Controller_Response_Http());

        return $subject;
    }
}
