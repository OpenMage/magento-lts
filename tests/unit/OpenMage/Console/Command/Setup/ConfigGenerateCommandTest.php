<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Setup;

use Carbon\Carbon;
use OpenMage\Console\Command\Setup\ConfigGenerateCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Generates local.xml in a temporary directory that holds a copy of app/etc/local.xml.template
 */
final class ConfigGenerateCommandTest extends TestCase
{
    private const OPTIONS = [
        '--db-host' => 'db:3306',
        '--db-name' => 'shop',
        '--db-user' => 'shop_user',
        '--db-password' => 'p&<"x',
    ];

    private string $etcDir = '';

    protected function setUp(): void
    {
        $this->etcDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'openmage_console_test_' . bin2hex(random_bytes(4));
        mkdir($this->etcDir);
        copy(BP . '/app/etc/local.xml.template', $this->etcDir . '/local.xml.template');
    }

    protected function tearDown(): void
    {
        foreach (['local.xml', 'local.xml.template'] as $file) {
            if (is_file($this->etcDir . '/' . $file)) {
                unlink($this->etcDir . '/' . $file);
            }
        }

        rmdir($this->etcDir);
    }

    public function testWritesTheGivenValuesAndTheInstallerDefaults(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(self::OPTIONS + ['--db-prefix' => 'om_', '--admin-frontname' => 'backoffice'], ['interactive' => false]));

        $xml = $this->readLocalXml();
        $connection = $xml->global->resources->default_setup->connection;
        self::assertSame('db:3306', (string) $connection->host);
        self::assertSame('shop', (string) $connection->dbname);
        self::assertSame('shop_user', (string) $connection->username);
        self::assertSame('p&<"x', (string) $connection->password);
        self::assertSame('SET NAMES utf8', (string) $connection->initStatements);
        self::assertSame('mysql4', (string) $connection->model);
        self::assertSame('pdo_mysql', (string) $connection->type);
        self::assertSame('om_', (string) $xml->global->resources->db->table_prefix);
        self::assertSame('files', (string) $xml->global->session_save);
        self::assertSame('backoffice', (string) $xml->admin->routers->adminhtml->args->frontName);
        self::assertTrue(Carbon::parse((string) $xml->global->install->date)->isToday());
        self::assertStringNotContainsString('{{', (string) file_get_contents($this->etcDir . '/local.xml'));
    }

    public function testGeneratesAKeyWhenNoneIsGiven(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(self::OPTIONS, ['interactive' => false]));
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (string) $this->readLocalXml()->global->crypt->key);
        self::assertStringContainsString('A new encryption key was generated', $tester->getDisplay());
    }

    public function testKeepsTheGivenKey(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(self::OPTIONS + ['--key' => 'existing_key'], ['interactive' => false]));
        self::assertSame('existing_key', (string) $this->readLocalXml()->global->crypt->key);
        self::assertStringNotContainsString('generated', $tester->getDisplay());
    }

    public function testAcceptsAnEmptyPassword(): void
    {
        self::assertSame(Command::SUCCESS, $this->createTester()->execute(['--db-password' => ''] + self::OPTIONS, ['interactive' => false]));
        self::assertSame('', (string) $this->readLocalXml()->global->resources->default_setup->connection->password);
    }

    public function testAsksForTheMissingDatabaseValues(): void
    {
        $tester = $this->createTester();
        $tester->setInputs(['db', 'shop', 'shop_user', 'secret']);

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame('secret', (string) $this->readLocalXml()->global->resources->default_setup->connection->password);
    }

    public function testFailsWithoutInteractionWhenValuesAreMissing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing value for: --db-name, --db-password.');

        $this->createTester()->execute(['--db-host' => 'db', '--db-user' => 'u'], ['interactive' => false]);
    }

    public function testRefusesAnExistingFileBeforeAsking(): void
    {
        file_put_contents($this->etcDir . '/local.xml', 'existing');
        $tester = $this->createTester();

        try {
            $tester->execute([]);
            self::fail('An existing local.xml must be refused.');
        } catch (RuntimeException $runtimeException) {
            self::assertStringContainsString('--force', $runtimeException->getMessage());
        }

        self::assertSame('', $tester->getDisplay());
        self::assertSame('existing', file_get_contents($this->etcDir . '/local.xml'));
    }

    public function testForceOverwritesAnExistingFile(): void
    {
        file_put_contents($this->etcDir . '/local.xml', 'existing');

        self::assertSame(Command::SUCCESS, $this->createTester()->execute(self::OPTIONS + ['--force' => true], ['interactive' => false]));
        self::assertSame('shop', (string) $this->readLocalXml()->global->resources->default_setup->connection->dbname);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function provideInvalidValues(): iterable
    {
        yield 'session storage' => [['--session-save' => 'redis'], 'Invalid --session-save "redis"'];
        yield 'admin path' => [['--admin-frontname' => '1admin'], 'Invalid --admin-frontname "1admin"'];
        yield 'CDATA end' => [['--db-password' => 'a]]>b'], 'db_pass cannot contain "]]>"'];
    }

    /**
     * @param array<string, string> $options
     */
    #[DataProvider('provideInvalidValues')]
    public function testRefusesInvalidValuesWithoutWriting(array $options, string $message): void
    {
        try {
            $this->createTester()->execute($options + self::OPTIONS, ['interactive' => false]);
            self::fail('An invalid value must be refused.');
        } catch (RuntimeException $runtimeException) {
            self::assertStringContainsString($message, $runtimeException->getMessage());
        }

        self::assertFileDoesNotExist($this->etcDir . '/local.xml');
    }

    private function readLocalXml(): SimpleXMLElement
    {
        $xml = simplexml_load_file($this->etcDir . '/local.xml');
        self::assertInstanceOf(SimpleXMLElement::class, $xml);

        return $xml;
    }

    /**
     * The question helper comes from the application.
     */
    private function createTester(): CommandTester
    {
        $application = new Application();
        $application->setAutoExit(false);

        $command = new ConfigGenerateCommand($this->etcDir);
        $application->addCommand($command);

        return new CommandTester($command);
    }
}
