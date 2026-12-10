<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Oauth\Controllers;

use PHPUnit\Framework\MockObject\MockObject;
use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Config;
use Mage_Core_Model_Layout;
use Mage_Customer_Model_Customer;
use Mage_Customer_Model_Session;
use Mage_Oauth_AuthorizeController as Subject;
use Mage_Oauth_Model_Token;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Only a customer who is logged in can authorize an OAuth token. A persistent shopping cart sets a customer ID in
 * the session without a login.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class AuthorizeControllerTest extends OpenMageTest
{
    private const CUSTOMER_SESSION_KEY = '_singleton/customer/session';

    /**
     * @var array<string, mixed>
     */
    private array $previousClassNameCache = [];

    private ?string $previousActionName = null;

    protected function setUp(): void
    {
        parent::setUp();
        $cache = new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
        $this->previousClassNameCache = $cache->getValue(Mage::getConfig());
        $override = $this->previousClassNameCache;
        $override['global/models']['oauth']['server'] = AuthorizeControllerTestServerFixture::class;
        $cache->setValue(Mage::getConfig(), $override);
        AuthorizeControllerTestServerFixture::$authorized = [];
        // the OAuth helper reads the action name of the app request, and PHPUnit 9 fails on the deprecation that a
        // null action name raises there
        $this->previousActionName = Mage::app()->getRequest()->getActionName();
        Mage::app()->getRequest()->setActionName('confirm');
    }

    protected function tearDown(): void
    {
        Mage::app()->getRequest()->setActionName($this->previousActionName);
        (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
            ->setValue(Mage::getConfig(), $this->previousClassNameCache);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        AuthorizeControllerTestServerFixture::$authorized = [];
        parent::tearDown();
    }

    /**
     * @group Controller
     */
    public function testConfirmRefusesPersistentCartSession(): void
    {
        $session = $this->registerSession(false, 7, null);
        $session->expects(self::once())->method('addError')->with('Please login to proceed authorization.');
        $controller = $this->createController();

        $this->initConfirmPage($controller);

        self::assertSame([], AuthorizeControllerTestServerFixture::$authorized);
        self::assertTrue($controller->getResponse()->isRedirect());
        self::assertStringContainsString('oauth/authorize', (string) $this->getLocation($controller));
    }

    /**
     * @group Controller
     */
    public function testConfirmAuthorizesTheLoggedInCustomer(): void
    {
        $this->registerSession(true, 7, 7);
        $controller = $this->createController();

        $this->initConfirmPage($controller);

        self::assertSame([[7, Mage_Oauth_Model_Token::USER_TYPE_CUSTOMER]], AuthorizeControllerTestServerFixture::$authorized);
    }

    /**
     * @return Mage_Customer_Model_Session&MockObject
     */
    private function registerSession(bool $isLoggedIn, ?int $sessionCustomerId, ?int $loggedInCustomerId): Mage_Customer_Model_Session
    {
        $customer = new Mage_Customer_Model_Customer();
        $customer->setIdFieldName('entity_id');
        $customer->setId($loggedInCustomerId);

        $session = $this->createPartialMock(
            Mage_Customer_Model_Session::class,
            ['isLoggedIn', 'getCustomerId', 'getCustomer', 'addError', 'addSuccess', 'addException'],
        );
        $session->method('isLoggedIn')->willReturn($isLoggedIn);
        $session->method('getCustomerId')->willReturn($sessionCustomerId);
        $session->method('getCustomer')->willReturn($customer);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        Mage::register(self::CUSTOMER_SESSION_KEY, $session);

        return $session;
    }

    /**
     * @return MockObject&Subject
     */
    private function createController(): Subject
    {
        $layout = new Mage_Core_Model_Layout();
        $layout->createBlock('core/template', 'oauth.authorize.confirm');

        $controller = $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([
                new Mage_Core_Controller_Request_Http('http://localhost/oauth/authorize/confirm'),
                new Mage_Core_Controller_Response_Http(),
            ])
            ->onlyMethods(['loadLayout', 'getLayout', 'renderLayout', '_initLayoutMessages'])
            ->getMock();
        $controller->method('loadLayout')->willReturnSelf();
        $controller->method('getLayout')->willReturn($layout);
        $controller->method('renderLayout')->willReturnSelf();
        $controller->method('_initLayoutMessages')->willReturnSelf();

        return $controller;
    }

    private function initConfirmPage(Subject $controller): void
    {
        (new ReflectionMethod(Subject::class, '_initConfirmPage'))->invoke($controller);
    }

    private function getLocation(Subject $controller): ?string
    {
        foreach ($controller->getResponse()->getHeaders() as $header) {
            if (strcasecmp($header['name'], 'Location') === 0) {
                return (string) $header['value'];
            }
        }

        return null;
    }
}
