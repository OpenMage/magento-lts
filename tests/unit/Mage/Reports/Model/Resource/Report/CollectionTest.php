<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Reports\Model\Resource\Report;

use Mage;
use Mage_Reports_Model_Report;
use Mage_Reports_Model_Resource_Report_Collection as Subject;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Reports\ReportsTrait;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Zend_Date;
use Zend_Date_Exception;

class CollectionTest extends OpenMageTest
{
    use ReportsTrait;

    public const SKIP_INCOMPLETE_MESSAGE = 'Test needs to be reviewed.';

    private static Subject $subject;

    public function setUp(): void
    {
        self::$subject = Mage::getModel('reports/resource_report_collection');
    }

    #[Group('Model')]
    public function testSetPeriod(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setPeriod('1m'));
    }

    #[Group('Model')]
    public function testSetIntervals(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setInterval(new Zend_Date(), new Zend_Date()));
    }

    #[DataProvider('provideReportsDateIntervalsData')]
    #[Group('Model')]
    public function testGetIntervals(int|string $expectedResult, null|string|Zend_Date $dateFrom, null|string|Zend_Date $dateTo, string $period): void
    {
        self::$subject->setInterval($dateFrom, $dateTo);
        self::$subject->setPeriod($period);

        try {
            self::assertIsArray(self::$subject->getIntervals());
        } catch (Zend_Date_Exception $exception) {
            self::assertSame("No date part in '' found.", $exception->getMessage());
        }
    }

    #[Group('Model')]
    public function testGetPeriods(): void
    {
        self::assertIsArray(self::$subject->getPeriods());
    }

    #[Group('Model')]
    public function testStoreIds(): void
    {
        self::$subject->setStoreIds([]);
        self::assertSame([], self::$subject->getStoreIds());
    }

    #[Group('Model')]
    public function testGetSize(): void
    {
        self::assertIsInt(self::$subject->getSize());
    }

    #[Group('Model')]
    public function testSetPageSize(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setPageSize(1));
    }

    #[Group('Model')]
    public function testGetPageSize(): void
    {
        self::assertFalse(self::$subject->getPageSize());
    }

    #[Group('Model')]
    public function testInitReport(string $modelClass = ''): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->initReport($modelClass));
    }

    #[Group('Model')]
    public function testGetReportFull(): void
    {
        self::markTestSkipped(self::SKIP_INCOMPLETE_MESSAGE);
        /** @phpstan-ignore deadCode.unreachable */
        self::assertInstanceOf(Mage_Reports_Model_Report::class, self::$subject->getReportFull(1, 1));
    }

    #[Group('Model')]
    public function testGetReport(): void
    {
        self::markTestSkipped(self::SKIP_INCOMPLETE_MESSAGE);
        /** @phpstan-ignore deadCode.unreachable */
        self::assertInstanceOf(Mage_Reports_Model_Report::class, self::$subject->getReport(1, 1));
    }

    #[Group('Model')]
    public function testTimeShift(): void
    {
        self::markTestSkipped(self::SKIP_INCOMPLETE_MESSAGE);
        /** @phpstan-ignore deadCode.unreachable */
        self::assertSame(self::$subject->timeShift(''));
    }
}
