<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\File;

use Mage;
use Mage_Core_Model_File_Storage as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\File\StorageTrait;
use PHPUnit\Framework\Attributes\DataProvider;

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

    /**
     * @group Model
     */
    #[DataProvider('provideScriptResourcePaths')]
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
     * @group Model
     * @param array<mixed> $allowedResources
     */
    #[DataProvider('provideScriptResources')]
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
     *
     * @group Model
     */
    #[DataProvider('provideScriptDeniedResources')]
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
     *
     * @group Model
     */
    public function testGetScriptConfig(): void
    {
        $config = Subject::getScriptConfig();

        self::assertArrayHasKey('use_database', $config);
        self::assertFalse($config['use_database']);
        self::assertContains('catalog', $config['allowed_resources']);
        self::assertContainsOnly('string', $config['allowed_resources']);
    }
}
