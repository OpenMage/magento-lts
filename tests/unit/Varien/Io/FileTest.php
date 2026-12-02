<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Varien\Io;

use Exception;
use Iterator;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use Varien_Io_File as Subject;

final class FileTest extends OpenMageTest
{
    public const MALICIOUS_PATH_MESSAGE = 'Detected malicious path or filename input.';

    /**
     * Sandbox the adapter is opened on
     */
    private static string $workingDirectory;

    /**
     * Directory outside the working directory
     */
    private static string $outsideDirectory;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'openmage-varien-io-file-' . uniqid();

        self::$workingDirectory = $base . DIRECTORY_SEPARATOR . 'root';
        self::$outsideDirectory = $base . DIRECTORY_SEPARATOR . 'outside';

        mkdir(self::$workingDirectory, 0777, true);
        mkdir(self::$outsideDirectory, 0777, true);
    }

    #[Override]
    public static function tearDownAfterClass(): void
    {
        Subject::rmdirRecursive(dirname(self::$workingDirectory));

        parent::tearDownAfterClass();
    }

    /**
     * Adapter opened on the sandbox, as every core caller does before writing
     */
    private function getSubject(): Subject
    {
        $subject = new Subject();
        $subject->open(['path' => self::$workingDirectory]);

        return $subject;
    }

    /**
     * @group Varien_Io
     */
    public function testWriteContentWritesTheString(): void
    {
        $subject = $this->getSubject();

        self::assertSame(7, $subject->writeContent('content.txt', 'content', 0640));
        self::assertSame('content', file_get_contents(self::$workingDirectory . DIRECTORY_SEPARATOR . 'content.txt'));
        self::assertSame(0640, fileperms(self::$workingDirectory . DIRECTORY_SEPARATOR . 'content.txt') & 0777);
    }

    /**
     * A string that names a readable file is written as it is; write() would copy that file
     *
     * @group Varien_Io
     */
    public function testWriteContentDoesNotCopyFileNamedByContent(): void
    {
        $subject = $this->getSubject();

        $source = self::$outsideDirectory . DIRECTORY_SEPARATOR . 'private.txt';
        file_put_contents($source, 'private');

        self::assertNotFalse($subject->writeContent('named.txt', $source));
        self::assertSame($source, file_get_contents(self::$workingDirectory . DIRECTORY_SEPARATOR . 'named.txt'));
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function provideWriteContentRejectsFileName(): Iterator
    {
        yield 'parent traversal' => ['../escaped.txt'];
        yield 'null byte' => ["legit.txt\0.php"];
    }

    /**
     * @dataProvider provideWriteContentRejectsFileName
     * @group Varien_Io
     */
    public function testWriteContentRejectsFileName(string $fileName): void
    {
        $subject = $this->getSubject();

        self::expectException(Exception::class);
        self::expectExceptionMessage(self::MALICIOUS_PATH_MESSAGE);

        $subject->writeContent($fileName, 'content');
    }
}
