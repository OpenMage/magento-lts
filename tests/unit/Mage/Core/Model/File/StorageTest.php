<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\File;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Model_File_Storage as Subject;
use Mage_Core_Model_File_Storage_Database;
use Mage_Core_Model_File_Storage_Flag;
use Mage_Core_Model_Resource_File_Storage_Database;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\File\StorageTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Varien_Db_Adapter_Pdo_Mysql;

final class StorageTest extends OpenMageTest
{
    use StorageTrait;

    private const ALLOWED_RESOURCES = ['css', 'catalog', 'custom_options', 'wysiwyg/images'];

    public static function provideScriptResourcePaths(): iterable
    {
        yield 'catalog image' => ['media/catalog/product/a/b/c.jpg', 'media', 'catalog/product/a/b/c.jpg'];
        yield 'doubled slashes' => ['media//catalog//c.jpg', 'media', 'catalog/c.jpg'];
        yield 'dot segment' => ['media/./custom_options/x.svg', 'media', 'custom_options/x.svg'];
        yield 'backslash' => ['media\\custom_options\\x.svg', 'media', 'custom_options/x.svg'];
        yield 'media directory case' => ['MEDIA/catalog/c.jpg', 'media', 'catalog/c.jpg'];
        yield 'media directory with separator' => ['media/catalog/c.jpg', 'media/', 'catalog/c.jpg'];
        yield 'other directory' => ['skin/frontend/x.css', 'media', null];
        yield 'media prefix of a sibling' => ['mediafoo/catalog/c.jpg', 'media', null];
        yield 'media directory itself' => ['media/', 'media', null];
        yield 'parent segment' => ['media/catalog/../custom_options/x.svg', 'media', null];
        yield 'empty media directory' => ['catalog/c.jpg', '', null];
    }

    #[DataProvider('provideScriptResourcePaths')]
    #[Group('Model')]
    public function testGetScriptResourcePath(string $pathInfo, string $mediaDirectory, ?string $expected): void
    {
        self::assertSame($expected, Subject::getScriptResourcePath($pathInfo, $mediaDirectory));
    }

    public static function provideScriptResources(): iterable
    {
        yield 'catalog image' => ['catalog/product/c.jpg', self::ALLOWED_RESOURCES, true];
        yield 'catalog case' => ['Catalog/product/c.jpg', self::ALLOWED_RESOURCES, true];
        yield 'nested entry' => ['wysiwyg/images/a.png', self::ALLOWED_RESOURCES, true];
        yield 'nested entry, other subdirectory' => ['wysiwyg/other/a.png', self::ALLOWED_RESOURCES, false];
        yield 'entry as prefix of a directory name' => ['catalogfoo/c.jpg', self::ALLOWED_RESOURCES, false];
        yield 'not listed' => ['email/logo.png', self::ALLOWED_RESOURCES, false];
        yield 'custom options, listed' => ['custom_options/quote/a/b/x.svg', self::ALLOWED_RESOURCES, false];
        yield 'custom options, mixed case' => ['Custom_Options/quote/a/b/x.svg', self::ALLOWED_RESOURCES, false];
        yield 'custom options, dot segment' => ['./custom_options/x.svg', self::ALLOWED_RESOURCES, false];
        yield 'custom options, leading slash' => ['/custom_options/x.svg', self::ALLOWED_RESOURCES, false];
        yield 'custom options, backslash' => ['custom_options\\x.svg', self::ALLOWED_RESOURCES, false];
        yield 'customer, listed' => ['customer/a/b/x.svg', ['customer'], false];
        yield 'customer address, listed' => ['customer_address/a/b/x.svg', ['customer_address'], false];
        yield 'customer address, mixed case' => ['Customer_Address/a/b/x.svg', ['customer_address'], false];
        yield 'downloadable, listed' => ['downloadable/files/x.zip', ['downloadable'], false];
        yield 'import, listed' => ['import/x.csv', ['import'], false];
        yield 'parent segment' => ['catalog/../custom_options/x.svg', self::ALLOWED_RESOURCES, false];
        yield 'empty entry' => ['email/logo.png', [''], false];
        yield 'separator-only entry' => ['email/logo.png', ['/', '.'], false];
        yield 'non-string entry' => ['email/logo.png', [[], null], false];
        yield 'empty resource' => ['', self::ALLOWED_RESOURCES, false];
    }

    /**
     * @param array<mixed> $allowedResources
     */
    #[DataProvider('provideScriptResources')]
    #[Group('Model')]
    public function testIsScriptResourceAllowed(string $resource, array $allowedResources, bool $expected): void
    {
        self::assertSame($expected, Subject::isScriptResourceAllowed($resource, $allowedResources));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideScriptDeniedResources(): iterable
    {
        foreach (Subject::SCRIPT_DENIED_RESOURCES as $resource) {
            yield $resource => [$resource];
        }
    }

    /**
     * The web server serves existing media files without get.php, so each media directory that get.php refuses
     * must also be denied by the shipped Apache and sample nginx configurations.
     */
    #[DataProvider('provideScriptDeniedResources')]
    #[Group('Model')]
    public function testScriptDeniedResourceIsDeniedByWebServer(string $resource): void
    {
        $htaccess = Mage::getBaseDir('media') . DS . $resource . DS . '.htaccess';
        self::assertFileExists($htaccess);
        $rules = (string) file_get_contents($htaccess);
        self::assertStringContainsString('Require all denied', $rules);
        self::assertStringContainsString('Deny from all', $rules);

        foreach (['nginx-admin.conf', 'nginx-frontend.conf'] as $nginxConfig) {
            self::assertStringContainsString(
                "location /media/$resource/ { deny all; }",
                (string) file_get_contents(BP . DS . 'dev' . DS . 'openmage' . DS . $nginxConfig),
            );
        }
    }

    /**
     * get.php reads use_database from its cache to decide whether a cached request may be served from disk.
     */
    #[Group('Model')]
    public function testGetScriptConfig(): void
    {
        $config = Subject::getScriptConfig();

        self::assertArrayHasKey('use_database', $config);
        self::assertFalse($config['use_database']);
        self::assertContains('catalog', $config['allowed_resources']);
        self::assertContainsOnlyString($config['allowed_resources']);
    }

    public static function provideSynchronizeDatabaseDestinations(): iterable
    {
        $source = ['host' => 'db', 'port' => '3306', 'dbname' => 'shop'];
        $sourceServer = ['server_host' => 'db1', 'server_port' => '3306', 'database_name' => 'shop'];

        // the configured connection name and names without their own configuration all reach the source's adapter
        yield 'same connection' => [null, null, false];
        yield 'inactive connection' => [false, null, false];
        yield 'other connection to the same database' => [[...$source, 'host' => 'DB'], null, false];
        yield 'other host name for the same database' => [[...$source, 'host' => '127.0.0.1'], $sourceServer, false];
        yield 'other database on the same server' => [[...$source, 'dbname' => 'media'], [...$sourceServer, 'database_name' => 'media'], true];
        yield 'other server' => [[...$source, 'host' => 'db2'], [...$sourceServer, 'server_host' => 'db2'], true];
    }

    /**
     * Synchronizing clears the destination before reading the source, so it must refuse a destination that
     * reaches the source database, whatever connection name was requested.
     *
     * @param null|array<string, string>|false $destinationConfig null: the source's adapter, false: no adapter
     * @param null|array<string, string>       $destinationServer
     */
    #[DataProvider('provideSynchronizeDatabaseDestinations')]
    #[Group('Model')]
    public function testSynchronizeDatabaseToDatabase(null|array|false $destinationConfig, ?array $destinationServer, bool $expectedRun): void
    {
        $sourceAdapter = $this->createAdapter(
            ['host' => 'db', 'port' => '3306', 'dbname' => 'shop'],
            ['server_host' => 'db1', 'server_port' => '3306', 'database_name' => 'shop'],
        );
        $destinationAdapter = match (true) {
            $destinationConfig === null => $sourceAdapter,
            $destinationConfig === false => false,
            default => $this->createAdapter($destinationConfig, $destinationServer ?? []),
        };

        $source = $this->createDatabaseStorage($sourceAdapter);
        $source->expects(self::never())->method('clear');
        $destination = $this->createDatabaseStorage($destinationAdapter);

        $this->assertSynchronizeRuns($source, $destination, Subject::STORAGE_MEDIA_DATABASE, $expectedRun);
    }

    private function assertSynchronizeRuns(MockObject $source, MockObject $destination, int $type, bool $expectedRun): void
    {
        $source->method('exportDirectories')->willReturn(false);
        $source->method('exportFiles')->willReturn(false);
        $destination->expects($expectedRun ? self::once() : self::never())->method('clear');
        $destination->expects($expectedRun ? self::once() : self::never())->method('init');

        $subject = $this->createPartialMock(Subject::class, ['getStorageModel', 'getSyncFlag']);
        $subject->method('getStorageModel')->willReturnCallback(
            static fn(?int $storage = null, array $params = []): MockObject => $storage === null ? $source : $destination,
        );
        $flag = $this->createMock(Mage_Core_Model_File_Storage_Flag::class);
        $flag->method('setFlagData')->willReturnSelf();
        $subject->expects($expectedRun ? self::once() : self::never())->method('getSyncFlag')->willReturn($flag);

        $subject->synchronize(['type' => $type, 'connection' => 'any_connection']);
    }

    /**
     * @return Mage_Core_Model_File_Storage_Database&MockObject
     */
    private function createDatabaseStorage(false|Varien_Db_Adapter_Pdo_Mysql $adapter): MockObject
    {
        $resource = $this->createMock(Mage_Core_Model_Resource_File_Storage_Database::class);
        $resource->method('getReadConnection')->willReturn($adapter);

        $storage = $this->createMock(Mage_Core_Model_File_Storage_Database::class);
        $storage->method('getResource')->willReturn($resource);

        return $storage;
    }

    /**
     * @param array<string, string> $config
     * @param array<string, string> $server
     */
    private function createAdapter(array $config, array $server): MockObject&Varien_Db_Adapter_Pdo_Mysql
    {
        $adapter = $this->createMock(Varien_Db_Adapter_Pdo_Mysql::class);
        $adapter->method('getConfig')->willReturn($config);
        $adapter->method('fetchRow')->willReturn($server);

        return $adapter;
    }
}
