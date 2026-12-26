<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Reports\Helper;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Composer\InstalledVersions;
use Mage;
use Mage_Reports_Helper_Data as Subject;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Reports\ReportsTrait;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Data_Collection;
use Zend_Date_Exception;

final class DataTest extends OpenMageTest
{
    use ReportsTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('reports/data');
    }

    #[Group('Helper')]
    public function testIsModuleEnabled(): void
    {
        self::assertTrue(self::$subject->isModuleEnabled());
    }

    #[Group('Helper')]
    public function testIsReportsEnabled(): void
    {
        self::assertTrue(self::$subject->isReportsEnabled());
    }

    /**
     * @param 'day'|'month'|'year' $period Period type
     */
    #[Group('Helper')]
    #[DataProvider('provideReportsDateIntervalsData')]
    public function testGetIntervals(int|string $expectedResult, ?string $dateFrom, ?string $dateTo, string $period): void
    {
        if (PHP_VERSION_ID >= 80300 && version_compare(InstalledVersions::getPrettyVersion('shardj/zf1-future'), '1.24.2', '<=')) {
            self::markTestSkipped('see https://github.com/Shardj/zf1-future/pull/465');
        }

        try {
            self::assertCount($expectedResult, self::$subject->getIntervals($dateFrom, $dateTo, $period));
        } catch (Zend_Date_Exception $zendDateException) {
            self::assertSame("No date part in '' found.", $zendDateException->getMessage());
        }
    }

    #[Group('Helper')]
    #[DataProvider('provideReportsDateIntervalsData')]
    public function testPrepareIntervalsCollection(int|string $expectedResult, ?string $dateFrom, ?string $dateTo, string $period): void
    {
        $collection = new Varien_Data_Collection();

        try {
            self::$subject->prepareIntervalsCollection($collection, $dateFrom, $dateTo, $period);
            self::assertGreaterThanOrEqual(0, $collection->count());
        } catch (Zend_Date_Exception $zendDateException) {
            self::assertSame($expectedResult, $zendDateException->getMessage());
        }
    }
}
