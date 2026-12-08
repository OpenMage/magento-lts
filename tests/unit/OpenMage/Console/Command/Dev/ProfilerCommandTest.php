<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Dev;

use Mage;
use OpenMage\Console\Application;
use OpenMage\Console\Command\Dev\ProfilerCommand;
use OpenMage\Tests\Unit\OpenMage\Console\Command\Config\ConfigDataFixture;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ProfilerCommandTest extends TestCase
{
    use ConfigDataFixture;

    protected function setUp(): void
    {
        $this->snapshotConfig([ProfilerCommand::XML_PATH_PROFILER, 'dev/restrict/allow_ips']);
        Mage::app()->getConfig()->saveConfig(ProfilerCommand::XML_PATH_PROFILER, '1');
        Mage::app()->getConfig()->deleteConfig('dev/restrict/allow_ips');
        Mage::app()->getConfig()->reinit();
    }

    protected function tearDown(): void
    {
        $this->restoreConfig();
    }

    public function testWithoutOptionSwitchesAnEnabledProfilerOff(): void
    {
        $tester = new CommandTester(Application::create()->find('dev:profiler'));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame('Profiler disabled', trim($tester->getDisplay()));
        self::assertSame('0', $this->storedRows(ProfilerCommand::XML_PATH_PROFILER)['default/0']['value']);
    }

    public function testEnablingExplainsHowToFillTheTimers(): void
    {
        $tester = new CommandTester(Application::create()->find('dev:profiler'));

        self::assertSame(Command::SUCCESS, $tester->execute(['--on' => true]));
        self::assertStringContainsString('Varien_Profiler::enable()', $tester->getDisplay());
    }
}
