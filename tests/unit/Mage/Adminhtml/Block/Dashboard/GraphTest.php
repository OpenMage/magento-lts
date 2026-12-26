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
use Mage;
use Mage_Adminhtml_Block_Dashboard_Graph as Subject;
use Mage_Core_Model_Locale;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Dashboard\GraphTrait;
use OpenMage\Tests\Unit\Traits\SeparateProcessErrorHandlerTrait;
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
     * Runs the chart block over the rows, with the order collection's date range set to the given one
     *
     * @param list<array{0: string, 1: int, 2: int}> $rows label, orders, total
     */
    private function generateChart(string $period, string $timezone, string $start, string $end, array $rows): Subject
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
        (new ReflectionProperty(Subject::class, '_axisMaps'))->setValue($subject, ['x' => 'period']);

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
