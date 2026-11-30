<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Oauth2;

use Mage;
use Mage_Admin_Model_User;
use Mage_Api2_Model_Acl_Global_Role;
use Mage_Core_Model_Resource;
use PHPUnit\Framework\Assert;
use Varien_Db_Adapter_Interface;
use Mage_Oauth2_Model_Client;

/**
 * An active admin user with a REST role and an active client acting as that user; removed again after each test
 */
trait FixtureTrait
{
    protected Mage_Admin_Model_User $adminUser;

    protected Mage_Api2_Model_Acl_Global_Role $role;

    protected Mage_Oauth2_Model_Client $client;

    protected string $clientSecret;

    private bool $developerMode;

    protected function createFixtures(): void
    {
        $this->developerMode = Mage::getIsDeveloperMode();
        // CLI requests are never HTTPS; developer mode lifts the transport check
        Mage::setIsDeveloperMode(true);

        $suffix = bin2hex(random_bytes(4));

        /** @var Mage_Admin_Model_User $adminUser */
        $adminUser = Mage::getModel('admin/user');
        $adminUser->setData([
            'username'  => 'oauth2_test_' . $suffix,
            'firstname' => 'OAuth2',
            'lastname'  => 'Test',
            'email'     => 'oauth2_test_' . $suffix . '@example.com',
            'password'  => 'Pw1-' . bin2hex(random_bytes(8)),
            'is_active' => 1,
        ])->save();
        $this->adminUser = Mage::getModel('admin/user')->load($adminUser->getId());

        /** @var Mage_Api2_Model_Acl_Global_Role $role */
        $role = Mage::getModel('api2/acl_global_role');
        $role->setRoleName('oauth2_test_' . $suffix)->save();
        $this->role = $role;

        $this->connection()->insert(
            $this->table('api2/acl_user'),
            ['admin_id' => (int) $this->adminUser->getId(), 'role_id' => (int) $role->getId()],
        );

        $this->client = $this->createClient((int) $this->adminUser->getId());
    }

    protected function createClient(int $adminUserId): Mage_Oauth2_Model_Client
    {
        /** @var Mage_Oauth2_Model_Client $client */
        $client = Mage::getModel('oauth2/client');
        $client->setName('OAuth2 test client')
            ->setAdminUserId($adminUserId)
            ->setIsActive(1);
        $this->clientSecret = $client->generateSecret();
        $client->save();

        return Mage::getModel('oauth2/client')->load($client->getId());
    }

    protected function removeFixtures(): void
    {
        Mage::getModel('oauth2/client')->load($this->client->getId())->delete();
        $this->role->delete();
        $adminUser = Mage::getModel('admin/user')->load($this->adminUser->getId());
        if ((int) $adminUser->getId() > 0) {
            // Cascades to the api2_acl_user row and to any token left behind
            $adminUser->delete();
        }

        Mage::setIsDeveloperMode($this->developerMode);
    }

    protected function countTokens(): int
    {
        $adapter = $this->connection();

        return (int) $adapter->fetchOne(
            $adapter->select()
                ->from($this->table('oauth2/token'), ['COUNT(*)'])
                ->where('client_entity_id = ?', (int) $this->client->getId()),
        );
    }

    protected function connection(): Varien_Db_Adapter_Interface
    {
        /** @var Mage_Core_Model_Resource $resource */
        $resource = Mage::getSingleton('core/resource');
        $adapter = $resource->getConnection('core_write');
        Assert::assertInstanceOf(Varien_Db_Adapter_Interface::class, $adapter);

        return $adapter;
    }

    protected function table(string $entity): string
    {
        /** @var Mage_Core_Model_Resource $resource */
        $resource = Mage::getSingleton('core/resource');

        return $resource->getTableName($entity);
    }
}
