<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Media;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Catalog_Model_Product_Media_Config as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\Media\ConfigTrait;
use Varien_Io_File;

final class ConfigTest extends OpenMageTest
{
    use ConfigTrait;

    private static Subject $subject;

    private string $root = '';

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('catalog/product_media_config');
    }

    protected function tearDown(): void
    {
        if ($this->root !== '') {
            (new Varien_Io_File())->rmdir($this->root, true);
            $this->root = '';
        }

        parent::tearDown();
    }

    #[Group('Model')]
    #[DataProvider('provideIsValidFileData')]
    public function testIsValidFile(mixed $file, bool $expected): void
    {
        self::assertSame($expected, self::$subject->isValidFile($file));
    }

    /**
     * @return Generator<string, array{mixed, bool}>
     */
    public static function provideIsValidFileData(): Generator
    {
        yield 'dispersed file' => ['/c/a/canary.png', true];
        yield 'without leading slash' => ['c/a/canary.png', true];
        yield 'placeholder setting' => ['/placeholder/default/image.jpg', true];
        yield 'dots inside a name' => ['/c/a/my..image.png', true];
        yield 'parent segment' => ['/../../../../private/ext/canary.png', false];
        yield 'parent segment in the middle' => ['/c/a/../../../x.png', false];
        yield 'parent segment at the end' => ['/c/a/..', false];
        yield 'bare parent' => ['..', false];
        yield 'backslash parent segment' => ['\\..\\..\\x.png', false];
        yield 'mixed slashes' => ['/c/..\\x.png', false];
        yield 'NUL byte' => ["/c/a/x.png\0.php", false];
        yield 'empty string' => ['', false];
        yield 'null' => [null, false];
        yield 'array' => [['/c/a/x.png'], false];
    }

    #[Group('Model')]
    public function testIsPathInsideDirectory(): void
    {
        $this->root = sys_get_temp_dir() . DS . 'openmage-media-config-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/base/c/a', 0777, true);
        mkdir($this->root . '/base-sibling');
        mkdir($this->root . '/storage');
        touch($this->root . '/base/c/a/x.jpg');
        touch($this->root . '/base-sibling/y.png');
        touch($this->root . '/storage/z.png');
        touch($this->root . '/outside.png');

        $base = $this->root . '/base';
        self::assertTrue(self::$subject->isPathInsideDirectory($base . '/c/a/x.jpg', $base));
        self::assertTrue(self::$subject->isPathInsideDirectory($base . '/c/a/x.jpg', $base . '/'));
        self::assertTrue(self::$subject->isPathInsideDirectory($base . '//c/./a/x.jpg', $base), 'Repeated separators and "." segments');
        self::assertTrue(self::$subject->isPathInsideDirectory($base . '/c/../c/a/x.jpg', $base), 'A ".." segment that resolves inside');
        self::assertTrue(self::$subject->isPathInsideDirectory($base . '/missing.jpg', $base), 'Inside as written');
        self::assertFalse(self::$subject->isPathInsideDirectory($base, $base), 'The directory itself');
        self::assertFalse(self::$subject->isPathInsideDirectory($base . '/../outside.png', $base));
        self::assertFalse(self::$subject->isPathInsideDirectory($base . '/../missing.png', $base));
        self::assertFalse(
            self::$subject->isPathInsideDirectory($base . '/../base-sibling/y.png', $base),
            'A sibling directory that shares the prefix is outside',
        );
        self::assertFalse(self::$subject->isPathInsideDirectory($base . '-sibling/y.png', $base));
        self::assertFalse(self::$subject->isPathInsideDirectory($this->root . '/outside.png', $base));

        if (@symlink($this->root . '/storage', $base . '/ext') && @symlink($this->root . '/outside.png', $base . '/link.png')) {
            self::assertTrue(
                self::$subject->isPathInsideDirectory($base . '/ext/z.png', $base),
                'A symlinked subdirectory inside the directory',
            );
            self::assertTrue(
                self::$subject->isPathInsideDirectory($base . '/link.png', $base),
                'A symlinked file inside the directory',
            );
        }
    }
}
