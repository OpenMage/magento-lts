<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\File\Validator;

use Mage;
use Mage_Core_Exception;
use Mage_Core_Model_File_Validator_Image as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\File\Validator\ImageTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class ImageTest extends OpenMageTest
{
    use ImageTrait;

    private Subject $subject;

    private ?string $filePath = null;

    protected function setUp(): void
    {
        parent::setUp();
        $subject = Mage::getModel('core/file_validator_image');
        self::assertInstanceOf(Subject::class, $subject);
        $this->subject = $subject;
    }

    protected function tearDown(): void
    {
        if ($this->filePath !== null && is_file($this->filePath)) {
            unlink($this->filePath);
        }
        parent::tearDown();
    }

    /**
     * Content that is not an image must be refused with the validator's own message, without PHP errors:
     * in developer mode Magento turns those into exceptions, and otherwise it logs them.
     *
     * @group Model
     */
    #[DataProvider('provideNotAnImage')]
    public function testValidateRefusesContentThatIsNotAnImage(string $content): void
    {
        self::assertSame(
            ['Invalid MIME type.', []],
            $this->validateCapturingErrors($this->writeFile($content)),
        );
    }

    /**
     * @group Model
     */
    public function testValidateRefusesCorruptImage(): void
    {
        if (!extension_loaded('gd')) {
            self::markTestSkipped('The gd extension is required to reprocess images');
        }

        // A PNG signature and header that getimagesize() accepts, without any image data
        $png = "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', 3, 2) . "\x08\x02\x00\x00\x00" . pack('N', 0);

        self::assertSame(
            ['Invalid image.', []],
            $this->validateCapturingErrors($this->writeFile($png)),
        );
    }

    /**
     * @group Model
     */
    public function testValidateRefusesPharPath(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Invalid image path.');
        $this->subject->validate('phar://' . $this->writeFile('not an image') . '/image.png');
    }

    /**
     * @group Model
     */
    public function testValidateReprocessesImage(): void
    {
        if (!extension_loaded('gd')) {
            self::markTestSkipped('The gd extension is required to reprocess images');
        }

        $image = imagecreatetruecolor(3, 2);
        self::assertNotFalse($image);
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        // Data after the image end marker, as in an image carrying a payload
        $filePath = $this->writeFile($png . '<?php echo "payload"; ?>');

        self::assertNull($this->subject->validate($filePath));

        $imageInfo = getimagesize($filePath);
        self::assertIsArray($imageInfo);
        self::assertSame([3, 2, IMAGETYPE_PNG], [$imageInfo[0], $imageInfo[1], $imageInfo[2]]);
        self::assertStringNotContainsString('payload', (string) file_get_contents($filePath));
    }

    /**
     * @param callable-string $outputFunction
     * @group Model
     */
    #[DataProvider('provideValidateImageTypes')]
    public function testValidateReprocessesImageTypes(int $imageType, string $outputFunction): void
    {
        if (!extension_loaded('gd')) {
            self::markTestSkipped('The gd extension is required to reprocess images');
        }

        $originalDeveloperMode = Mage::getIsDeveloperMode();
        Mage::setIsDeveloperMode(true);
        try {
            $image = imagecreatetruecolor(16, 8);
            self::assertNotFalse($image);
            $filePath = $this->writeFile('');
            $outputFunction($image, $filePath);

            self::assertNull($this->subject->validate($filePath));

            $size = getimagesize($filePath);
            self::assertIsArray($size);
            self::assertSame([16, 8, $imageType], [$size[0], $size[1], $size[2]]);
        } finally {
            Mage::setIsDeveloperMode($originalDeveloperMode);
        }
    }

    /**
     * Magento's error handler logs PHP errors instead of letting PHPUnit report them, so they are collected here
     *
     * @return array{string, list<string>} the exception message and the PHP errors raised
     */
    private function validateCapturingErrors(string $filePath): array
    {
        $errors = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$errors): bool {
            if ((error_reporting() & $errno) !== 0) {
                $errors[] = $errstr;
            }

            return true;
        });
        try {
            $this->subject->validate($filePath);
            self::fail('The file must be refused');
        } catch (Mage_Core_Exception $mageCoreException) {
            return [$mageCoreException->getMessage(), $errors];
        } finally {
            restore_error_handler();
        }
    }

    private function writeFile(string $content): string
    {
        $filePath = tempnam(sys_get_temp_dir(), 'om-image-validator-');
        self::assertIsString($filePath);
        file_put_contents($filePath, $content);
        $this->filePath = $filePath;
        return $filePath;
    }
}
