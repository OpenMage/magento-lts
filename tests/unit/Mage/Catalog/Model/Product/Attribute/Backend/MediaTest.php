<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Attribute\Backend;

use Mage;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Attribute_Backend_Media as Subject;
use Mage_Catalog_Model_Product_Media_Config;
use Mage_Core_Exception;
use Mage_Eav_Model_Entity_Attribute;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\Attribute\Backend\MediaTrait;
use ReflectionMethod;
use Varien_Io_File;

final class MediaTest extends OpenMageTest
{
    use MediaTrait;

    private const CONFIG_SINGLETON = '_singleton/catalog/product_media_config';

    private static Subject $subject;

    private string $root = '';

    private string $site = '';

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('catalog/product_attribute_backend_media');
    }

    /**
     * Point the product media config at a throwaway directory so that a regression cannot move
     * files of the checkout. Layout: <root>/site/media/{catalog,tmp/catalog}/product.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . DS . 'openmage-media-' . bin2hex(random_bytes(6));
        $this->site = $this->root . DS . 'site';
        $media = $this->site . DS . 'media';
        mkdir($media . DS . 'catalog' . DS . 'product', 0777, true);
        mkdir($media . DS . 'tmp' . DS . 'catalog' . DS . 'product', 0777, true);
        file_put_contents($this->site . DS . 'protected.txt', 'secret');
        $config = new class extends Mage_Catalog_Model_Product_Media_Config {
            public string $media = '';

            #[Override]
            public function getBaseMediaPath()
            {
                return $this->media . DS . 'catalog' . DS . 'product';
            }

            #[Override]
            public function getBaseTmpMediaPath()
            {
                return $this->media . DS . 'tmp' . DS . 'catalog' . DS . 'product';
            }
        };
        $config->media = $media;
        Mage::unregister(self::CONFIG_SINGLETON);
        Mage::register(self::CONFIG_SINGLETON, $config);
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::CONFIG_SINGLETON);
        (new Varien_Io_File())->rmdir($this->root, true);
        parent::tearDown();
    }

    /**
     * @group Model
     */
    public function testMoveImageFromTmpMovesUploadedImage(): void
    {
        $tmpDir = $this->site . DS . 'media' . DS . 'tmp' . DS . 'catalog' . DS . 'product' . DS . 'a' . DS . 'b';
        mkdir($tmpDir, 0777, true);
        file_put_contents($tmpDir . DS . 'image.jpg', 'jpg');

        $result = (new ReflectionMethod(self::$subject, '_moveImageFromTmp'))->invoke(self::$subject, '/a/b/image.jpg.tmp');

        self::assertSame('/a/b/image.jpg', $result);
        self::assertFileExists($this->site . DS . 'media' . DS . 'catalog' . DS . 'product' . DS . 'a' . DS . 'b' . DS . 'image.jpg');
        self::assertFileDoesNotExist($tmpDir . DS . 'image.jpg');
    }

    /**
     * Gallery entries without a value_id are moved out of media/tmp/catalog/product; the file
     * name comes from the product save request and must not leave the media directories.
     *
     * @dataProvider provideTraversalFileData
     *
     * @group Model
     */
    public function testMoveImageFromTmpRejectsTraversal(string $file): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Detected malicious path or filename input.');

        try {
            (new ReflectionMethod(self::$subject, '_moveImageFromTmp'))->invoke(self::$subject, $file);
        } finally {
            self::assertFileExists($this->site . DS . 'protected.txt');
            self::assertFileDoesNotExist($this->root . DS . 'protected.txt');
        }
    }

    /**
     * @dataProvider provideTraversalFileData
     *
     * @group Model
     */
    public function testCopyImageRejectsTraversal(string $file): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Detected malicious path or filename input.');

        (new ReflectionMethod(self::$subject, '_copyImage'))->invoke(self::$subject, $file);
    }

    /**
     * @dataProvider provideValidFileData
     *
     * @group Model
     */
    public function testValidateImageFileAcceptsGalleryNames(string $file): void
    {
        self::assertNull((new ReflectionMethod(self::$subject, '_validateImageFile'))->invoke(self::$subject, $file));
    }

    /**
     * @group Model
     */
    public function testValidateNewImageFileAcceptsUploadedImage(): void
    {
        $this->createTmpImage('/a/b/image.jpg');
        $method = new ReflectionMethod(self::$subject, '_validateNewImageFile');

        self::assertNull($method->invoke(self::$subject, '/a/b/image.jpg.tmp'));
        self::assertNull($method->invoke(self::$subject, '/a/b/image.jpg'));
    }

    /**
     * The product editor puts the file name of a new gallery row into its row template, so it must be a name
     * the uploader produces. The file exists, so only the name is refused.
     *
     * @dataProvider provideUnsafeNewImageFileData
     *
     * @group Model
     */
    public function testValidateNewImageFileRefusesUnsafeName(string $file): void
    {
        $this->createTmpImage(str_ends_with($file, '.tmp') ? substr($file, 0, -4) : $file);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('The image file name is not valid.');

        (new ReflectionMethod(self::$subject, '_validateNewImageFile'))->invoke(self::$subject, $file);
    }

    /**
     * @group Model
     */
    public function testValidateNewImageFileRefusesNameWithoutUpload(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('The uploaded image file was not found.');

        (new ReflectionMethod(self::$subject, '_validateNewImageFile'))->invoke(self::$subject, '/a/b/missing.jpg.tmp');
    }

    /**
     * @group Model
     */
    public function testBeforeSaveChecksEveryNewImageBeforeMovingAny(): void
    {
        $uploaded = $this->createTmpImage('/a/b/image.jpg');
        $backend = Mage::getModel('catalog/product_attribute_backend_media');
        $backend->setAttribute((new Mage_Eav_Model_Entity_Attribute())->setAttributeCode('media_gallery'));

        $product = (new Mage_Catalog_Model_Product())->setData('media_gallery', [
            'images' => json_encode([
                ['file' => '/a/b/image.jpg.tmp', 'label' => '', 'position' => 1],
                ['file' => "/a/b/x'onmouseover='alert(1)'.jpg", 'label' => '', 'position' => 2],
            ]),
            'values' => '{}',
        ]);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('The image file name is not valid.');

        try {
            $backend->beforeSave($product);
        } finally {
            // The valid upload listed first was not moved out of the tmp directory.
            self::assertFileExists($uploaded);
        }
    }

    private function createTmpImage(string $file): string
    {
        $path = $this->site . DS . 'media' . DS . 'tmp' . DS . 'catalog' . DS . 'product' . str_replace('/', DS, $file);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, 'jpg');
        return $path;
    }
}
