<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Shipping\Controllers;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Config;
use Mage_Customer_Model_Customer;
use Mage_Customer_Model_Session;
use Mage_Shipping_TrackingController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Tracking information of an order is shown only to the customer who is logged in and placed it. A persistent
 * shopping cart sets a customer ID in the session without a login.
 */
final class TrackingControllerTest extends OpenMageTest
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
        $override['global/models']['sales']['order'] = TrackingControllerTestOrderFixture::class;
        $cache->setValue(Mage::getConfig(), $override);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
            ->setValue(Mage::getConfig(), $this->previousClassNameCache);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        parent::tearDown();
    }

    #[DataProvider('provideSession')]
    #[Group('Controller')]
    public function testInitOrderRequiresTheLoggedInOwner(bool $isLoggedIn, ?int $sessionCustomerId, ?int $loggedInCustomerId, bool $expectOrder): void
    {
        $customer = new Mage_Customer_Model_Customer();
        $customer->setIdFieldName('entity_id');
        $customer->setId($loggedInCustomerId);

        $session = $this->createPartialMock(Mage_Customer_Model_Session::class, ['isLoggedIn', 'getCustomerId', 'getCustomer']);
        $session->method('isLoggedIn')->willReturn($isLoggedIn);
        $session->method('getCustomerId')->willReturn($sessionCustomerId);
        $session->method('getCustomer')->willReturn($customer);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        Mage::register(self::CUSTOMER_SESSION_KEY, $session);

        $request = new Mage_Core_Controller_Request_Http('http://localhost/shipping/tracking/ajax');
        $request->setParam('order_id', '42');

        $controller = new Subject($request, new Mage_Core_Controller_Response_Http());

        $order = (new ReflectionMethod(Subject::class, '_initOrder'))->invoke($controller);

        if ($expectOrder) {
            self::assertInstanceOf(TrackingControllerTestOrderFixture::class, $order);
        } else {
            self::assertFalse($order);
        }
    }

    /**
     * @return iterable<string, array{bool, ?int, ?int, bool}>
     */
    public static function provideSession(): iterable
    {
        $owner = TrackingControllerTestOrderFixture::CUSTOMER_ID;
        yield 'persistent cart of the owner, not logged in' => [false, $owner, null, false];
        yield 'guest' => [false, null, null, false];
        yield 'owner logged in' => [true, $owner, $owner, true];
        yield 'other customer logged in' => [true, 8, 8, false];
    }
}
