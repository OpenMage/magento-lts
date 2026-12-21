<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Newsletter\Template;

use Generator;
use Mage;
use Mage_Admin_Model_Session;
use Mage_Adminhtml_Block_Newsletter_Template_Preview as Subject;
use Mage_Core_Controller_Request_Http;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 * The template preview rendered the template, which can come from the request, with the subscriber the request
 * named. A role with only Newsletter Templates could read any subscriber's email address and confirmation code.
 * The subscriber is now loaded only for users allowed Newsletter Subscribers, which the customer page's
 * Newsletter tab that sends it needs too.
 */
final class PreviewSubscriberTest extends OpenMageTest
{
    private const SESSION_KEY = '_singleton/admin/session';

    private mixed $previousSession = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousSession = Mage::registry(self::SESSION_KEY);
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::SESSION_KEY);
        if ($this->previousSession !== null) {
            Mage::register(self::SESSION_KEY, $this->previousSession);
        }

        parent::tearDown();
    }

    /**
     * @param string[] $allowed ACL resources the admin holds
     */
    #[DataProvider('provideSubscriberParam')]
    public function testSubscriberIsLoadedOnlyWithSubscriberPermission(mixed $param, array $allowed, int $expected): void
    {
        $session = $this->createPartialMock(Mage_Admin_Model_Session::class, ['isAllowed']);
        $session->method('isAllowed')->willReturnCallback(
            static fn(string $resource): bool => in_array($resource, $allowed, true),
        );
        Mage::unregister(self::SESSION_KEY);
        Mage::register(self::SESSION_KEY, $session);

        $request = new Mage_Core_Controller_Request_Http();
        if ($param !== null) {
            $request->setParam('subscriber', $param);
        }

        $subject = $this->createPartialMock(Subject::class, ['getRequest']);
        $subject->method('getRequest')->willReturn($request);

        self::assertSame($expected, (new ReflectionMethod($subject, '_getSubscriberId'))->invoke($subject));
    }

    public static function provideSubscriberParam(): Generator
    {
        $templatesOnly = ['newsletter/template'];
        $withSubscribers = ['newsletter/template', 'newsletter/subscriber'];

        yield 'templates only, subscriber named' => ['42', $templatesOnly, 0];
        yield 'templates only, no subscriber' => [null, $templatesOnly, 0];
        yield 'with subscribers, subscriber named (customer Newsletter tab)' => ['42', $withSubscribers, 42];
        yield 'with subscribers, no subscriber' => [null, $withSubscribers, 0];
        yield 'with subscribers, invalid subscriber' => ['-3', $withSubscribers, 0];
        yield 'with subscribers, id with trailing text' => ['42 OR 1=1', $withSubscribers, 42];
    }
}
