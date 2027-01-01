<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Varien\File;

use Generator;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_File_Csv as Subject;

final class CsvTest extends OpenMageTest
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = (string) tempnam(sys_get_temp_dir(), 'openmage-varien-file-csv-');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        parent::tearDown();
    }

    /**
     * @param list<list<string>> $expectedResult
     *
     * @dataProvider provideGetDataData
     * @group Varien_File
     */
    public function testGetData(array $expectedResult, string $content): void
    {
        file_put_contents($this->file, $content);

        self::assertSame($expectedResult, (new Subject())->getData($this->file));
    }

    /**
     * @return Generator<string, array{list<list<string>>, string}>
     */
    public static function provideGetDataData(): Generator
    {
        $expected = [['Code', 'Country'], ['DE-19', 'DE']];

        yield 'without byte order mark' => [$expected, "Code,Country\r\nDE-19,DE\r\n"];
        yield 'with byte order mark' => [$expected, "\xEF\xBB\xBFCode,Country\r\nDE-19,DE\r\n"];
        yield 'with byte order mark and quotes' => [$expected, "\xEF\xBB\xBF\"Code\",\"Country\"\r\nDE-19,DE\r\n"];
        yield 'shorter than a byte order mark' => [[['a']], 'a'];
        yield 'empty file' => [[], ''];
    }
}
