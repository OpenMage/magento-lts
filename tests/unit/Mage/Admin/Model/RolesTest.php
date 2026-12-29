<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Admin\Model;

use Override;
use Mage;
use Mage_Admin_Model_Roles as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class RolesTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('admin/roles');
    }

    /**
     * @covers Mage_Admin_Model_Resource_Roles::getRoleUsers()
     * @covers Mage_Admin_Model_Roles::getRoleUsers()
     * @group Model
     */
    public function testGetRoleUsers(): void
    {
        self::assertIsArray(self::$subject->getRoleUsers());
    }

    /**
     * The role editor offers, and Mage_Admin_Model_Resource_Rules::saveRel() stores, exactly the ACL's resources:
     * no <title> or <sort_order> leaves.
     *
     * @covers Mage_Admin_Model_Roles::getResourcesList2D()
     * @group Model
     */
    public function testResourcesList2DMatchesTheAcl(): void
    {
        $acl = Mage::getModel('admin/acl');
        Mage::getSingleton('admin/config')->loadAclResources($acl);
        $expected = $acl->getResources();
        sort($expected);

        $actual = self::$subject->getResourcesList2D();
        sort($actual);

        self::assertSame($expected, $actual);
    }
}
