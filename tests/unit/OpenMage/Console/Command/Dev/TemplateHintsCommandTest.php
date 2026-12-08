<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Dev;

use InvalidArgumentException;
use Mage;
use OpenMage\Console\Application;
use OpenMage\Tests\Unit\OpenMage\Console\Command\Config\ConfigDataFixture;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class TemplateHintsCommandTest extends TestCase
{
    use ConfigDataFixture;

    private const HINTS = 'dev/debug/template_hints';

    private const BLOCKS = 'dev/debug/template_hints_blocks';

    private const HINTS_ADMIN = 'dev/debug/template_hints_admin';

    private const BLOCKS_ADMIN = 'dev/debug/template_hints_blocks_admin';

    protected function setUp(): void
    {
        $this->snapshotConfig([self::HINTS, self::BLOCKS, self::HINTS_ADMIN, self::BLOCKS_ADMIN, 'dev/restrict/allow_ips']);
        $config = Mage::app()->getConfig();
        foreach ([self::HINTS, self::BLOCKS, self::HINTS_ADMIN, self::BLOCKS_ADMIN] as $path) {
            $config->saveConfig($path, '0');
        }

        $config->deleteConfig('dev/restrict/allow_ips');
        $config->reinit();
    }

    protected function tearDown(): void
    {
        $this->restoreConfig();
    }

    public function testWithoutOptionSwitchesTheDefaultScopeToTheOppositeState(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame('Template hints enabled', trim($tester->getDisplay()));
        self::assertSame('1', $this->storedRows(self::HINTS)['default/0']['value']);
        self::assertSame('1', $this->storedRows(self::BLOCKS)['default/0']['value']);

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame('Template hints disabled', trim($tester->getDisplay()));
        self::assertSame('0', $this->storedRows(self::HINTS)['default/0']['value']);
    }

    public function testStoreViewIsWrittenInItsScope(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['store' => 'default', '--on' => true]));
        self::assertSame('Template hints enabled for store default', trim($tester->getDisplay()));

        $storeId = (int) Mage::app()->getStore('default')->getId();
        self::assertSame('1', $this->storedRows(self::HINTS)['stores/' . $storeId]['value']);
        self::assertSame('1', $this->storedRows(self::BLOCKS)['stores/' . $storeId]['value']);
        self::assertSame('0', $this->storedRows(self::HINTS)['default/0']['value']);
        self::assertTrue(Mage::getStoreConfigFlag(self::HINTS, $storeId));
    }

    public function testAdminStoreSwitchesTheAdminHints(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['store' => '0', '--on' => true]));

        self::assertSame('1', $this->storedRows(self::HINTS_ADMIN)['default/0']['value']);
        self::assertSame('1', $this->storedRows(self::BLOCKS_ADMIN)['default/0']['value']);
        self::assertSame('0', $this->storedRows(self::HINTS)['default/0']['value']);
    }

    public function testOffKeepsADisabledSettingDisabled(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['--off' => true]));
        self::assertSame('0', $this->storedRows(self::HINTS)['default/0']['value']);
    }

    public function testDeveloperIpRestrictionIsReportedWhenEnabling(): void
    {
        Mage::app()->getConfig()->saveConfig('dev/restrict/allow_ips', '10.0.0.1');
        Mage::app()->getConfig()->reinit();
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['--on' => true]));
        self::assertStringContainsString('10.0.0.1', $tester->getDisplay());
    }

    public function testOnAndOffTogetherAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('--on and --off');

        $this->createTester()->execute(['--on' => true, '--off' => true]);
    }

    public function testUnknownStoreIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown store "no_such_store"');

        $this->createTester()->execute(['store' => 'no_such_store']);
    }

    private function createTester(): CommandTester
    {
        return new CommandTester(Application::create()->find('dev:template-hints'));
    }
}
