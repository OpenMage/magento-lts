<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Controllers;

use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Config;
use Mage_Customer_Model_Customer;
use Mage_Customer_Model_Session;
use Mage_Downloadable_DownloadController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;

/**
 * A link that is not shareable is downloaded only by the customer who is logged in and bought it. A persistent
 * shopping cart sets a customer ID in the session without a login.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class DownloadControllerTest extends OpenMageTest
{
    private const CUSTOMER_SESSION_KEY = '_singleton/customer/session';

    /**
     * @var array<string, mixed>
     */
    private array $previousClassNameCache = [];

    protected function setUp(): void
    {
        parent::setUp();
        $cache = new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
        $this->previousClassNameCache = $cache->getValue(Mage::getConfig());
        $override = $this->previousClassNameCache;
        $override['global/models']['downloadable']['link_purchased_item'] = DownloadControllerTestItemFixture::class;
        $override['global/models']['downloadable']['link_purchased'] = DownloadControllerTestPurchasedFixture::class;
        $override['global/models']['catalog']['product'] = DownloadControllerTestProductFixture::class;
        $cache->setValue(Mage::getConfig(), $override);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
            ->setValue(Mage::getConfig(), $this->previousClassNameCache);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        parent::tearDown();
    }

    /**
     * @dataProvider provideSession
     * @group Controller
     */
    public function testLinkRequiresTheLoggedInBuyer(bool $isLoggedIn, ?int $sessionCustomerId, ?int $loggedInCustomerId, string $expectedNotice, bool $expectLogin): void
    {
        $customer = new Mage_Customer_Model_Customer();
        $customer->setIdFieldName('entity_id');
        $customer->setId($loggedInCustomerId);

        $session = $this->createPartialMock(
            Mage_Customer_Model_Session::class,
            ['isLoggedIn', 'getCustomerId', 'getCustomer', 'addNotice', 'addError', 'authenticate', 'setBeforeAuthUrl'],
        );
        $session->method('isLoggedIn')->willReturn($isLoggedIn);
        $session->method('getCustomerId')->willReturn($sessionCustomerId);
        $session->method('getCustomer')->willReturn($customer);
        $session->method('setBeforeAuthUrl')->willReturnSelf();
        $session->expects($expectLogin ? self::once() : self::never())->method('authenticate')->willReturn(false);
        $notices = [];
        $session->method('addNotice')->willReturnCallback(static function (string $notice) use (&$notices, $session) {
            $notices[] = $notice;
            return $session;
        });
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        Mage::register(self::CUSTOMER_SESSION_KEY, $session);

        $request = new Mage_Core_Controller_Request_Http('http://localhost/downloadable/download/link');
        $request->setParam('id', 'hash');
        (new Subject($request, new Mage_Core_Controller_Response_Http()))->linkAction();

        self::assertSame([$expectedNotice], $notices);
    }

    /**
     * @return iterable<string, array{bool, ?int, ?int, string, bool}>
     */
    public static function provideSession(): iterable
    {
        $buyer = DownloadControllerTestPurchasedFixture::CUSTOMER_ID;
        $login = 'Please log in to download your product.';
        yield 'persistent cart of the buyer, not logged in' => [false, $buyer, null, $login, true];
        yield 'guest' => [false, null, null, $login, true];
        // The link is pending, so the buyer gets as far as its status
        yield 'buyer logged in' => [true, $buyer, $buyer, 'The link is not available.', false];
        yield 'other customer logged in' => [true, 8, 8, 'Requested link does not exist.', false];
    }
}
