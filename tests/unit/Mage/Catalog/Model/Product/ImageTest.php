<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Exception;
use Generator;
use Override;
use Mage;
use Mage_Catalog_Model_Product_Image as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\ImageTrait;
use ReflectionProperty;
use Varien_Io_File;

final class ImageTest extends OpenMageTest
{
    use ImageTrait;

    private static Subject $subject;

    /**
     * Temporary directory that holds the product media directory ("base") and files outside it
     */
    private string $root = '';

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('catalog/product_image');
    }

    protected function tearDown(): void
    {
        if ($this->root !== '') {
            $this->setBaseMediaPath(null);
            (new Varien_Io_File())->rmdir($this->root, true);
            $this->root = '';
        }

        parent::tearDown();
    }

    #[Group('Model')]
    #[DataProvider('provideSetSizeData')]
    public function testSetSize(array $expected, string $value): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setSize($value));
        self::assertSame($expected['width'], self::$subject->getWidth(), 'Width does not match');
        self::assertSame($expected['height'], self::$subject->getHeight(), 'Height does not match');
    }

    /**
     * A value inside the product media directory is used, and its cache file stays inside the cache directory
     *
     * A symlinked file or subdirectory that the merchant placed inside the directory keeps working.
     *
     * @param non-empty-string $expected
     */
    #[Group('Model')]
    #[DataProvider('provideSetBaseFileInsideData')]
    public function testSetBaseFileUsesFileInsideMediaDirectory(string $value, string $expected): void
    {
        $base = $this->createMediaDirectory();
        if (str_contains($value, 'link') && !is_link($base . '/link')) {
            self::markTestSkipped('Symlinks are not supported here.');
        }

        $subject = $this->createSubject()->setBaseFile($value);

        self::assertSame($base . $expected, $subject->getBaseFile());
        self::assertStringStartsWith($base . '/cache/', $subject->getNewFile());
        self::assertStringEndsWith($expected, $subject->getNewFile());
    }

    /**
     * @return Generator<string, array{string, string}>
     */
    public static function provideSetBaseFileInsideData(): Generator
    {
        yield 'leading slash' => ['/c/a/canary.png', '/c/a/canary.png'];
        yield 'no leading slash' => ['c/a/canary.png', '/c/a/canary.png'];
        yield 'symlinked file' => ['/c/a/link.png', '/c/a/link.png'];
        yield 'symlinked subdirectory' => ['/link/canary.png', '/link/canary.png'];
    }

    /**
     * A value that leaves the product media directory is treated as a missing file: the placeholder is used
     */
    #[Group('Model')]
    #[DataProvider('provideSetBaseFileOutsideData')]
    public function testSetBaseFileFallsBackToPlaceholderOutsideMediaDirectory(string $value): void
    {
        $base = $this->createMediaDirectory();

        $subject = $this->createSubject()->setBaseFile($value);

        self::assertStringEndsWith('/images/catalog/product/placeholder/image.jpg', $subject->getBaseFile());
        self::assertStringNotContainsString($this->root . '/', $subject->getBaseFile());
        self::assertStringStartsWith($base . '/cache/', $subject->getNewFile());
        self::assertStringNotContainsString('..', $subject->getNewFile());
    }

    /**
     * @return Generator<string, array{string}>
     */
    public static function provideSetBaseFileOutsideData(): Generator
    {
        yield 'parent segments to a file outside' => ['/../private/canary.png'];
        yield 'parent segments without leading slash' => ['../private/canary.png'];
        yield 'parent segments through an existing directory' => ['/c/a/../../../private/canary.png'];
    }

    /**
     * The cache file is built from the destination subdirectory, so it must not contain a parent segment either
     */
    #[Group('Model')]
    public function testSetBaseFileRefusesDestinationSubdirOutsideCache(): void
    {
        $this->createMediaDirectory();

        $subject = $this->createSubject()->setDestinationSubdir('../../x');

        $this->expectException(Exception::class);
        $subject->setBaseFile('/c/a/canary.png');
    }

    private function createSubject(): Subject
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('catalog/product_image');
        $subject->setDestinationSubdir('image');

        return $subject;
    }

    /**
     * Create <root>/base/c/a/canary.png and <root>/private/canary.png, with the symlinks
     * <root>/base/c/a/link.png to that file and <root>/base/link to <root>/private (other storage)
     *
     * @return string the product media directory ("base")
     */
    private function createMediaDirectory(): string
    {
        $this->root = sys_get_temp_dir() . DS . 'openmage-product-image-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/base/c/a', 0777, true);
        mkdir($this->root . '/private', 0777, true);
        touch($this->root . '/base/c/a/canary.png');
        touch($this->root . '/private/canary.png');
        @symlink($this->root . '/private/canary.png', $this->root . '/base/c/a/link.png');
        @symlink($this->root . '/private', $this->root . '/base/link');

        $base = $this->root . '/base';
        $this->setBaseMediaPath($base);

        return $base;
    }

    private function setBaseMediaPath(?string $path): void
    {
        $property = new ReflectionProperty(Subject::class, '_baseMediaPath');
        $property->setValue(null, $path);
    }
}
