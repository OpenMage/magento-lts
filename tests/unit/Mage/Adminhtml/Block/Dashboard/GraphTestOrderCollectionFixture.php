<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Dashboard;

use DateTimeImmutable;
use DateTimeZone;
use Zend_Date;

/**
 * Stands in for the order collection, so a chart test gets the date range it sets up
 */
final class GraphTestOrderCollectionFixture
{
    public static string $timezone = 'UTC';

    public static string $start = '';

    public static string $end = '';

    /**
     * @param  mixed                             $range
     * @param  mixed                             $customStart
     * @param  mixed                             $customEnd
     * @param  mixed                             $returnObjects
     * @return array{0: Zend_Date, 1: Zend_Date}
     */
    public function getDateRange($range, $customStart, $customEnd, $returnObjects = false): array
    {
        $zone = new DateTimeZone(self::$timezone);

        return [
            new Zend_Date((new DateTimeImmutable(self::$start, $zone))->getTimestamp(), Zend_Date::TIMESTAMP),
            new Zend_Date((new DateTimeImmutable(self::$end, $zone))->getTimestamp(), Zend_Date::TIMESTAMP),
        ];
    }
}
