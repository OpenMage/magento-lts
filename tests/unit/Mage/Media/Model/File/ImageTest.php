<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Media\Model\File;

use Mage;
use Mage_Media_Model_File_Image as Subject;
use Mage_Media_Model_Image;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Media\Model\File\ImageTrait;
use Varien_Object;

final class ImageTest extends OpenMageTest
{
    use ImageTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('media/file_image');
    }

    /**
     * @dataProvider provideLoad
     * @param mixed      $file
     * @param null|mixed $field
     * @group Model
     */
    public function testLoad(Mage_Media_Model_Image $object, $file, $field = null): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->load($object, $file, $field));
    }

    /**
     * @dataProvider provideSave
     * @group Model
     */
    public function testSave(Mage_Media_Model_Image $object): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->save($object));
    }

    /**
     * @dataProvider provideDelete
     * @group Model
     */
    public function testDelete(Mage_Media_Model_Image $object): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->delete($object));
    }

    /**
     * @dataProvider provideGetImage
     * @group Model
     */
    public function testGetImage(Mage_Media_Model_Image $object): void
    {
        self::markTestIncomplete('Mage_Core_Exception: The image does not exist or is invalid.');
        /** @phpstan-ignore deadCode.unreachable */
        self::assertInstanceOf(Subject::class, self::$subject->getImage($object));
    }

    /**
     * @dataProvider provideTmpGetImage
     * @group Model
     */
    public function testGetTmpImage(Mage_Media_Model_Image $object): void
    {
        self::markTestIncomplete('Path must not be empty');
        /** @phpstan-ignore deadCode.unreachable */
        self::assertInstanceOf(Subject::class, self::$subject->getTmpImage($object));
    }
    /**
     * @dataProvider provideResize
     * @group Model
     */
    public function testResize(Mage_Media_Model_Image $object): void
    {
        self::markTestIncomplete('Path must not be empty');
        /** @phpstan-ignore deadCode.unreachable */
        self::assertInstanceOf(Subject::class, self::$subject->resize($object));
    }
    /**
     * @dataProvider provideWatermark
     * @group Model
     */
    public function testWatermark(Mage_Media_Model_Image $object): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->watermark($object));
    }

    /**
     * @dataProvider provideSaveAs
     * @group Model
     */
    public function testSaveAs(Mage_Media_Model_Image $object, ?string $extension = null): void
    {
        self::markTestIncomplete('Path must not be empty');
        /** @phpstan-ignore deadCode.unreachable */
        self::assertInstanceOf(Subject::class, self::$subject->saveAs($object, $extension));
    }

    /**
     * @dataProvider provideGetDimensions
     * @group Model
     */
    public function testGetDimensions(Mage_Media_Model_Image $object): void
    {
        self::markTestIncomplete('Path must not be empty');
        /** @phpstan-ignore deadCode.unreachable */
        self::assertInstanceOf(Varien_Object::class, self::$subject->getDimensions($object));
    }

    /**
     * @dataProvider provideDestroyResource
     * @param null $resource or GDImage|resource
     * @group Model
     */
    public function testDestroyResource(&$resource): void
    {
        self::markTestIncomplete('Data set "null" is invalid');
        /** @phpstan-ignore deadCode.unreachable */
        self::assertInstanceOf(Subject::class, self::$subject->destroyResource($resource));
    }

    /**
     * @dataProvider provideHasSpecialImage
     * @group Model
     */
    public function testHasSpecialImage(bool $expected, Mage_Media_Model_Image $object): void
    {
        $result = $object->hasSpecialImage();
        self::assertSame($expected, $result);
    }
}
