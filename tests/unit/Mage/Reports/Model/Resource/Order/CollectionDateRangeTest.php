<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Reports\Model\Resource\Order;

use DateTimeImmutable;
use DateTimeZone;
use Mage;
use Mage_Core_Model_Locale;
use Mage_Reports_Model_Resource_Order_Collection as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;

/**
 * The 3 and 6 month ranges start on the first day of the month in the store timezone
 */
final class CollectionDateRangeTest extends OpenMageTest
{
    /**
     * @return array<string, array{0: string, 1: string, 2: int}>
     */
    public static function provideMonthRanges(): array
    {
        return [
            'Berlin 3 months' => ['Europe/Berlin', '3m', 2],
            'Berlin 6 months' => ['Europe/Berlin', '6m', 5],
            'Tokyo 3 months' => ['Asia/Tokyo', '3m', 2],
            'Tokyo 6 months' => ['Asia/Tokyo', '6m', 5],
            'New York 3 months' => ['America/New_York', '3m', 2],
            'New York 6 months' => ['America/New_York', '6m', 5],
            'UTC 3 months' => ['UTC', '3m', 2],
            'UTC 6 months' => ['UTC', '6m', 5],
        ];
    }

    /**
     * @param '3m'|'6m' $range
     */
    #[DataProvider('provideMonthRanges')]
    public function testMonthRangeStartsOnFirstDayInStoreTimezone(string $timezone, string $range, int $monthsBack): void
    {
        $store = Mage::app()->getStore();
        $previousTimezone = $store->getConfig(Mage_Core_Model_Locale::XML_PATH_DEFAULT_TIMEZONE);
        $previousMtdStart = $store->getConfig('reports/dashboard/mtd_start');
        try {
            $store->setConfig(Mage_Core_Model_Locale::XML_PATH_DEFAULT_TIMEZONE, $timezone);
            $store->setConfig('reports/dashboard/mtd_start', '1');

            $now = new DateTimeImmutable('now', new DateTimeZone($timezone));
            $collection = (new ReflectionClass(Subject::class))->newInstanceWithoutConstructor();
            [$start] = $collection->getDateRange($range, '', '', true);

            $expected = $now
                ->modify('first day of this month')
                ->modify(sprintf('-%d months', $monthsBack))
                ->setTime(0, 0)
                ->setTimezone(new DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s');

            self::assertSame($expected, $start->toString('yyyy-MM-dd HH:mm:ss'));
        } finally {
            $store->setConfig(Mage_Core_Model_Locale::XML_PATH_DEFAULT_TIMEZONE, $previousTimezone);
            $store->setConfig('reports/dashboard/mtd_start', $previousMtdStart);
        }
    }
}
