<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Dev;

use InvalidArgumentException;
use Mage;
use Mage_Core_Exception;
use Mage_Core_Helper_Data;
use Mage_Core_Model_App;
use Mage_Core_Model_Store;
use OpenMage\Console\Command\AbstractCommand;
use Override;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Switches developer settings of the dev section on or off, in the default scope or for one store view
 *
 * Ported from the store config toggle commands of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
abstract class AbstractToggleCommand extends AbstractCommand
{
    /**
     * Whether the setting only shows for the developer IPs of dev/restrict/allow_ips
     */
    protected bool $usesDeveloperIps = true;

    /**
     * Name of the setting in the messages, e.g. "Template hints"
     */
    abstract protected function label(): string;

    /**
     * Configuration paths written for the store, the first one gives the current state
     *
     * @return non-empty-list<string>
     */
    abstract protected function paths(?Mage_Core_Model_Store $store): array;

    /**
     * Cache types cleaned after the change, in addition to the configuration
     *
     * @return list<string>
     */
    protected function cacheTypes(): array
    {
        return [];
    }

    /**
     * Extra line printed after the setting is switched on
     */
    protected function enabledNotice(?Mage_Core_Model_Store $store): ?string
    {
        return null;
    }

    #[Override]
    protected function configure(): void
    {
        $this
            ->addArgument('store', InputArgument::OPTIONAL, 'Store view code or ID; without it, the default scope is changed')
            ->addOption('on', null, InputOption::VALUE_NONE, 'Switch the setting on')
            ->addOption('off', null, InputOption::VALUE_NONE, 'Switch the setting off');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $on = $input->getOption('on') === true;
        $off = $input->getOption('off') === true;
        if ($on && $off) {
            throw new InvalidArgumentException('The options --on and --off cannot be used together.');
        }

        $store = $this->resolveStore($input->getArgument('store'));
        $paths = $this->paths($store);
        $enable = $on || (!$off && !$this->isSwitchedOn($paths[0], $store));

        $scope = !$store instanceof Mage_Core_Model_Store || $this->isDefaultScope($store) ? 'default' : 'stores';
        $scopeId = $scope === 'default' ? 0 : (int) $store?->getId();
        $config = Mage::app()->getConfig();
        foreach ($paths as $path) {
            $config->saveConfig($path, $enable ? '1' : '0', $scope, $scopeId);
        }

        $config->reinit();
        Mage::app()->reinitStores();
        foreach ($this->cacheTypes() as $type) {
            Mage::app()->getCacheInstance()->cleanType($type);
        }

        $output->writeln(sprintf(
            '<info>%s %s</info>%s',
            $this->label(),
            $enable ? 'enabled' : 'disabled',
            $store instanceof Mage_Core_Model_Store ? sprintf(' for store <comment>%s</comment>', (string) $store->getCode()) : '',
        ));

        if ($enable) {
            $ipNotice = $this->usesDeveloperIps ? $this->ipRestrictionNotice($store) : null;
            foreach ([$this->enabledNotice($store), $ipNotice] as $notice) {
                if ($notice !== null) {
                    $output->writeln($notice);
                }
            }
        }

        return Command::SUCCESS;
    }

    /**
     * The admin store is written in the default scope
     */
    private function isDefaultScope(Mage_Core_Model_Store $store): bool
    {
        return (int) $store->getId() === Mage_Core_Model_App::ADMIN_STORE_ID;
    }

    private function resolveStore(mixed $code): ?Mage_Core_Model_Store
    {
        if ($code === null || $code === '') {
            return null;
        }

        $code = (string) (is_scalar($code) ? $code : '');
        try {
            $store = Mage::app()->getStore(preg_match('/^\d+$/', $code) === 1 ? (int) $code : $code);
        } catch (Mage_Core_Exception) {
            $store = null;
        }

        if (!$store instanceof Mage_Core_Model_Store || $store->getId() === null) {
            throw new InvalidArgumentException(sprintf('Unknown store "%s".', $code));
        }

        return $store;
    }

    private function isSwitchedOn(string $path, ?Mage_Core_Model_Store $store): bool
    {
        if (!$store instanceof Mage_Core_Model_Store || $this->isDefaultScope($store)) {
            return (string) Mage::app()->getConfig()->getNode('default/' . $path) === '1';
        }

        return Mage::getStoreConfigFlag($path, $store->getId());
    }

    private function ipRestrictionNotice(?Mage_Core_Model_Store $store): ?string
    {
        $allowedIps = $store instanceof Mage_Core_Model_Store
            ? (string) Mage::getStoreConfig(Mage_Core_Helper_Data::XML_PATH_DEV_ALLOW_IPS, $store->getId())
            : (string) Mage::app()->getConfig()->getNode('default/' . Mage_Core_Helper_Data::XML_PATH_DEV_ALLOW_IPS);
        if (trim($allowedIps) === '') {
            return null;
        }

        return sprintf('<comment>Only visible from the developer IPs of dev/restrict/allow_ips: %s</comment>', $allowedIps);
    }
}
