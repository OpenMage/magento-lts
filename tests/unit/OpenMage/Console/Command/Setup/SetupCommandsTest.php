<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Setup;

use Mage;
use Mage_Core_Model_Resource;
use Mage_Core_Model_Resource_Resource;
use OpenMage\Console\Application;
use OpenMage\Console\Command\Setup\StatusCommand;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Varien_Db_Adapter_Interface;

/**
 * setup:status and setup:upgrade; contacts_setup has no data script, its data version can be lowered and restored
 */
final class SetupCommandsTest extends TestCase
{
    private const RESOURCE = 'contacts_setup';

    private string $savedDataVersion = '';

    protected function setUp(): void
    {
        Mage::app();
        $version = $this->getConnection()->fetchOne(
            $this->getConnection()->select()->from($this->getTable(), 'data_version')->where('code = ?', self::RESOURCE),
        );
        self::assertIsString($version);
        $this->savedDataVersion = $version;
    }

    protected function tearDown(): void
    {
        $this->setDataVersion($this->savedDataVersion);
    }

    public function testStatusListsTheResourcesUpToDate(): void
    {
        $tester = $this->createTester('setup:status');

        self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'json']));

        /** @var list<array<string, null|string>> $rows */
        $rows = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        $byCode = array_column($rows, null, 'resource');
        self::assertSame(['resource', 'module', 'version', 'schema', 'data', 'status'], array_keys($byCode[self::RESOURCE]));
        self::assertSame('Mage_Contacts', $byCode[self::RESOURCE]['module']);
        self::assertSame('up to date', $byCode[self::RESOURCE]['status']);
    }

    public function testStatusExitsWithTwoWhenAResourceIsPending(): void
    {
        $this->setDataVersion('0.0.1');
        $tester = $this->createTester('setup:status');

        self::assertSame(StatusCommand::EXIT_PENDING, $tester->execute(['--pending' => true]));
        self::assertMatchesRegularExpression('/' . self::RESOURCE . '\s+\|\s+Mage_Contacts\s+\|.*\|\s+0\.0\.1\s+\|\s+pending/', $tester->getDisplay());
        self::assertStringNotContainsString('core_setup', $tester->getDisplay());
    }

    public function testUpgradeAppliesThePendingDataVersion(): void
    {
        $this->setDataVersion('0.0.1');
        $this->resetVersionCache();
        $tester = $this->createTester('setup:upgrade');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString(self::RESOURCE . ' (Mage_Contacts): schema', $tester->getDisplay());
        self::assertStringContainsString('data 0.0.1 -> ' . $this->savedDataVersion, $tester->getDisplay());
        self::assertSame(Command::SUCCESS, $this->createTester('setup:status')->execute([]));
    }

    public function testUpgradeWithNothingPendingSavesTheConfigurationCache(): void
    {
        $tester = $this->createTester('setup:upgrade');

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('The database is up to date.', $tester->getDisplay());
        if (Mage::app()->useCache('config') === true) {
            self::assertNotFalse(Mage::app()->loadCache(Mage::app()->getConfig()->getCacheId()));
        }
    }

    private function setDataVersion(string $version): void
    {
        $this->getConnection()->update($this->getTable(), ['data_version' => $version], ['code = ?' => self::RESOURCE]);
    }

    /**
     * Mage_Core_Model_Resource_Resource keeps the versions it read for the whole process.
     */
    private function resetVersionCache(): void
    {
        foreach (['_versions', '_dataVersions'] as $property) {
            (new ReflectionProperty(Mage_Core_Model_Resource_Resource::class, $property))->setValue(null, null);
        }
    }

    private function getTable(): string
    {
        return $this->getResource()->getTableName('core/resource');
    }

    private function getConnection(): Varien_Db_Adapter_Interface
    {
        $connection = $this->getResource()->getConnection(Mage_Core_Model_Resource::DEFAULT_WRITE_RESOURCE);
        self::assertInstanceOf(Varien_Db_Adapter_Interface::class, $connection);

        return $connection;
    }

    private function getResource(): Mage_Core_Model_Resource
    {
        /** @var Mage_Core_Model_Resource $resource */
        $resource = Mage::getSingleton('core/resource');

        return $resource;
    }

    private function createTester(string $name): CommandTester
    {
        return new CommandTester(Application::create()->find($name));
    }
}
