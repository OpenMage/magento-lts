<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Cron;

use Mage;
use Symfony\Component\Console\Command\Command;

final class ListCommandTest extends AbstractCronCommandTestCase
{
    public function testListsJobsWithScheduleAndModel(): void
    {
        $tester = $this->createTester('cron:list');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertMatchesRegularExpression('/code\s+\|\s+schedule\s+\|\s+model/', $tester->getDisplay());
        self::assertMatchesRegularExpression(
            '/' . self::JOB_CODE . '\s+\|\s+\*\/5 \* \* \* \*\s+\|\s+' . self::MODEL_GROUP . '\/job::run/',
            $tester->getDisplay(),
        );
    }

    public function testListsJobsAsJsonSortedByCode(): void
    {
        $rows = $this->listAsJson();
        $codes = array_column($rows, 'code');

        self::assertContains(self::JOB_CODE, $codes);
        $sorted = $codes;
        sort($sorted);
        self::assertSame($sorted, $codes);
        self::assertSame(['code', 'schedule', 'model'], array_keys($rows[0]));
    }

    public function testReadsTheScheduleAtConfigPathFirst(): void
    {
        $path = 'crontab/jobs/' . self::JOB_CODE . '/schedule/config_path';
        $this->getConfig()->setNode($path, 'openmage_console_test/cron/expr');
        Mage::app()->getStore()->setConfig('openmage_console_test/cron/expr', '0 3 * * *');

        $schedules = array_column($this->listAsJson(), 'schedule', 'code');

        self::assertSame('0 3 * * *', $schedules[self::JOB_CODE]);
    }

    public function testFallsBackToCronExprWhenConfigPathIsEmpty(): void
    {
        $path = 'crontab/jobs/' . self::JOB_CODE . '/schedule/config_path';
        $this->getConfig()->setNode($path, 'openmage_console_test/cron/empty');

        $schedules = array_column($this->listAsJson(), 'schedule', 'code');

        self::assertSame('*/5 * * * *', $schedules[self::JOB_CODE]);
    }

    public function testSkipsJobsWithoutRun(): void
    {
        $this->getConfig()->setNode('crontab/jobs/openmage_console_no_run/schedule/cron_expr', '* * * * *');

        try {
            self::assertNotContains('openmage_console_no_run', array_column($this->listAsJson(), 'code'));
        } finally {
            $jobs = $this->getConfig()->getNode('crontab/jobs');
            self::assertNotFalse($jobs);
            unset($jobs->openmage_console_no_run);
        }
    }

    /**
     * @return non-empty-list<array<string, string>>
     */
    private function listAsJson(): array
    {
        $tester = $this->createTester('cron:list');
        self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'json']));

        /** @var non-empty-list<array<string, string>> $rows */
        $rows = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

        return $rows;
    }
}
