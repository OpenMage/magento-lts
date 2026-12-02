<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Cache;

use Mage;
use Varien_Db_Adapter_Interface;
use OpenMage\Console\Application;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class FlushCommandTest extends TestCase
{
    private const ENTRY = 'openmage_console_test_untagged';

    public function testFlushesTheWholeCacheStorage(): void
    {
        Mage::app()->saveCache('untagged', self::ENTRY);
        $tester = new CommandTester(Application::create()->find('cache:flush'));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertFalse(Mage::app()->loadCache(self::ENTRY));
        self::assertStringContainsString('flushed', $tester->getDisplay());
    }

    public function testSavesTheRebuiltConfigurationAndReleasesTheLock(): void
    {
        $tester = new CommandTester(Application::create()->find('cache:flush'));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertNotFalse(Mage::app()->loadCache(Mage::app()->getConfig()->getCacheId()));
        self::assertFalse($this->isConfigCacheSaveLockHeld());
    }

    public function testNoReinitLeavesTheConfigurationCacheEmpty(): void
    {
        $tester = new CommandTester(Application::create()->find('cache:flush'));

        self::assertSame(Command::SUCCESS, $tester->execute(['--no-reinit' => true]));
        self::assertFalse(Mage::app()->loadCache(Mage::app()->getConfig()->getCacheId()));
    }

    private function isConfigCacheSaveLockHeld(): bool
    {
        $connection = Mage::getSingleton('core/resource')->getConnection('core_write');
        self::assertInstanceOf(Varien_Db_Adapter_Interface::class, $connection);

        return (bool) $connection->fetchOne("SELECT IS_USED_LOCK('core_config_cache_save_lock') IS NOT NULL");
    }
}
