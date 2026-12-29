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
use OpenMage\Tests\Unit\OpenMage\Console\Command\Cache\Fixtures\LockProbeCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class AbstractCacheCommandTest extends TestCase
{
    public function testCleansUnderTheConfigCacheSaveLockAndSavesTheConfiguration(): void
    {
        $command = new LockProbeCommand();

        self::assertSame(Command::SUCCESS, (new CommandTester($command))->execute([]));
        self::assertTrue($command->lockHeld);
        self::assertFalse($command->configCached);
        self::assertNotFalse(Mage::app()->loadCache(Mage::app()->getConfig()->getCacheId()));
    }

    public function testNoReinitCleansWithoutTheLock(): void
    {
        $command = new LockProbeCommand();

        self::assertSame(Command::SUCCESS, (new CommandTester($command))->execute(['--no-reinit' => true]));
        self::assertFalse($command->lockHeld);
        self::assertFalse(Mage::app()->loadCache(Mage::app()->getConfig()->getCacheId()));
    }
}
