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
use OpenMage\Tests\Unit\OpenMage\Console\Command\Cron\Fixtures\RecordingJob;
use Symfony\Component\Console\Command\Command;

final class JobRunCommandTest extends AbstractCronCommandTestCase
{
    public function testRunsTheJobAndRecordsItsSuccess(): void
    {
        $tester = $this->createTester('cron:job:run');

        self::assertSame(Command::SUCCESS, $tester->execute(['job_code' => self::JOB_CODE]));
        self::assertCount(1, RecordingJob::$runs);
        self::assertStringContainsString('Job ' . self::JOB_CODE . ' done', $tester->getDisplay());

        $schedules = $this->fetchSchedules();
        self::assertCount(1, $schedules);
        self::assertSame('success', $schedules[0]['status']);
        self::assertNotNull($schedules[0]['executed_at']);
        self::assertNotNull($schedules[0]['finished_at']);
        self::assertSame((string) RecordingJob::$runs[0]->getId(), $schedules[0]['schedule_id']);
    }

    public function testRunsTheJobWhateverItsSchedule(): void
    {
        $this->declareJob('run', '0 0 1 1 *');

        self::assertSame(Command::SUCCESS, $this->createTester('cron:job:run')->execute(['job_code' => self::JOB_CODE]));
        self::assertCount(1, RecordingJob::$runs);
    }

    public function testRecordsTheErrorOfAFailingJob(): void
    {
        $this->declareJob('fail');
        $tester = $this->createTester('cron:job:run');

        self::assertSame(Command::FAILURE, $tester->execute(['job_code' => self::JOB_CODE]));
        self::assertStringContainsString('Recording job failed', $tester->getDisplay());

        $schedules = $this->fetchSchedules();
        self::assertSame('error', $schedules[0]['status']);
        self::assertStringContainsString('Recording job failed', (string) $schedules[0]['messages']);
        self::assertNull($schedules[0]['finished_at']);
    }

    public function testRecordsAnErrorFlaggedByTheJob(): void
    {
        $this->declareJob('flagError');

        self::assertSame(Command::FAILURE, $this->createTester('cron:job:run')->execute(['job_code' => self::JOB_CODE]));
        self::assertSame('error', $this->fetchSchedules()[0]['status']);
    }

    public function testRecordsAnInvalidModelAsError(): void
    {
        $this->getConfig()->setNode('crontab/jobs/' . self::JOB_CODE . '/run/model', self::MODEL_GROUP . '/job::missing');
        $tester = $this->createTester('cron:job:run');

        self::assertSame(Command::FAILURE, $tester->execute(['job_code' => self::JOB_CODE]));
        self::assertStringContainsString('does not exist', $tester->getDisplay());
        self::assertSame('error', $this->fetchSchedules()[0]['status']);
    }

    public function testUnknownJobFailsWithoutRecordingAnything(): void
    {
        $tester = $this->createTester('cron:job:run');

        self::assertSame(Command::FAILURE, $tester->execute(['job_code' => 'openmage_console_unknown']));
        self::assertStringContainsString('Unknown job code: openmage_console_unknown', $tester->getDisplay());
        self::assertSame([], RecordingJob::$runs);
    }

    public function testFailsWithoutCodeWhenNotInteractive(): void
    {
        $tester = $this->createTester('cron:job:run');

        self::assertSame(Command::FAILURE, $tester->execute([], ['interactive' => false]));
        self::assertStringContainsString('No job code given', $tester->getDisplay());
        self::assertSame([], $this->fetchSchedules());
    }

    public function testAsksForTheJobWhenNoneIsGiven(): void
    {
        $tester = $this->createTester('cron:job:run');
        $tester->setInputs([self::JOB_CODE]);

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertCount(1, RecordingJob::$runs);
    }

    public function testStoreUrlsUseIndexPhp(): void
    {
        self::assertSame(Command::SUCCESS, $this->createTester('cron:job:run')->execute(['job_code' => self::JOB_CODE]));
        self::assertTrue(Mage::registry('custom_entry_point'));
    }
}
