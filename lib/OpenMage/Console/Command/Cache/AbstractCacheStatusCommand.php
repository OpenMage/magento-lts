<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Cache;

use Mage;
use Mage_Core_Model_Resource_Cache;
use OpenMage\Console\Command\AbstractCommand;
use Override;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Enables or disables cache types, as the mass actions of the admin cache management do
 */
abstract class AbstractCacheStatusCommand extends AbstractCommand
{
    /**
     * Status saved for the given types: 1 enables them, 0 disables them
     */
    abstract protected function getTargetStatus(): int;

    #[Override]
    protected function configure(): void
    {
        $this->addArgument('type', InputArgument::IS_ARRAY | InputArgument::OPTIONAL, 'Cache type codes, e.g. config layout; all types when none is given');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $app = Mage::app();
        $knownTypes = array_keys($app->getCacheInstance()->getTypes());

        /** @var list<string> $types */
        $types = $input->getArgument('type');
        $unknownTypes = array_diff($types, $knownTypes);
        if ($unknownTypes !== []) {
            $this->writeError($output, sprintf(
                '<error>Unknown cache type: %s. Known types: %s.</error>',
                implode(', ', $unknownTypes),
                implode(', ', $knownTypes),
            ));

            return Command::FAILURE;
        }

        $status = $this->getTargetStatus();
        $label = $status === 1 ? 'enabled' : 'disabled';

        // Read from core_cache_option: Mage_Core_Model_Cache::saveOptions() leaves the options of the process unchanged.
        /** @var Mage_Core_Model_Resource_Cache $resource */
        $resource = Mage::getResourceSingleton('core/cache');
        $options = $resource->getAllOptions();
        if ($options === false) {
            $options = [];
        }

        $changed = false;
        foreach ($types === [] ? $knownTypes : $types as $type) {
            if ((int) ($options[$type] ?? 0) === $status) {
                $output->writeln(sprintf('Cache type <comment>%s</comment> is already %s', $type, $label));
            } else {
                $options[$type] = $status;
                $changed = true;
                $output->writeln(sprintf('<info>Cache type <comment>%s</comment> %s</info>', $type, $label));
            }

            if ($status === 0) {
                $app->getCacheInstance()->cleanType($type);
            }
        }

        if ($changed) {
            $app->saveUseCache($options);
        }

        return Command::SUCCESS;
    }
}
