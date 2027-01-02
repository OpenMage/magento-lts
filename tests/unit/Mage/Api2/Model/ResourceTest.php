<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Api2\Model;

use PHPUnit\Framework\Attributes\Group;
use Generator;
use Mage;
use Mage_Api2_Exception;
use Mage_Api2_Model_Auth_User_Admin;
use Mage_Api2_Model_Auth_User_Customer;
use Mage_Api2_Model_Auth_User_Guest;
use Mage_Api2_Model_Request;
use Mage_Api2_Model_Resource as Subject;
use Mage_Api2_Model_Server;
use Mage_Core_Model_App;
use Mage_Core_Model_Store;
use Mage_Core_Model_Store_Group;
use Mage_Core_Model_Website;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Api2\Model\ResourceTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use ReflectionProperty;
use Varien_Data_Collection_Db;

final class ResourceTest extends OpenMageTest
{
    use ResourceTrait;

    private const ADMIN_STORE_CODE = 'api2_test_admin';

    private const ACTIVE_STORE_CODE = 'api2_test_active';

    private const ACTIVE_STORE_ID = 90002;

    private const INACTIVE_STORE_CODE = 'api2_test_inactive';

    private const INACTIVE_STORE_ID = 90001;

    private const DEFAULT_STORE_CODE = 'api2_test_default';

    private const DEFAULT_STORE_ID = 90003;

    private const DEFAULT_GROUP_ID = 90004;

    /**
     * Paging parameters come straight from the query string: a missing page must not raise a deprecation,
     * and a non-numeric one must be rejected with the paging error, not a TypeError
     *
     * @param null|array<int, string>|string $page
     */
    #[DataProvider('provideCollectionPagingData')]
    #[Group('Model')]
    public function testApplyCollectionModifiersPaging(?string $expectedError, null|array|string $page, ?string $limit): void
    {
        $request = $this->getMockWithCalledMethods(Mage_Api2_Model_Request::class, [
            'getPageNumber' => $page,
            'getPageSize'   => $limit,
            'getOrderField' => null,
            'getFilter'     => null,
        ]);
        $subject = new class extends Subject {};
        $subject->setRequest($request);

        $collection = Mage::getResourceModel('core/store_collection');
        self::assertInstanceOf(Varien_Data_Collection_Db::class, $collection);

        $deprecations = [];
        $error = null;
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            (new ReflectionMethod(Subject::class, '_applyCollectionModifiers'))->invoke($subject, $collection);
        } catch (Mage_Api2_Exception $mageApi2Exception) {
            $error = $mageApi2Exception->getMessage();
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame($expectedError, $error);
    }

    /**
     * Customers and guests may only pick an active store view; admin users may pick any store
     *
     * @param null|array<int, string>|string $storeParam
     * @param null|int                       $expected   store id, or null for the error
     */
    #[DataProvider('provideGetStoreData')]
    #[Group('Model')]
    public function testGetStore(string $userType, null|array|string $storeParam, ?int $expected, bool $hasDefaultStoreView = true): void
    {
        $request = $this->createPartialMock(Mage_Api2_Model_Request::class, ['getParam']);
        $request->method('getParam')->willReturnCallback(
            static fn(string $key, mixed $default = null): mixed => $key === 'store' ? $storeParam : $default,
        );
        $subject = new class extends Subject {};
        $subject->setRequest($request);
        $subject->setUserType($userType);

        $app = Mage::app();
        $properties = [];
        foreach (['_stores', '_isInstalled', '_websites', '_groups'] as $name) {
            $property = new ReflectionProperty(Mage_Core_Model_App::class, $name);
            $properties[$name] = [$property, $property->getValue($app)];
        }

        $stores = $properties['_stores'][1];
        $groups = $properties['_groups'][1];

        $adminStore = $this->createStore(0, self::ADMIN_STORE_CODE, true);
        $stores[0] = $adminStore;
        $stores[self::ADMIN_STORE_CODE] = $adminStore;
        $defaultStore = $this->createStore(self::DEFAULT_STORE_ID, self::DEFAULT_STORE_CODE, false);
        $stores[self::DEFAULT_STORE_ID] = $defaultStore;
        $stores[self::DEFAULT_STORE_CODE] = $defaultStore;
        foreach ([[self::ACTIVE_STORE_ID, self::ACTIVE_STORE_CODE, true], [self::INACTIVE_STORE_ID, self::INACTIVE_STORE_CODE, false]] as [$id, $code, $isActive]) {
            $store = $this->createStore($id, $code, $isActive);
            $stores[$id] = $store;
            $stores[$code] = $store;
        }

        // a default store view that is not active: without a store parameter it is still used, as before
        $websites = [];
        if ($hasDefaultStoreView) {
            $group = $this->createPartialMock(Mage_Core_Model_Store_Group::class, ['getDefaultStore']);
            $group->method('getDefaultStore')->willReturn($defaultStore);
            $groups[self::DEFAULT_GROUP_ID] = $group;
            $website = $this->createPartialMock(Mage_Core_Model_Website::class, ['getId']);
            $website->method('getId')->willReturn(1);
            $website->setData(['website_id' => 1, 'is_default' => '1', 'default_group_id' => self::DEFAULT_GROUP_ID]);
            $websites[1] = $website;
        }

        $error = null;
        $result = null;
        try {
            // resolve the stores above without a database, also when the test store is not installed
            $properties['_isInstalled'][0]->setValue($app, true);
            $properties['_stores'][0]->setValue($app, $stores);
            $properties['_groups'][0]->setValue($app, $groups);
            $properties['_websites'][0]->setValue($app, $websites);
            $result = (new ReflectionMethod(Subject::class, '_getStore'))->invoke($subject);
        } catch (Mage_Api2_Exception $mageApi2Exception) {
            $error = $mageApi2Exception;
        } finally {
            foreach ($properties as [$property, $value]) {
                $property->setValue($app, $value);
            }
        }

        if ($expected === null) {
            self::assertInstanceOf(Mage_Api2_Exception::class, $error);
            self::assertSame('Requested store is invalid', $error->getMessage());
            self::assertSame(Mage_Api2_Model_Server::HTTP_BAD_REQUEST, $error->getCode());
            return;
        }

        self::assertNull($error);
        self::assertInstanceOf(Mage_Core_Model_Store::class, $result);
        self::assertSame($expected, $result->getId());
    }

    public static function provideGetStoreData(): Generator
    {
        foreach ([Mage_Api2_Model_Auth_User_Guest::USER_TYPE, Mage_Api2_Model_Auth_User_Customer::USER_TYPE] as $userType) {
            yield "$userType, admin store" => [$userType, self::ADMIN_STORE_CODE, null];
            yield "$userType, inactive store view by code" => [$userType, self::INACTIVE_STORE_CODE, null];
            yield "$userType, inactive store view by id" => [$userType, (string) self::INACTIVE_STORE_ID, null];
            yield "$userType, list of stores" => [$userType, [self::ACTIVE_STORE_CODE], null];
            yield "$userType, active store view by code" => [$userType, self::ACTIVE_STORE_CODE, self::ACTIVE_STORE_ID];
            yield "$userType, active store view by id" => [$userType, (string) self::ACTIVE_STORE_ID, self::ACTIVE_STORE_ID];
            yield "$userType, default store view by code" => [$userType, self::DEFAULT_STORE_CODE, null];
            yield "$userType, no store" => [$userType, null, self::DEFAULT_STORE_ID];
            yield "$userType, empty store" => [$userType, '', self::DEFAULT_STORE_ID];
            yield "$userType, store 0" => [$userType, '0', self::DEFAULT_STORE_ID];
            yield "$userType, no store and no default store view" => [$userType, null, null, false];
        }

        $admin = Mage_Api2_Model_Auth_User_Admin::USER_TYPE;
        yield 'admin, admin store' => [$admin, self::ADMIN_STORE_CODE, 0];
        yield 'admin, inactive store view' => [$admin, self::INACTIVE_STORE_CODE, self::INACTIVE_STORE_ID];
        yield 'admin, active store view' => [$admin, (string) self::ACTIVE_STORE_ID, self::ACTIVE_STORE_ID];
        yield 'admin, no store' => [$admin, null, 0];
        yield 'admin, list of stores' => [$admin, [self::ACTIVE_STORE_CODE], null];
    }

    private function createStore(int $id, string $code, bool $isActive): Mage_Core_Model_Store
    {
        $store = Mage::getModel('core/store');
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $store->setData([
            'store_id'   => $id,
            'code'       => $code,
            'website_id' => $id === 0 ? 0 : 1,
            'is_active'  => $isActive ? '1' : '0',
        ]);

        return $store;
    }
}
