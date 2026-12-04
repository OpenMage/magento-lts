<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Model\Attribute\Data;

use Mage_Core_Exception;
use Mage_Customer_Model_Address;
use Mage_Customer_Model_Attribute;
use Mage_Eav_Model_Attribute_Data_Image as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Attribute\Data\ImageTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

final class ImageTest extends OpenMageTest
{
    use ImageTrait;

    /** A 1x1 GIF image */
    private const GIF = "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,"
        . "\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;";

    /** The header of a 1x1 PNG image, which is what getimagesize() reads */
    private const PNG = "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00\x1f\x15\xc4\x89";

    /** The header of a 1x1 JPEG image, which is what getimagesize() reads */
    private const JPEG = "\xff\xd8\xff\xe0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00"
        . "\xff\xc0\x00\x11\x08\x00\x01\x00\x01\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01\xff\xd9";

    /**
     * An image attribute applies the extension rules of file attributes to the uploaded name, and its allow-list
     * to the extension of the detected image type
     *
     * @covers Mage_Eav_Model_Attribute_Data_Image::validateValue()
     * @param IMAGETYPE_GIF|IMAGETYPE_JPEG|IMAGETYPE_PNG $imageType
     * @param list<string>|true                          $expected
     * @group Model
     */
    #[DataProvider('provideUploadImageName')]
    public function testValidateValueChecksTheFileName(string $fileName, int $imageType, ?string $allowList, array|bool $expected): void
    {
        $tmpName = $this->createTempFile(match ($imageType) {
            IMAGETYPE_GIF => self::GIF,
            IMAGETYPE_PNG => self::PNG,
            IMAGETYPE_JPEG => self::JPEG,
        });

        try {
            $result = $this->createSubject($allowList, true)->validateValue([
                'name' => $fileName,
                'type' => 'image/png',
                'tmp_name' => $tmpName,
                'error' => UPLOAD_ERR_OK,
                'size' => 10,
            ]);
        } finally {
            unlink($tmpName);
        }

        self::assertSame($expected, $result);
    }

    /**
     * A file that was not uploaded with the request is refused, whatever its name
     *
     * @covers Mage_Eav_Model_Attribute_Data_Image::validateValue()
     * @group Model
     */
    public function testValidateValueRefusesAFileThatIsNotAnUpload(): void
    {
        $tmpName = $this->createTempFile(self::GIF);

        try {
            $result = $this->createSubject('gif')->validateValue([
                'name' => 'photo.gif',
                'type' => 'image/gif',
                'tmp_name' => $tmpName,
                'error' => UPLOAD_ERR_OK,
                'size' => 10,
            ]);
        } finally {
            unlink($tmpName);
        }

        self::assertSame(['"Photo" is not a valid file'], $result);
    }

    /**
     * An image is stored with the extension of its detected type, whatever name it was uploaded with
     *
     * @covers Mage_Eav_Model_Attribute_Data_Image::getUploadFileName()
     * @group Model
     */
    #[DataProvider('provideStoredImageName')]
    public function testUploadFileNameHasTheDetectedImageExtension(string $expected, string $fileName): void
    {
        $tmpName = $this->createTempFile(self::GIF);
        try {
            $method = new ReflectionMethod(Subject::class, 'getUploadFileName');
            self::assertSame($expected, $method->invoke($this->createSubject(null), ['name' => $fileName, 'tmp_name' => $tmpName]));
        } finally {
            unlink($tmpName);
        }
    }

    /**
     * @covers Mage_Eav_Model_Attribute_Data_Image::getUploadFileName()
     * @group Model
     */
    public function testUploadFileNameRefusesAFileThatIsNotAnImage(): void
    {
        $tmpName = $this->createTempFile('<html></html>');
        try {
            $this->expectException(Mage_Core_Exception::class);
            (new ReflectionMethod(Subject::class, 'getUploadFileName'))
                ->invoke($this->createSubject(null), ['name' => 'photo.gif', 'tmp_name' => $tmpName]);
        } finally {
            unlink($tmpName);
        }
    }

    /**
     * @param bool $uploaded whether the subject takes any file for one uploaded with the request
     */
    private function createSubject(?string $allowList, bool $uploaded = false): Subject
    {
        $attribute = new Mage_Customer_Model_Attribute();
        $attribute->setData([
            'attribute_code' => 'photo',
            'store_label' => 'Photo',
            'is_required' => 0,
            'validate_rules' => $allowList === null ? [] : ['file_extensions' => $allowList],
        ]);

        if ($uploaded) {
            $subject = $this->createPartialMock(Subject::class, ['isUploadedFile']);
            $subject->method('isUploadedFile')->willReturn(true);
        } else {
            $subject = new Subject();
        }

        $subject->setAttribute($attribute)->setEntity(new Mage_Customer_Model_Address());

        return $subject;
    }

    private function createTempFile(string $content): string
    {
        $tmpName = tempnam(sys_get_temp_dir(), 'omimg');
        self::assertIsString($tmpName);
        file_put_contents($tmpName, $content);

        return $tmpName;
    }
}
