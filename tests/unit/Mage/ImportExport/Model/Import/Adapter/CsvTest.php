<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ImportExport\Model\Import\Adapter;

use Mage_ImportExport_Model_Import_Adapter_Csv as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\ImportExport\Model\Import\Adapter\CsvTrait;

final class CsvTest extends OpenMageTest
{
    use CsvTrait;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = (string) tempnam(sys_get_temp_dir(), 'openmage-import-csv-');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
        parent::tearDown();
    }

    /**
     * @dataProvider provideReadData
     * @group Model
     */
    public function testRead(string $content): void
    {
        file_put_contents($this->file, $content);
        $subject = new Subject($this->file);

        self::assertSame(['sku', 'name'], $subject->getColNames());

        $expected = [
            ['sku' => 'A-1', 'name' => 'Café'],
            ['sku' => 'A-2', 'name' => 'Tea'],
        ];
        self::assertSame($expected, iterator_to_array($subject));

        // the import reads the source a second time after the validation
        self::assertSame($expected, iterator_to_array($subject));

        $subject->rewind();
        $subject->seek(1);
        self::assertSame($expected[1], $subject->current());

        $subject->seek(0);
        self::assertSame($expected[0], $subject->current());
    }
}
