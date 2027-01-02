<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Dashboard;

use PHPUnit\Framework\Attributes\Group;
use DateTimeImmutable;
use Iterator;
use Mage;
use Mage_Adminhtml_Block_Dashboard_Graph as Subject;
use Mage_Core_Model_Locale;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Dashboard\GraphTrait;
use OpenMage\Tests\Unit\Traits\SeparateProcessErrorHandlerTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionProperty;
use Varien_Data_Collection;
use Varien_Object;

final class GraphTest extends OpenMageTest
{
    use GraphTrait;
    use SeparateProcessErrorHandlerTrait;

    /**
     * The chart type is printed into the chart script as a JSON string
     */
    #[Group('Block')]
    public function testTemplateEncodesChartType(): void
    {
        $subject = $this->createPartialMock(
            Subject::class,
            ['getCount', 'generateChart', 'getChartType', 'getChartLabels', 'getChartData', 'getChartId'],
        );
        $subject->method('getCount')->willReturn(1);
        $subject->method('getChartType')->willReturn('bar",x:alert(1),y:"</script>');
        $subject->method('getChartLabels')->willReturn('[]');
        $subject->method('getChartData')->willReturn('[]');
        $subject->method('getChartId')->willReturn('orders');
        $subject->setArea('adminhtml')->setTemplate('dashboard/graph.phtml');

        $html = $subject->toHtml();

        self::assertStringContainsString('type: "bar\",x:alert(1),y:\"<\/script>",', (string) $html);
        self::assertSame(1, substr_count($html, '</script>'));
    }

    /**
     * Each full week of daily rows adds 7 to the 3 month chart, the last partial week adds what is left
     */
    #[RunInSeparateProcess]
    public function testThreeMonthChartSumsDailyRowsPerWeek(): void
    {
        $subject = $this->generateChart('3m', 'UTC', '2026-07-01', '2026-10-01', $this->dailyRows('2026-07-01', 92, 1, 2));

        self::assertSame(array_merge(array_fill(0, 13, 7.0), [1.0]), $this->chartData($subject));
        self::assertSame(array_merge(array_fill(0, 13, 14.0), [2.0]), $subject->getSeries('total'));
        self::assertCount(14, $this->chartLabels($subject));
    }

    /**
     * The 6 month chart buckets its daily rows into weeks the same way
     */
    #[RunInSeparateProcess]
    public function testSixMonthChartSumsDailyRowsPerWeek(): void
    {
        $subject = $this->generateChart('6m', 'UTC', '2026-04-01', '2026-10-01', $this->dailyRows('2026-04-01', 183, 1, 2));

        self::assertSame(array_merge(array_fill(0, 26, 7.0), [1.0]), $this->chartData($subject));
        self::assertSame(array_merge(array_fill(0, 26, 14.0), [2.0]), $subject->getSeries('total'));
        self::assertCount(27, $this->chartLabels($subject));
    }

    /**
     * A row counts in the week it falls in, and a week without rows is 0
     */
    #[RunInSeparateProcess]
    public function testThreeMonthChartPutsEachRowInItsOwnWeek(): void
    {
        $rows = [['2026-07-01', 5, 0], ['2026-07-09', 3, 0], ['2026-07-23', 4, 0]];
        $subject = $this->generateChart('3m', 'UTC', '2026-07-01', '2026-10-01', $rows);

        self::assertSame(array_merge([5.0, 3.0, 0.0, 4.0], array_fill(0, 10, 0.0)), $this->chartData($subject));
    }

    /**
     * A week that spans the Berlin clock change still counts every day once
     */
    #[RunInSeparateProcess]
    public function testThreeMonthChartKeepsWeeksWholeAcrossDaylightSavingChange(): void
    {
        $subject = $this->generateChart('3m', 'Europe/Berlin', '2026-10-01', '2027-01-01', $this->dailyRows('2026-10-01', 92, 1, 2));

        self::assertSame(92.0, array_sum($this->chartData($subject)));
        self::assertSame(184.0, array_sum($subject->getSeries('total')));
        self::assertCount(14, $this->chartLabels($subject));
    }

    /**
     * The 7 day and 1 year charts keep one bucket per day and per month
     */
    #[RunInSeparateProcess]
    public function testSevenDayAndOneYearChartsKeepTheirBuckets(): void
    {
        $week = $this->generateChart('7d', 'UTC', '2026-07-01', '2026-07-08', $this->dailyRows('2026-07-01', 7, 1, 2));
        self::assertSame(array_fill(0, 7, 1.0), $this->chartData($week));

        $year = $this->generateChart('1y', 'UTC', '2026-01-01', '2027-01-01', [['2026-03', 4, 0], ['2026-11', 5, 0]]);
        $expected = array_fill(0, 12, 0.0);
        $expected[2] = 4.0;
        $expected[10] = 5.0;
        self::assertSame($expected, $this->chartData($year));
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function provideTimezones(): Iterator
    {
        yield 'Berlin' => ['Europe/Berlin'];
        yield 'London' => ['Europe/London'];
        yield 'Kolkata' => ['Asia/Kolkata'];
        yield 'New York' => ['America/New_York'];
        yield 'UTC' => ['UTC'];
    }

    /**
     * The 1 and 2 year charts draw every month once, with its own figures, in every store timezone
     */
    #[DataProvider('provideTimezones')]
    #[RunInSeparateProcess]
    public function testYearChartsDrawEveryMonthWithItsOwnFigures(string $timezone): void
    {
        $months = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
        $labels2025 = [];
        $labels2026 = [];
        $rows2025 = [];
        $rows2026 = [];
        foreach ($months as $index => $month) {
            $labels2025[] = "2025-{$month}";
            $labels2026[] = "2026-{$month}";
            $rows2025[] = ["2025-{$month}", $index + 1, 0];
            $rows2026[] = ["2026-{$month}", $index + 13, ($index + 1) * 10];
        }

        $year = $this->generateChart('1y', $timezone, '2026-01-01', '2027-01-01', $rows2026);
        self::assertSame($labels2026, $this->chartLabels($year));
        self::assertSame([13.0, 14.0, 15.0, 16.0, 17.0, 18.0, 19.0, 20.0, 21.0, 22.0, 23.0, 24.0], $this->chartData($year));
        self::assertSame(
            [10.0, 20.0, 30.0, 40.0, 50.0, 60.0, 70.0, 80.0, 90.0, 100.0, 110.0, 120.0],
            $year->getSeries('total'),
        );

        $twoYears = $this->generateChart('2y', $timezone, '2025-01-01', '2027-01-01', array_merge($rows2025, $rows2026));
        self::assertSame(array_merge($labels2025, $labels2026), $this->chartLabels($twoYears));
        self::assertSame(array_map(floatval(...), range(1, 24)), $this->chartData($twoYears));
    }

    /**
     * The months keep their MM/yyyy labels
     */
    #[RunInSeparateProcess]
    public function testOneYearChartKeepsItsLabelFormat(): void
    {
        $rows = [['2026-01', 1, 0], ['2026-02', 2, 0]];
        $subject = $this->generateChart('1y', 'UTC', '2026-01-01', '2026-02-20', $rows, ['x' => 'period', 'y' => 'orders']);

        self::assertSame(['01/2026', '02/2026'], $this->chartLabels($subject));
    }

    /**
     * A month without orders is 0, and a row from outside the range does not move the others
     */
    #[RunInSeparateProcess]
    public function testOneYearChartPutsEachRowInItsOwnMonth(): void
    {
        $rows = [['2025-12', 9, 0], ['2026-02', 4, 0], ['2026-11', 5, 0]];
        $subject = $this->generateChart('1y', 'Europe/Berlin', '2026-01-01', '2027-01-01', $rows);

        self::assertSame([0.0, 4.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 5.0, 0.0], $this->chartData($subject));
    }

    /**
     * @return Iterator<string, array{string, string, string}>
     */
    public static function provideStartDays(): Iterator
    {
        foreach (['Europe/Berlin', 'America/New_York', 'UTC'] as $timezone) {
            yield "{$timezone}, last day after the start day" => [$timezone, '2026-01-15', '2026-06-20'];
            foreach (['2026-01-15', '2026-01-29', '2026-01-30', '2026-01-31'] as $start) {
                yield "{$timezone} from {$start}" => [$timezone, $start, '2026-06-10'];
            }
        }
    }

    /**
     * "Year-To-Date Starts" can be any day: no month is skipped, and the current month is drawn from its first day
     */
    #[DataProvider('provideStartDays')]
    #[RunInSeparateProcess]
    public function testOneYearChartCanStartOnAnyDayOfTheMonth(string $timezone, string $start, string $end): void
    {
        $labels = ['2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06'];
        $rows = [];
        foreach ($labels as $index => $label) {
            $rows[] = [$label, $index + 1, 0];
        }

        $subject = $this->generateChart('1y', $timezone, $start, $end, $rows);

        self::assertSame($labels, $this->chartLabels($subject));
        self::assertSame([1.0, 2.0, 3.0, 4.0, 5.0, 6.0], $this->chartData($subject));
    }

    /**
     * Runs the chart block over the rows, with the order collection's date range set to the given one
     *
     * @param list<array{0: string, 1: int, 2: int}> $rows     label, orders, total
     * @param array<string, string>                  $axisMaps
     */
    private function generateChart(string $period, string $timezone, string $start, string $end, array $rows, array $axisMaps = ['x' => 'period']): Subject
    {
        $items = [];
        foreach ($rows as [$label, $orders, $total]) {
            $items[] = new Varien_Object(['period' => $label, 'orders' => $orders, 'total' => $total]);
        }

        $collection = $this->createPartialMock(Varien_Data_Collection::class, ['getItems']);
        $collection->method('getItems')->willReturn($items);

        $helper = Mage::helper('adminhtml/dashboard_order');

        $subject = $this->createPartialMock(Subject::class, ['getCollection', 'getDataHelper']);
        $subject->method('getCollection')->willReturn($collection);
        $subject->method('getDataHelper')->willReturn($helper);
        $subject->setDataRows(['orders', 'total']);
        (new ReflectionProperty(Subject::class, '_axisMaps'))->setValue($subject, $axisMaps);

        Mage::app()->getStore()->setConfig(Mage_Core_Model_Locale::XML_PATH_DEFAULT_TIMEZONE, $timezone);
        Mage::app()->getConfig()->setNode(
            'global/models/reports_resource/rewrite/order_collection',
            GraphTestOrderCollectionFixture::class,
        );
        GraphTestOrderCollectionFixture::$timezone = $timezone;
        GraphTestOrderCollectionFixture::$start = $start;
        GraphTestOrderCollectionFixture::$end = $end;
        $helper->setParam('period', $period);

        $subject->generateChart();

        return $subject;
    }

    /**
     * @return list<array{0: string, 1: int, 2: int}>
     */
    private function dailyRows(string $start, int $days, int $orders, int $total): array
    {
        $rows = [];
        $day = new DateTimeImmutable($start);
        for ($i = 0; $i < $days; $i++) {
            $rows[] = [$day->modify("+{$i} days")->format('Y-m-d'), $orders, $total];
        }

        return $rows;
    }

    /**
     * @return list<float>
     */
    private function chartData(Subject $subject): array
    {
        /** @var list<float|int> $data */
        $data = json_decode($subject->getChartData(), true);

        return array_map(floatval(...), $data);
    }

    /**
     * @return list<string>
     */
    private function chartLabels(Subject $subject): array
    {
        return json_decode($subject->getChartLabels(), true);
    }
}
