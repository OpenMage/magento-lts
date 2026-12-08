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
use OpenMage\Tests\Unit\OpenMage\Console\Command\Config\ConfigDataFixture;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SymlinksCommandTest extends TestCase
{
    use ConfigDataFixture;

    private const PATH = 'dev/template/allow_symlink';

    protected function setUp(): void
    {
        $this->snapshotConfig([self::PATH, 'dev/restrict/allow_ips']);
        Mage::app()->getConfig()->saveConfig(self::PATH, '0');
        Mage::app()->getConfig()->saveConfig('dev/restrict/allow_ips', '10.0.0.1');
        Mage::app()->getConfig()->reinit();
    }

    protected function tearDown(): void
    {
        $this->restoreConfig();
    }

    public function testOnAllowsSymlinksInTheDefaultScope(): void
    {
        $tester = new CommandTester(Application::create()->find('dev:symlinks'));

        self::assertSame(Command::SUCCESS, $tester->execute(['--on' => true]));
        self::assertSame('Template symlinks enabled', trim($tester->getDisplay()), 'Symlinks do not depend on the developer IPs');
        self::assertSame('1', $this->storedRows(self::PATH)['default/0']['value']);
        self::assertSame('1', (string) Mage::app()->getConfig()->getNode('default/' . self::PATH));
    }
}
