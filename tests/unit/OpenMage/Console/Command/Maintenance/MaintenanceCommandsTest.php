<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Maintenance;

use OpenMage\Console\Application;
use OpenMage\Console\Command\AbstractCommand;
use OpenMage\Console\Command\Maintenance\AbstractMaintenanceCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Saves maintenance.flag and maintenance.ip of the OpenMage root before each test and puts them back afterwards
 */
final class MaintenanceCommandsTest extends TestCase
{
    private const FLAG_FILE = BP . DIRECTORY_SEPARATOR . AbstractMaintenanceCommand::FLAG_FILE;

    private const IP_FILE = BP . DIRECTORY_SEPARATOR . AbstractMaintenanceCommand::IP_FILE;

    /**
     * @var array<string, false|string>
     */
    private array $savedFiles = [];

    protected function setUp(): void
    {
        foreach ([self::FLAG_FILE, self::IP_FILE] as $file) {
            $this->savedFiles[$file] = is_file($file) ? (string) file_get_contents($file) : false;
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedFiles as $file => $content) {
            if (is_file($file)) {
                unlink($file);
            }

            if ($content !== false) {
                file_put_contents($file, $content);
            }
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideCommandNames(): iterable
    {
        yield 'enable' => ['maintenance:enable'];
        yield 'disable' => ['maintenance:disable'];
        yield 'status' => ['maintenance:status'];
    }

    #[DataProvider('provideCommandNames')]
    public function testRunsWithoutTheApplication(string $name): void
    {
        self::assertNotInstanceOf(AbstractCommand::class, Application::create()->find($name));
    }

    public function testEnableCreatesTheFlagAndKeepsTheAllowedIps(): void
    {
        file_put_contents(self::IP_FILE, "203.0.113.10\n");
        $tester = $this->createTester('maintenance:enable');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertFileExists(self::FLAG_FILE);
        self::assertSame("203.0.113.10\n", file_get_contents(self::IP_FILE));
        self::assertStringContainsString('Maintenance mode enabled.', $tester->getDisplay());
    }

    public function testEnableReplacesTheAllowedIps(): void
    {
        file_put_contents(self::IP_FILE, "203.0.113.10\n");
        $tester = $this->createTester('maintenance:enable');

        self::assertSame(Command::SUCCESS, $tester->execute(['--ip' => ['198.51.100.1', '2001:db8::1', '198.51.100.1']]));
        self::assertSame('198.51.100.1' . PHP_EOL . '2001:db8::1' . PHP_EOL, file_get_contents(self::IP_FILE));
    }

    public function testEnableWithIpNoneRemovesTheAllowedIps(): void
    {
        file_put_contents(self::IP_FILE, "203.0.113.10\n");

        self::assertSame(Command::SUCCESS, $this->createTester('maintenance:enable')->execute(['--ip' => ['none']]));
        self::assertFileDoesNotExist(self::IP_FILE);
        self::assertFileExists(self::FLAG_FILE);
    }

    public function testEnableRejectsAnInvalidIpAndChangesNothing(): void
    {
        try {
            $this->createTester('maintenance:enable')->execute(['--ip' => ['198.51.100.1', 'localhost']]);
            self::fail('An invalid IP address must fail.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('Invalid IP address: localhost.', $runtimeException->getMessage());
        }

        self::assertFileDoesNotExist(self::FLAG_FILE);
        self::assertFileDoesNotExist(self::IP_FILE);
    }

    public function testEnableWhenAlreadyEnabled(): void
    {
        touch(self::FLAG_FILE);
        $tester = $this->createTester('maintenance:enable');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Maintenance mode is already enabled.', $tester->getDisplay());
    }

    public function testDisableRemovesTheFlagAndKeepsTheAllowedIps(): void
    {
        touch(self::FLAG_FILE);
        file_put_contents(self::IP_FILE, "203.0.113.10\n");
        $tester = $this->createTester('maintenance:disable');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertFileDoesNotExist(self::FLAG_FILE);
        self::assertFileExists(self::IP_FILE);
        self::assertStringContainsString('Maintenance mode disabled.', $tester->getDisplay());
    }

    public function testDisableWhenAlreadyDisabled(): void
    {
        $tester = $this->createTester('maintenance:disable');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Maintenance mode is already disabled.', $tester->getDisplay());
    }

    public function testStatusWhenDisabled(): void
    {
        $tester = $this->createTester('maintenance:status');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame('Maintenance mode is disabled.' . PHP_EOL . 'Allowed IP addresses: none' . PHP_EOL, $tester->getDisplay());
    }

    public function testStatusReadsTheIpsAsIndexPhpSplitsThem(): void
    {
        touch(self::FLAG_FILE);
        file_put_contents(self::IP_FILE, "203.0.113.10, 203.0.113.11\n203.0.113.12");
        $tester = $this->createTester('maintenance:status');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame(
            'Maintenance mode is enabled.' . PHP_EOL . 'Allowed IP addresses: 203.0.113.10, 203.0.113.11, 203.0.113.12' . PHP_EOL,
            $tester->getDisplay(),
        );
    }

    private function createTester(string $name): CommandTester
    {
        return new CommandTester(Application::create()->find($name));
    }
}
