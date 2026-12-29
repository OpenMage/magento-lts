<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Cron;

use OpenMage\Tests\Unit\OpenMage\Console\Command\Cron\Fixtures\RecordingJob;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;

final class RunCommandTest extends AbstractCronCommandTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->declareJob('run', 'always');
    }

    public function testAlwaysModeRunsTheAlwaysJobs(): void
    {
        $tester = $this->createTester('cron:run');

        self::assertSame(Command::SUCCESS, $tester->execute(['--mode' => 'always']));
        self::assertCount(1, RecordingJob::$runs);
        self::assertSame('success', $this->fetchSchedules()[0]['status']);
    }

    public function testDefaultModeLeavesTheAlwaysJobsOut(): void
    {
        $tester = $this->createTester('cron:run');

        self::assertSame(Command::SUCCESS, $tester->execute(['--mode' => 'default']));
        self::assertSame([], RecordingJob::$runs);
    }

    public function testFailingJobKeepsTheExitCode(): void
    {
        $this->declareJob('fail', 'always');
        $tester = $this->createTester('cron:run');

        self::assertSame(Command::SUCCESS, $tester->execute(['--mode' => 'always']));
        self::assertSame('error', $this->fetchSchedules()[0]['status']);
    }

    public function testSkipsAModeStillRunning(): void
    {
        $lockFile = $this->getConfig()->getVarDir('locks') . DS . 'cron_always.lock';
        // On a Docker Desktop host mount, a flock taken through the handle that created the file is not seen
        // by other handles: the lock file exists before the test opens it.
        self::assertTrue(touch($lockFile));
        $lock = fopen($lockFile, 'c');
        self::assertNotFalse($lock);
        self::assertTrue(flock($lock, LOCK_EX));

        try {
            $tester = $this->createTester('cron:run');
            self::assertSame(Command::SUCCESS, $tester->execute(['--mode' => 'always']));
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        self::assertStringContainsString('Cron mode "always" is still running in another process, skipped.', $tester->getDisplay());
        self::assertSame([], RecordingJob::$runs);
    }

    public function testUnknownModeFails(): void
    {
        $this->expectException(InvalidOptionException::class);
        $this->expectExceptionMessage('Unknown mode "hourly"');
        $this->createTester('cron:run')->execute(['--mode' => 'hourly']);
    }
}
