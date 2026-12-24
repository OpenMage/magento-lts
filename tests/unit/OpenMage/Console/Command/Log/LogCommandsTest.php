<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Log;

use Carbon\Carbon;
use Mage;
use Mage_Core_Model_Resource;
use Mage_Log_Model_Log;
use OpenMage\Console\Application;
use OpenMage\Console\Command\Log\StatusCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Tester\CommandTester;
use Varien_Db_Adapter_Pdo_Mysql;

/**
 * log:clean and log:status; the visitors are dated about 20 and 5 years ago, so that only they are cleaned
 */
final class LogCommandsTest extends TestCase
{
    private const OLD_DAYS_AGO = 7300;

    private const RECENT_DAYS_AGO = 1825;

    /** @var list<int> */
    private array $visitorIds = [];

    private ?string $savedCleanDays = null;

    protected function setUp(): void
    {
        Mage::app();
        $this->savedCleanDays = Mage::app()->getStore()->getConfig(Mage_Log_Model_Log::XML_LOG_CLEAN_DAYS);
    }

    protected function tearDown(): void
    {
        Mage::app()->getStore()->setConfig(Mage_Log_Model_Log::XML_LOG_CLEAN_DAYS, $this->savedCleanDays);
        if ($this->visitorIds !== []) {
            $this->getConnection()->delete($this->getTable('log/visitor_info'), ['visitor_id IN (?)' => $this->visitorIds]);
            $this->getConnection()->delete($this->getTable('log/visitor'), ['visitor_id IN (?)' => $this->visitorIds]);
        }
    }

    public function testCleanRemovesTheVisitorsOlderThanTheDaysOption(): void
    {
        $old = $this->createVisitor(self::OLD_DAYS_AGO);
        $recent = $this->createVisitor(self::RECENT_DAYS_AGO);
        $tester = $this->createTester('log:clean');

        self::assertSame(Command::SUCCESS, $tester->execute(['--days' => '3650']));
        self::assertFalse($this->visitorExists($old));
        self::assertTrue($this->visitorExists($recent));
        self::assertStringContainsString('Log entries older than 3650 day(s) removed', $tester->getDisplay());
    }

    public function testCleanKeepsTheConfiguredDaysWithoutOption(): void
    {
        Mage::app()->getStore()->setConfig(Mage_Log_Model_Log::XML_LOG_CLEAN_DAYS, '7000');
        $old = $this->createVisitor(self::OLD_DAYS_AGO);
        $recent = $this->createVisitor(self::RECENT_DAYS_AGO);
        $tester = $this->createTester('log:clean');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertFalse($this->visitorExists($old));
        self::assertTrue($this->visitorExists($recent));
        self::assertStringContainsString('older than 7000 day(s)', $tester->getDisplay());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidDaysProvider(): iterable
    {
        yield 'zero' => ['0'];
        yield 'negative' => ['-1'];
        yield 'not a number' => ['abc'];
    }

    #[DataProvider('invalidDaysProvider')]
    public function testCleanRefusesAnInvalidDaysOption(string $days): void
    {
        $old = $this->createVisitor(self::OLD_DAYS_AGO);

        $this->expectException(InvalidOptionException::class);
        $this->expectExceptionMessage('The --days option expects a positive integer');
        try {
            $this->createTester('log:clean')->execute(['--days' => $days]);
        } finally {
            self::assertTrue($this->visitorExists($old));
        }
    }

    public function testStatusListsTheLogTablesInBytesAsJson(): void
    {
        $this->createVisitor(self::RECENT_DAYS_AGO);
        $tester = $this->createTester('log:status');

        self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'json']));

        /** @var list<array<string, int|string>> $rows */
        $rows = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        $expected = array_map(static fn(string $entity): string => self::getResource()->getTableName($entity), StatusCommand::TABLES);
        self::assertSame($expected, array_column($rows, 'table'));
        self::assertSame(['table', 'rows', 'data_size', 'index_size'], array_keys($rows[0]));
        self::assertIsInt($rows[0]['data_size']);
    }

    public function testStatusTableEndsWithTheTotal(): void
    {
        $tester = $this->createTester('log:status');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertMatchesRegularExpression('/\| total\s+\| \d+\s+\| [\d.]+ [KMGT]?B\s+\|/', $tester->getDisplay());
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function sizeProvider(): iterable
    {
        yield 'bytes' => [512, '512 B'];
        yield 'kilobytes' => [16384, '16.00 KB'];
        yield 'megabytes' => [1572864, '1.50 MB'];
        yield 'gigabytes' => [3221225472, '3.00 GB'];
    }

    #[DataProvider('sizeProvider')]
    public function testFormatSize(int $bytes, string $expected): void
    {
        self::assertSame($expected, StatusCommand::formatSize($bytes));
    }

    private function createVisitor(int $daysAgo): int
    {
        $date = Carbon::now('UTC')->subDays($daysAgo)->format('Y-m-d H:i:s');
        $this->getConnection()->insert($this->getTable('log/visitor'), [
            'session_id' => 'openmage_console_test',
            'first_visit_at' => $date,
            'last_visit_at' => $date,
            'store_id' => 1,
        ]);
        $visitorId = (int) $this->getConnection()->lastInsertId($this->getTable('log/visitor'));
        $this->getConnection()->insert($this->getTable('log/visitor_info'), ['visitor_id' => $visitorId]);
        $this->visitorIds[] = $visitorId;

        return $visitorId;
    }

    private function visitorExists(int $visitorId): bool
    {
        return (bool) $this->getConnection()->fetchOne(
            $this->getConnection()->select()
                ->from($this->getTable('log/visitor'), 'visitor_id')
                ->where('visitor_id = ?', $visitorId),
        );
    }

    private function createTester(string $name): CommandTester
    {
        return new CommandTester(Application::create()->find($name));
    }

    private function getConnection(): Varien_Db_Adapter_Pdo_Mysql
    {
        $connection = self::getResource()->getConnection(Mage_Core_Model_Resource::DEFAULT_WRITE_RESOURCE);
        self::assertInstanceOf(Varien_Db_Adapter_Pdo_Mysql::class, $connection);

        return $connection;
    }

    private function getTable(string $entity): string
    {
        return self::getResource()->getTableName($entity);
    }

    private static function getResource(): Mage_Core_Model_Resource
    {
        /** @var Mage_Core_Model_Resource $resource */
        $resource = Mage::getSingleton('core/resource');

        return $resource;
    }
}
