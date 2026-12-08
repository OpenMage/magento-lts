<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Cron;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;

final class HistoryCommandTest extends AbstractCronCommandTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insertSchedule(['status' => 'success', 'created_at' => '2026-01-01 00:00:00', 'scheduled_at' => '2026-01-01 10:00:00']);
        $this->insertSchedule(['status' => 'error', 'created_at' => '2026-01-01 00:00:00', 'scheduled_at' => '2026-01-01 11:00:00', 'messages' => 'Boom']);
        $this->insertSchedule(['status' => 'pending', 'created_at' => '2026-01-01 00:00:00', 'scheduled_at' => '2026-01-01 12:00:00']);
    }

    public function testListsTheEntriesOfAJobMostRecentFirst(): void
    {
        $rows = $this->historyAsJson(['--job' => self::JOB_CODE]);

        self::assertSame(['pending', 'error', 'success'], array_column($rows, 'status'));
        self::assertSame(
            ['id', 'job', 'status', 'created_at', 'scheduled_at', 'executed_at', 'finished_at', 'messages'],
            array_keys($rows[0]),
        );
        self::assertSame('Boom', $rows[1]['messages']);
    }

    public function testFiltersByStatus(): void
    {
        $rows = $this->historyAsJson(['--job' => self::JOB_CODE, '--status' => 'error']);

        self::assertSame(['error'], array_column($rows, 'status'));
    }

    public function testLimitsTheNumberOfEntries(): void
    {
        $rows = $this->historyAsJson(['--job' => self::JOB_CODE, '--limit' => '2']);

        self::assertSame(['pending', 'error'], array_column($rows, 'status'));
    }

    public function testTableLeavesTheMessagesOut(): void
    {
        $tester = $this->createTester('cron:history');

        self::assertSame(Command::SUCCESS, $tester->execute(['--job' => self::JOB_CODE]));
        self::assertMatchesRegularExpression('/\|\s+id\s+\|\s+job\s+\|\s+status\s+\|/', $tester->getDisplay());
        self::assertStringNotContainsString('Boom', $tester->getDisplay());
    }

    public function testUnknownStatusFails(): void
    {
        $this->expectException(InvalidOptionException::class);
        $this->expectExceptionMessage('Unknown status "done"');
        $this->createTester('cron:history')->execute(['--status' => 'done']);
    }

    public function testLimitMustBeAPositiveInteger(): void
    {
        $this->expectException(InvalidOptionException::class);
        $this->expectExceptionMessage('The --limit option expects a positive integer, "0" given.');
        $this->createTester('cron:history')->execute(['--limit' => '0']);
    }

    /**
     * @param  array<string, string>                $options
     * @return list<array<string, null|int|string>>
     */
    private function historyAsJson(array $options): array
    {
        $tester = $this->createTester('cron:history');
        self::assertSame(Command::SUCCESS, $tester->execute($options + ['--format' => 'json']));

        /** @var list<array<string, null|int|string>> $rows */
        $rows = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

        return $rows;
    }
}
