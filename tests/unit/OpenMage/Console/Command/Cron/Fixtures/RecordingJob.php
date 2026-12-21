<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Cron\Fixtures;

use Mage;
use Mage_Cron_Model_Schedule;

/**
 * Cron job model that records the schedules it runs with
 */
final class RecordingJob
{
    /**
     * @var list<Mage_Cron_Model_Schedule>
     */
    public static array $runs = [];

    public function run(Mage_Cron_Model_Schedule $schedule): void
    {
        self::$runs[] = $schedule;
    }

    public function fail(Mage_Cron_Model_Schedule $schedule): void
    {
        self::$runs[] = $schedule;
        Mage::throwException('Recording job failed');
    }

    public function flagError(Mage_Cron_Model_Schedule $schedule): void
    {
        self::$runs[] = $schedule;
        $schedule->setIsError(true);
    }
}
