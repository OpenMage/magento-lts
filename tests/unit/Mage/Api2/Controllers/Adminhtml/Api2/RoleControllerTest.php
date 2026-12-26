<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Api2\Controllers\Adminhtml\Api2;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Api2_Adminhtml_Api2_RoleController as Subject;
use Mage_Api2_Model_Acl_Global_Role;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionClass;
use ReflectionMethod;

/**
 * The REST role save keeps only the privileges that api2.xml gives the role's user type, as the edit page offers
 */
final class RoleControllerTest extends OpenMageTest
{
    /**
     * @param array<string, array<string, int>> $postResources
     * @param array<string, array<string, int>> $expected
     */
    #[Group('Controller')]
    #[DataProvider('provideFilterPostResourcesData')]
    public function testFilterPostResources(string $configNodeName, array $postResources, array $expected): void
    {
        $subject = (new ReflectionClass(Subject::class))->newInstanceWithoutConstructor();

        self::assertSame(
            $expected,
            (new ReflectionMethod($subject, 'filterPostResources'))->invoke($subject, $postResources, $configNodeName),
        );
    }

    /**
     * @return Generator<string, array{string, array<string, array<string, int>>, array<string, array<string, int>>}>
     */
    public static function provideFilterPostResourcesData(): Generator
    {
        $guest = Mage_Api2_Model_Acl_Global_Role::ROLE_CONFIG_NODE_NAME_GUEST;
        $customer = Mage_Api2_Model_Acl_Global_Role::ROLE_CONFIG_NODE_NAME_CUSTOMER;
        $admin = Mage_Api2_Model_Acl_Global_Role::ROLE_CONFIG_NODE_NAME_ADMIN;
        $all = ['create' => 1, 'retrieve' => 1, 'update' => 1, 'delete' => 1];

        yield 'guest product' => [$guest, ['product' => $all], ['product' => ['retrieve' => 1]]];
        yield 'guest customer' => [$guest, ['customer' => $all, 'product' => ['retrieve' => 1]], ['product' => ['retrieve' => 1]]];
        yield 'customer own account' => [$customer, ['customer' => $all], ['customer' => ['retrieve' => 1, 'update' => 1]]];
        yield 'admin product' => [$admin, ['product' => $all], ['product' => $all]];
        yield 'unknown resource' => [$admin, ['unknown_resource' => $all], []];
        yield 'all resources' => [$guest, ['all' => ['' => 1]], ['all' => ['' => 1]]];
    }
}
