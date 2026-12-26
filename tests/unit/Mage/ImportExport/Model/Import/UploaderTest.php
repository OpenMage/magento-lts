<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ImportExport\Model\Import;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Core_Exception;
use Mage_ImportExport_Model_Import_Uploader;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\ImportExport\Model\Import\UploaderTrait;
use PHPUnit\Framework\MockObject\MockObject;
use Varien_Io_File;

final class UploaderTest extends OpenMageTest
{
    use UploaderTrait;

    /**
     * Temporary directory that holds the import directory and files outside it
     */
    private string $root = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . DS . 'openmage-import-uploader-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/media/import/sub', 0777, true);
        mkdir($this->root . '/media/catalog/product', 0777, true);
        mkdir($this->root . '/private', 0777, true);
        touch($this->root . '/media/import/canary.jpg');
        touch($this->root . '/media/import/sub/canary.jpg');
        touch($this->root . '/private/canary.jpg');
        @symlink($this->root . '/private/canary.jpg', $this->root . '/media/import/link.jpg');
    }

    protected function tearDown(): void
    {
        (new Varien_Io_File())->rmdir($this->root, true);
        parent::tearDown();
    }

    /**
     * A file inside the import directory is read
     */
    #[Group('Model')]
    #[DataProvider('provideInsideData')]
    public function testMoveReadsFileInsideImportDirectory(string $fileName, string $expected): void
    {
        if ($fileName === 'link.jpg' && !is_link($this->root . '/media/import/link.jpg')) {
            self::markTestSkipped('Symlinks are not supported here.');
        }

        $uploader = $this->createUploader();
        $uploader->expects(self::once())
            ->method('_setUploadFile')
            ->with(realpath($this->root . '/media/import/' . $expected));

        $uploader->move($fileName);
    }

    /**
     * @return Generator<string, array{string, string}>
     */
    public static function provideInsideData(): Generator
    {
        yield 'file name' => ['canary.jpg', 'canary.jpg'];
        yield 'leading slash' => ['/canary.jpg', 'canary.jpg'];
        yield 'subdirectory' => ['sub/canary.jpg', 'sub/canary.jpg'];
        yield 'symlink placed inside the import directory' => ['link.jpg', 'link.jpg'];
    }

    /**
     * A name with a parent segment or NUL byte, or one that names no file, is refused before anything is read
     */
    #[Group('Model')]
    #[DataProvider('provideOutsideData')]
    public function testMoveRefusesFileOutsideImportDirectory(string $fileName): void
    {
        $uploader = $this->createUploader();
        $uploader->expects(self::never())->method('_setUploadFile');

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('was not found in the import directory');
        $uploader->move($fileName);
    }

    /**
     * @return Generator<string, array{string}>
     */
    public static function provideOutsideData(): Generator
    {
        yield 'parent segments' => ['../../private/canary.jpg'];
        yield 'parent segments after a subdirectory' => ['sub/../../../private/canary.jpg'];
        yield 'parent segment that stays inside' => ['sub/../canary.jpg'];
        yield 'backslash parent segments' => ['..\\..\\private\\canary.jpg'];
        yield 'NUL byte' => ["canary.jpg\0"];
        yield 'missing file' => ['missing.jpg'];
        yield 'import directory itself' => ['.'];
    }

    /**
     * An uploader that neither validates nor copies the source file
     *
     * @return Mage_ImportExport_Model_Import_Uploader&MockObject
     */
    private function createUploader(): Mage_ImportExport_Model_Import_Uploader
    {
        $uploader = $this->createPartialMock(Mage_ImportExport_Model_Import_Uploader::class, ['_setUploadFile', 'save']);
        $uploader->method('save')->willReturn(['name' => 'canary.jpg', 'file' => '/c/a/canary.jpg']);

        self::assertTrue($uploader->setTmpDir($this->root . '/media/import'));
        self::assertTrue($uploader->setDestDir($this->root . '/media/catalog/product'));

        return $uploader;
    }
}
