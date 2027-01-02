<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Review\Controllers;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Config;
use Mage_Core_Model_Session;
use Mage_Customer_Model_Session;
use Mage_Review_Model_Session;
use Mage_Review_ProductController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

/**
 * A review and its rating votes belong to the customer who is logged in. A persistent shopping cart sets a
 * customer ID in the session without a login.
 */
final class ProductControllerTest extends OpenMageTest
{
    private const SESSION_KEYS = [
        '_singleton/customer/session',
        '_singleton/core/session',
        '_singleton/review/session',
    ];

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
        $override['global/models']['review']['review'] = ProductControllerTestReviewFixture::class;
        $override['global/models']['rating']['rating'] = ProductControllerTestRatingFixture::class;
        $cache->setValue(Mage::getConfig(), $override);
        ProductControllerTestReviewFixture::$saved = [];
        ProductControllerTestRatingFixture::$votes = [];
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
            ->setValue(Mage::getConfig(), $this->previousClassNameCache);
        foreach (self::SESSION_KEYS as $key) {
            Mage::unregister($key);
        }

        ProductControllerTestReviewFixture::$saved = [];
        ProductControllerTestRatingFixture::$votes = [];
        parent::tearDown();
    }

    #[DataProvider('provideSession')]
    #[Group('Controller')]
    public function testPostSavesReviewAndVotesForTheLoggedInCustomerOnly(bool $isLoggedIn, ?int $sessionCustomerId, ?int $expectedCustomerId): void
    {
        $customerSession = $this->createPartialMock(Mage_Customer_Model_Session::class, ['isLoggedIn', 'getCustomerId', 'getId']);
        $customerSession->method('isLoggedIn')->willReturn($isLoggedIn);
        $customerSession->method('getCustomerId')->willReturn($sessionCustomerId);
        $customerSession->method('getId')->willReturn($isLoggedIn ? $sessionCustomerId : null);

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['addSuccess', 'addError']);
        $coreSession->expects(self::once())->method('addSuccess')->willReturnSelf();
        $coreSession->expects(self::never())->method('addError');

        // No form data or redirect URL stored: the constructor that would start a session does not run
        $reviewSession = $this->createPartialMock(Mage_Review_Model_Session::class, ['init']);

        $this->registerSingletons([$customerSession, $coreSession, $reviewSession]);

        $request = new Mage_Core_Controller_Request_Http('http://localhost/review/product/post/id/5');
        $request->setPost(['nickname' => 'Nick', 'title' => 'Title', 'detail' => 'Detail']);
        $request->setParam('ratings', [1 => 3]);

        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId']);
        $product->method('getId')->willReturn(5);

        $controller = $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods(['_validateFormKey', '_initProduct', '_redirectReferer'])
            ->getMock();
        $controller->method('_validateFormKey')->willReturn(true);
        $controller->method('_initProduct')->willReturn($product);

        $controller->postAction();

        self::assertCount(1, ProductControllerTestReviewFixture::$saved);
        self::assertSame($expectedCustomerId, ProductControllerTestReviewFixture::$saved[0]['customer_id']);
        self::assertSame(
            [[3, 5, $expectedCustomerId]],
            ProductControllerTestRatingFixture::$votes,
        );
    }

    /**
     * @return iterable<string, array{bool, ?int, ?int}>
     */
    public static function provideSession(): iterable
    {
        yield 'persistent cart of a customer, not logged in' => [false, 7, null];
        yield 'guest' => [false, null, null];
        yield 'customer logged in' => [true, 7, 7];
    }

    /**
     * @param list<object> $singletons customer, core and review session, in the order of SESSION_KEYS
     */
    private function registerSingletons(array $singletons): void
    {
        foreach (self::SESSION_KEYS as $index => $key) {
            Mage::unregister($key);
            Mage::register($key, $singletons[$index]);
        }
    }
}
