<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Base;

use PHPUnit\Framework\Attributes\Group;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;
use Varien_Date;

final class CarbonTest extends TestCase
{
    #[Group('Carbon')]
    public function testDate(): void
    {
        $timestamp = (int) mktime(0, 0, 0, 1, 2, random_int(2006, 2007));
        self::assertSame(
            gmdate(Varien_Date::DATETIME_PHP_FORMAT, $timestamp),
            Carbon::createFromTimestamp($timestamp, 'UTC')->format(Varien_Date::DATETIME_PHP_FORMAT),
        );
    }

    #[Group('Carbon')]
    public function testTime(): void
    {
        self::assertSame(time(), Carbon::now()->getTimestamp());
    }

    #[Group('Carbon')]
    public function testStrtotime(): void
    {
        $dateString = '2024-01-15 14:30:00';
        self::assertSame(strtotime($dateString), Carbon::parse($dateString)->getTimestamp());
    }
}
