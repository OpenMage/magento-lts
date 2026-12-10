<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Setup;

use Mage;
use Mage_Core_Model_Resource_Setup;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'setup:upgrade', description: 'Apply the pending install, upgrade and data scripts of the modules')]
final class UpgradeCommand extends AbstractSetupCommand
{
    #[Override]
    protected function configure(): void
    {
        $this->setHelp('Reloads the module configuration from the files, runs the schema then the data scripts of'
            . ' the pending setup resources, as the first request after a deployment does, and cleans the cache.' . PHP_EOL
            . 'It runs even when global/skip_process_modules_updates is set in app/etc/local.xml.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $config = Mage::app()->getConfig();
        $cache = Mage::app()->getCacheInstance();

        // The configuration cache is saved once the scripts have run, with the configuration values they write.
        $cache->banUse('config');
        try {
            $config->reinit();
            $before = $this->getResourceStatuses();
            Mage_Core_Model_Resource_Setup::applyAllUpdates();
            Mage_Core_Model_Resource_Setup::applyAllDataUpdates();
        } finally {
            $cache->unbanUse('config');
        }

        $config->cleanAndWarmCache(static fn() => Mage::app()->cleanCache());

        $upgraded = 0;
        foreach ($this->getResourceStatuses() as $code => $after) {
            $previous = $before[$code] ?? null;
            if ($previous === null || ($previous['schema'] === $after['schema'] && $previous['data'] === $after['data'])) {
                continue;
            }

            ++$upgraded;
            $output->writeln(sprintf(
                '<info><comment>%s</comment> (%s): schema %s, data %s</info>',
                $code,
                $after['module'],
                $this->describeChange($previous['schema'], $after['schema']),
                $this->describeChange($previous['data'], $after['data']),
            ));
        }

        $output->writeln($upgraded === 0
            ? 'The database is up to date.'
            : sprintf('<info>%d setup resource(s) upgraded, cache cleaned</info>', $upgraded));

        return Command::SUCCESS;
    }

    private function describeChange(false|string $from, false|string $to): string
    {
        if ($from === $to) {
            return (string) $to;
        }

        return sprintf('%s -> %s', $from === false ? 'none' : $from, $to === false ? 'none' : $to);
    }
}
