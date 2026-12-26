<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Attribute\Media;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Catalog_Model_Product_Attribute_Media_Api as Subject;
use Mage_Catalog_Model_Product_Media_Config;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\Attribute\Media\ApiTrait;
use ReflectionMethod;
use Varien_Io_File;

final class ApiTest extends OpenMageTest
{
    use ApiTrait;

    private const SCRIPT = "<?php echo 1;\n";

    /**
     * Temporary directory that holds the product media directory ("base") and files outside it
     */
    private string $root = '';

    protected function tearDown(): void
    {
        if ($this->root !== '') {
            (new Varien_Io_File())->rmdir($this->root, true);
            $this->root = '';
        }
        parent::tearDown();
    }

    /**
     * An image replaces the gallery file, re-encoded, so data appended to it is dropped
     */
    #[Group('Model')]
    public function testReplaceImageFileWritesReencodedImage(): void
    {
        $base = $this->createMediaDirectory();

        $this->replaceImageFile('/c/a/canary.png', $this->createPng() . self::SCRIPT);

        $written = (string) file_get_contents($base . '/c/a/canary.png');
        self::assertStringStartsWith("\x89PNG", $written);
        self::assertStringNotContainsString(self::SCRIPT, $written);
        $this->assertNoTemporaryFileLeft();
    }

    /**
     * A file name that leaves the product media directory or is not an image is refused before anything is written
     */
    #[Group('Model')]
    #[DataProvider('provideReplaceImageFileRefusedNameData')]
    public function testReplaceImageFileRefusesName(string $file): void
    {
        $base = $this->createMediaDirectory();

        self::assertSame(
            'Detected malicious path or filename input.',
            $this->getRefusalMessage($file, $this->createPng()),
        );
        self::assertFileDoesNotExist($this->root . '/outside.png');
        self::assertFileDoesNotExist($base . '/c/a/canary.php');
        self::assertFileDoesNotExist($base . '/c/a/canary.phtml');
        self::assertFileDoesNotExist($base . '/c/a/canary.svg');
        self::assertFileDoesNotExist($base . '/c/a/canary');
        self::assertSame('original', file_get_contents($base . '/c/a/canary.png'));
        $this->assertNoTemporaryFileLeft();
    }

    /**
     * Content that is not an image is refused, and the gallery file stays as it was
     */
    #[Group('Model')]
    public function testReplaceImageFileRefusesContentThatIsNotAnImage(): void
    {
        $base = $this->createMediaDirectory();

        self::assertSame('Invalid MIME type.', $this->getRefusalMessage('/c/a/canary.png', self::SCRIPT));
        self::assertSame('original', file_get_contents($base . '/c/a/canary.png'));
        $this->assertNoTemporaryFileLeft();
    }

    /**
     * Content that names a readable image on the server is written as text, not copied from that path
     */
    #[Group('Model')]
    public function testReplaceImageFileDoesNotCopyFileNamedByContent(): void
    {
        $base = $this->createMediaDirectory();
        file_put_contents($this->root . '/private/secret.png', $this->createPng());

        self::assertSame(
            'Invalid MIME type.',
            $this->getRefusalMessage('/c/a/canary.png', $this->root . '/private/secret.png'),
        );
        self::assertSame('original', file_get_contents($base . '/c/a/canary.png'));
        $this->assertNoTemporaryFileLeft();
    }

    /**
     * @return null|string the message of the exception that refused the file, null when it was written
     */
    private function getRefusalMessage(string $file, string $content): ?string
    {
        try {
            $this->replaceImageFile($file, $content);
        } catch (Mage_Core_Exception $mageCoreException) {
            return $mageCoreException->getMessage();
        }

        return null;
    }

    private function replaceImageFile(string $file, string $content): void
    {
        $mediaConfig = $this->createPartialMock(Mage_Catalog_Model_Product_Media_Config::class, ['getBaseMediaPath']);
        $mediaConfig->method('getBaseMediaPath')->willReturn($this->root . '/base');

        $subject = $this->createPartialMock(Subject::class, ['_getMediaConfig']);
        $subject->method('_getMediaConfig')->willReturn($mediaConfig);

        $method = new ReflectionMethod(Subject::class, '_replaceImageFile');
        $method->invoke($subject, $file, $content);
    }

    /**
     * Create <root>/base/c/a/canary.png (content "original") and <root>/private
     *
     * @return string the product media directory ("base")
     */
    private function createMediaDirectory(): string
    {
        $this->root = sys_get_temp_dir() . DS . 'openmage-media-api-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/base/c/a', 0777, true);
        mkdir($this->root . '/private', 0777, true);
        file_put_contents($this->root . '/base/c/a/canary.png', 'original');

        return $this->root . '/base';
    }

    private function createPng(): string
    {
        $image = imagecreatetruecolor(8, 8);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    private function assertNoTemporaryFileLeft(): void
    {
        self::assertSame([], glob(Mage::getBaseDir('var') . DS . 'api' . DS . 'media_update_*'));
    }
}
