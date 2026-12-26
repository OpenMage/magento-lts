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
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Api2_Model_Acl as Subject;
use Mage_Api2_Model_Acl_Global_Role;
use Mage_Api2_Model_Acl_Global_Rule;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Api2\Model\AclTrait;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Varien_Data_Collection;

/**
 * A stored rule of the Guest or Customer REST role only grants a privilege that the REST Roles page offers the role
 */
final class AclTest extends OpenMageTest
{
    use AclTrait;

    private const ADMIN_ROLE_ID = 7;

    #[Group('Model')]
    #[DataProvider('provideIsRuleOfferedData')]
    public function testIsRuleOffered(int $roleId, string $resourceId, string $privilege, bool $expected): void
    {
        $roles = new Varien_Data_Collection();
        foreach ([Mage_Api2_Model_Acl_Global_Role::ROLE_GUEST_ID, Mage_Api2_Model_Acl_Global_Role::ROLE_CUSTOMER_ID, self::ADMIN_ROLE_ID] as $id) {
            $roles->addItem((new Mage_Api2_Model_Acl_Global_Role())->setId($id));
        }

        $subject = (new ReflectionClass(Subject::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty($subject, '_rolesCollection'))->setValue($subject, $roles);

        $rule = (new Mage_Api2_Model_Acl_Global_Rule())
            ->setRoleId($roleId)
            ->setResourceId($resourceId)
            ->setPrivilege($privilege);

        self::assertSame($expected, (new ReflectionMethod($subject, 'isRuleOffered'))->invoke($subject, $rule));
    }

    /**
     * @return Generator<string, array{int, string, string, bool}>
     */
    public static function provideIsRuleOfferedData(): Generator
    {
        $guest = Mage_Api2_Model_Acl_Global_Role::ROLE_GUEST_ID;
        $customer = Mage_Api2_Model_Acl_Global_Role::ROLE_CUSTOMER_ID;

        yield 'guest product retrieve' => [$guest, 'product', 'retrieve', true];
        yield 'guest product create' => [$guest, 'product', 'create', false];
        yield 'guest product delete' => [$guest, 'product', 'delete', false];
        yield 'guest customer retrieve' => [$guest, 'customer', 'retrieve', false];
        yield 'guest unknown resource' => [$guest, 'unknown_resource', 'retrieve', false];
        yield 'customer own customer update' => [$customer, 'customer', 'update', true];
        yield 'customer own customer delete' => [$customer, 'customer', 'delete', false];
        yield 'customer product update' => [$customer, 'product', 'update', false];
        yield 'admin product create' => [self::ADMIN_ROLE_ID, 'product', 'create', true];
        yield 'admin customer create is not limited' => [self::ADMIN_ROLE_ID, 'customer', 'create', true];
    }
}
