<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Api2\Product;

use Generator;
use Mage;
use Mage_Api2_Exception;
use Mage_Api2_Model_Auth_User_Abstract;
use Mage_Api2_Model_Auth_User_Admin;
use Mage_Api2_Model_Auth_User_Customer;
use Mage_Api2_Model_Auth_User_Guest;
use Mage_Api2_Model_Request;
use Mage_Api2_Model_Resource;
use Mage_Api2_Model_Server;
use Mage_Catalog_Helper_Product;
use Mage_Catalog_Model_Api2_Product_Rest as Subject;
use Mage_Catalog_Model_Api2_Product_Rest_Admin_V1;
use Mage_Catalog_Model_Api2_Product_Rest_Customer_V1;
use Mage_Catalog_Model_Api2_Product_Rest_Guest_V1;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Config;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Api2\Product\RestTrait;
use ReflectionMethod;
use ReflectionProperty;

final class RestTest extends OpenMageTest
{
    use RestTrait;

    private const PRODUCT_ID = 5;

    /** @var null|array<string, mixed> */
    private ?array $originalClassNameCache = null;

    protected function tearDown(): void
    {
        Mage::unregister('_helper/catalog/product');
        if ($this->originalClassNameCache !== null) {
            (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))
                ->setValue(Mage::getConfig(), $this->originalClassNameCache);
            $this->originalClassNameCache = null;
        }

        RestTestProductCollectionStub::$instances = [];
        parent::tearDown();
    }

    /**
     * Customers and guests only get a product of the store's website, whatever the store; admin users keep
     * reading any product at the admin scope
     *
     * @dataProvider provideGetProductData
     * @param list<int> $productWebsiteIds
     * @group Model
     */
    public function testGetProductWebsiteCheck(string $userType, int $storeId, int $storeWebsiteId, array $productWebsiteIds, bool $expectFound): void
    {
        $subject = $this->createSubject($userType, $this->createStore($storeId, $storeWebsiteId));

        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId', 'getWebsiteIds']);
        $product->method('getId')->willReturn(self::PRODUCT_ID);
        $product->method('getWebsiteIds')->willReturn($productWebsiteIds);

        $helper = $this->createPartialMock(Mage_Catalog_Helper_Product::class, ['getProduct', 'canShow']);
        $helper->method('getProduct')->willReturn($product);
        $helper->method('canShow')->willReturn(true);
        Mage::unregister('_helper/catalog/product');
        Mage::register('_helper/catalog/product', $helper);

        $error = null;
        $result = null;
        try {
            $result = (new ReflectionMethod(Subject::class, '_getProduct'))->invoke($subject);
        } catch (Mage_Api2_Exception $mageApi2Exception) {
            $error = $mageApi2Exception;
        }

        if ($expectFound) {
            self::assertNull($error);
            self::assertSame($product, $result);
            return;
        }

        self::assertInstanceOf(Mage_Api2_Exception::class, $error);
        self::assertSame(Mage_Api2_Model_Resource::RESOURCE_NOT_FOUND, $error->getMessage());
        self::assertSame(Mage_Api2_Model_Server::HTTP_NOT_FOUND, $error->getCode());
    }

    public static function provideGetProductData(): Generator
    {
        foreach ([Mage_Api2_Model_Auth_User_Guest::USER_TYPE, Mage_Api2_Model_Auth_User_Customer::USER_TYPE] as $userType) {
            yield "{$userType}, admin scope" => [$userType, 0, 0, [1], false];
            yield "{$userType}, store view of the product's website" => [$userType, 3, 1, [1], true];
            yield "{$userType}, store view of another website" => [$userType, 3, 2, [1], false];
        }

        $admin = Mage_Api2_Model_Auth_User_Admin::USER_TYPE;
        yield 'admin, admin scope' => [$admin, 0, 0, [1], true];
        yield "admin, store view of the product's website" => [$admin, 3, 1, [1], true];
        yield 'admin, store view of another website' => [$admin, 3, 2, [1], false];
    }

    /**
     * The customer and guest product list must not run at the admin scope, which has no website filter
     *
     * @group Model
     */
    public function testRetrieveCollectionRefusesAdminScope(): void
    {
        $this->useProductCollectionStub();
        $subject = $this->createSubject(Mage_Api2_Model_Auth_User_Guest::USER_TYPE, $this->createStore(0, 0));

        $error = null;
        try {
            (new ReflectionMethod(Subject::class, '_retrieveCollection'))->invoke($subject);
        } catch (Mage_Api2_Exception $mageApi2Exception) {
            $error = $mageApi2Exception;
        }

        self::assertInstanceOf(Mage_Api2_Exception::class, $error);
        self::assertSame('Requested store is invalid', $error->getMessage());
        self::assertSame(Mage_Api2_Model_Server::HTTP_BAD_REQUEST, $error->getCode());
        self::assertSame([], RestTestProductCollectionStub::$instances);
    }

    /**
     * The customer and guest product list reads status, visibility and attribute values at the requested store
     * view, not at the admin scope the API runs in
     *
     * @group Model
     */
    public function testRetrieveCollectionUsesStoreScope(): void
    {
        $this->useProductCollectionStub();
        foreach ([Mage_Api2_Model_Auth_User_Guest::USER_TYPE, Mage_Api2_Model_Auth_User_Customer::USER_TYPE] as $userType) {
            $subject = $this->createSubject($userType, $this->createStore(3, 1));

            $result = (new ReflectionMethod(Subject::class, '_retrieveCollection'))->invoke($subject);

            self::assertSame([], $result);
            $collection = array_pop(RestTestProductCollectionStub::$instances);
            self::assertInstanceOf(RestTestProductCollectionStub::class, $collection, $userType);
            self::assertSame(3, $collection->requestedStoreId, $userType);
            self::assertSame(3, $collection->getStoreId(), $userType);
            self::assertSame(3, $collection->storeFilter, $userType);
        }
    }

    private function createSubject(string $userType, Mage_Core_Model_Store $store): Subject
    {
        [$subjectClass, $apiUserModel] = match ($userType) {
            Mage_Api2_Model_Auth_User_Guest::USER_TYPE => [Mage_Catalog_Model_Api2_Product_Rest_Guest_V1::class, 'api2/auth_user_guest'],
            Mage_Api2_Model_Auth_User_Customer::USER_TYPE => [Mage_Catalog_Model_Api2_Product_Rest_Customer_V1::class, 'api2/auth_user_customer'],
            default => [Mage_Catalog_Model_Api2_Product_Rest_Admin_V1::class, 'api2/auth_user_admin'],
        };

        $request = $this->createPartialMock(
            Mage_Api2_Model_Request::class,
            ['getParam', 'getPageNumber', 'getPageSize', 'getOrderField', 'getFilter'],
        );
        $request->method('getParam')->willReturnCallback(
            static fn(string $key, mixed $default = null): mixed => $key === 'id' ? (string) self::PRODUCT_ID : $default,
        );
        // 20.18's paging check passes the page number to abs(), which is deprecated for null
        $request->method('getPageNumber')->willReturn('1');

        $apiUser = Mage::getModel($apiUserModel);
        self::assertInstanceOf(Mage_Api2_Model_Auth_User_Abstract::class, $apiUser);

        // the attribute lists and the customer group come from api2.xml and the database; not under test here
        $subject = $this->getMockBuilder($subjectClass)
            ->onlyMethods(['getAvailableAttributes', 'getEntityOnlyAttributes', '_getCustomerGroupId'])
            ->getMock();
        $subject->method('getAvailableAttributes')->willReturn([]);
        $subject->method('getEntityOnlyAttributes')->willReturn([]);
        $subject->method('_getCustomerGroupId')->willReturn(0);
        $subject->setRequest($request);
        $subject->setApiUser($apiUser);
        (new ReflectionProperty(Mage_Api2_Model_Resource::class, '_store'))->setValue($subject, $store);

        return $subject;
    }

    private function createStore(int $storeId, int $websiteId): Mage_Core_Model_Store
    {
        $store = Mage::getModel('core/store');
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $store->setData([
            'store_id'   => $storeId,
            'code'       => $storeId === 0 ? 'admin' : 'api2_test_store',
            'website_id' => $websiteId,
            'is_active'  => '1',
        ]);

        return $store;
    }

    /**
     * Have Mage::getResourceModel('catalog/product_collection') create the recording stub
     */
    private function useProductCollectionStub(): void
    {
        $config = Mage::getConfig();
        $property = new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
        $cache = $property->getValue($config);
        $this->originalClassNameCache = $cache;
        $cache['global/models']['catalog_resource']['product_collection'] = RestTestProductCollectionStub::class;
        $property->setValue($config, $cache);
    }
}
