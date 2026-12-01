<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Cache\Fixtures;

use Mage;
use OpenMage\Console\Command\Cache\AbstractCacheCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Varien_Db_Adapter_Interface;

/**
 * Records whether its cleaner runs under the config cache save lock and with the configuration cache present
 */
#[AsCommand(name: 'test:cache-lock-probe')]
final class LockProbeCommand extends AbstractCacheCommand
{
    public ?bool $lockHeld = null;

    public ?bool $configCached = null;

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->cleanCache($input, function (): void {
            $connection = Mage::getSingleton('core/resource')->getConnection('core_write');
            $this->lockHeld = $connection instanceof Varien_Db_Adapter_Interface
                && (bool) $connection->fetchOne("SELECT IS_USED_LOCK('core_config_cache_save_lock') = CONNECTION_ID()");
            Mage::app()->cleanCache();
            $this->configCached = Mage::app()->loadCache(Mage::app()->getConfig()->getCacheId()) !== false;
        });

        return Command::SUCCESS;
    }
}
