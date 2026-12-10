<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Widget;

use InvalidArgumentException;
use Iterator;
use LengthException;
use Mage;
use Mage_Adminhtml_Block_Widget_Grid;
use Mage_Adminhtml_Model_Grid_Export;
use Mage_Core_Model_App;
use Mage_Reports_Model_Resource_Report_Collection;
use OpenMage\Tests\Unit\Fixture\Adminhtml\GridExport\ExportCollection;
use OpenMage\Tests\Unit\Fixture\Adminhtml\GridExport\ExportGrid;
use OpenMage\Tests\Unit\Fixture\Adminhtml\GridExport\ExportReportGrid;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use ReflectionProperty;

/**
 * The export methods' file name and row limit arguments, on top of the shared export model.
 */
final class GridExportLimitTest extends OpenMageTest
{
    /**
     * @return Iterator<string, array{bool, string, string, int, string}>
     */
    public static function provideDownloadExports(): Iterator
    {
        yield 'grid-getCsv' => [false, 'getCsv', 'export.csv', 3, 'text/csv'];
        yield 'grid-getCsvFile' => [false, 'getCsvFile', 'export.csv', 3, 'text/csv'];
        yield 'grid-getExcel' => [false, 'getExcel', 'export.xml', 3, 'application/vnd.ms-excel'];
        yield 'grid-getExcelFile' => [false, 'getExcelFile', 'export.xml', 3, 'application/vnd.ms-excel'];
        yield 'report-getCsv' => [true, 'getCsv', 'export.csv', 1, 'text/csv'];
        yield 'report-getExcel' => [true, 'getExcel', 'export.xml', 1, 'application/vnd.ms-excel'];
    }

    /** @dataProvider provideDownloadExports */
    public function testFileNameAndLimitReturnDownloadArguments(bool $report, string $method, string $fileName, int $count, string $contentType): void
    {
        $expected = $this->content($this->export($this->grid($report), $method, $fileName));

        foreach ([-1, $count, $count + 1] as $limit) {
            $arguments = $this->export($this->grid($report), $method, $fileName, $limit);
            self::assertIsArray($arguments);
            self::assertCount(3, $arguments);
            [$name, $content, $type] = $arguments;
            $extension = pathinfo($fileName, PATHINFO_EXTENSION);
            self::assertMatchesRegularExpression('/^export-' . $count . '-\d{8}-\d{6}\.' . $extension . '$/', $name);
            self::assertSame($expected, $this->content($content));
            self::assertSame($contentType, $type);
        }
    }

    /** @dataProvider provideDownloadExports */
    public function testNoFileNameOrNoLimitReturnsTheContentAsBefore(bool $report, string $method, string $fileName): void
    {
        $expected = $this->content($this->export($this->grid($report), $method, $fileName));
        self::assertSame($expected, $this->content($this->export($this->grid($report), $method, $fileName, 0)));
        if (!str_starts_with($method, 'getExcel')) {
            self::assertSame($expected, $this->content($this->export($this->grid($report), $method, '', -1)));
        }
    }

    /** @dataProvider provideDownloadExports */
    public function testExportsWithMoreRowsThanTheLimitStop(bool $report, string $method, string $fileName, int $count): void
    {
        $grid = $this->grid($report, true);
        if ($report) {
            // Two report rows: the limit counts them, but not the subtotal and total rows
            (new ReflectionProperty(Mage_Reports_Model_Resource_Report_Collection::class, '_intervals'))->setValue(
                $grid->getCollection(),
                ['one' => ['start' => 'first', 'end' => 'first-end'], 'two' => ['start' => 'first', 'end' => 'first-end']],
            );
            $count = 2;
        }

        $files = $this->exportFiles();
        try {
            $this->export($grid, $method, $fileName, $count - 1);
            self::fail('An export with more rows than its limit must stop.');
        } catch (LengthException $lengthException) {
            self::assertSame('Too many results', $lengthException->getMessage());
        }

        self::assertSame($files, $this->exportFiles(), 'A stopped export leaves no file behind.');
    }

    public function testReportLimitIgnoresSubtotalAndTotalRows(): void
    {
        $grid = $this->grid(true, true);
        $grid->setSubtotalVisibility(true);
        $grid->setCountTotals(true);

        $arguments = $grid->getCsv('export.csv', 1);
        self::assertIsArray($arguments);
        self::assertMatchesRegularExpression('/^export-1-/', $arguments[0]);
        // The header, the one report row, a subtotal row for each of the two periods and the total row
        self::assertSame(5, substr_count($arguments[1], "\n"));
    }

    public function testLimitedCsvExportsUseTheConfiguredSeparator(): void
    {
        $store = Mage::app()->getStore(Mage_Core_Model_App::ADMIN_STORE_ID);
        $path = Mage_Adminhtml_Model_Grid_Export::XML_PATH_CSV_SEPARATOR;
        $original = $store->getConfig($path);
        $store->setConfig($path, ';');
        try {
            foreach (['getCsv', 'getCsvFile'] as $method) {
                $grid = $this->grid(false);
                $grid->setCollection(new ExportCollection([['name' => 'A', 'amount' => '1,5']]));
                $arguments = $this->export($grid, $method, 'export.csv', 5);
                self::assertIsArray($arguments);
                self::assertMatchesRegularExpression('/^export-1-/', $arguments[0]);
                self::assertStringStartsWith('"name export";"amount export"' . "\n", $this->content($arguments[1]));
            }

            $arguments = $this->grid(true)->getCsv('export.csv', 5);
            self::assertIsArray($arguments);
            self::assertStringStartsWith('"Period";"name ""header""";"amount ""header"""' . "\n", $arguments[1]);
        } finally {
            $store->setConfig($path, $original);
        }
    }

    /** @return Iterator<array{string}> */
    public static function provideFileFormats(): Iterator
    {
        yield ['getCsvFile'];
        yield ['getExcelFile'];
    }

    /** @dataProvider provideFileFormats */
    public function testLimitedFileExportsCountWithoutLoadingTheGridCollection(string $method): void
    {
        $grid = $this->grid(false);
        $collection = new ExportCollection(array_fill(0, 5, ['name' => 'row', 'amount' => '0']));
        $grid->setCollection($collection);

        $arguments = $this->export($grid, $method, 'export.' . ($method === 'getCsvFile' ? 'csv' : 'xml'), 10);
        self::assertIsArray($arguments);
        $this->content($arguments[1]);

        self::assertMatchesRegularExpression('/^export-5-/', $arguments[0]);
        self::assertNotTrue($collection->isLoaded());
        // The count loads one row of a copy, then the export pages through copies as before
        self::assertSame([[1, 1], [1, 2], [2, 2], [3, 2]], $collection->trace->pages);
    }

    /**
     * Call an export method with a file name and, unless it is null, a limit
     */
    private function export(Mage_Adminhtml_Block_Widget_Grid $grid, string $method, string $fileName, ?int $limit = null): mixed
    {
        return match ($method) {
            'getCsv' => $limit === null ? $grid->getCsv($fileName) : $grid->getCsv($fileName, $limit),
            'getCsvFile' => $limit === null ? $grid->getCsvFile($fileName) : $grid->getCsvFile($fileName, $limit),
            'getExcel' => $limit === null ? $grid->getExcel($fileName) : $grid->getExcel($fileName, $limit),
            'getExcelFile' => $limit === null ? $grid->getExcelFile($fileName) : $grid->getExcelFile($fileName, $limit),
            default => throw new InvalidArgumentException($method),
        };
    }

    private function grid(bool $report, bool $stopOnLimit = false): Mage_Adminhtml_Block_Widget_Grid
    {
        if (!$stopOnLimit) {
            return $report ? new ExportReportGrid() : new ExportGrid();
        }

        return $report
            ? new class extends ExportReportGrid {
                #[Override]
                protected function exitExportLimitExceeded(): never
                {
                    throw new LengthException('Too many results');
                }
            }
        : new class extends ExportGrid {
            #[Override]
            protected function exitExportLimitExceeded(): never
            {
                throw new LengthException('Too many results');
            }
        };
    }

    /**
     * The content of a string export, or of the file a file export wrote (which is removed)
     */
    private function content(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }

        self::assertIsArray($content);
        self::assertSame('filename', $content['type']);
        self::assertIsString($content['value']);
        try {
            $data = file_get_contents($content['value']);
            self::assertIsString($data);
            return $data;
        } finally {
            unlink($content['value']);
        }
    }

    /** @return list<string> */
    private function exportFiles(): array
    {
        $files = glob(Mage::getBaseDir('var') . DS . 'export' . DS . '*');
        $files = $files === false ? [] : $files;
        sort($files);
        return $files;
    }
}
