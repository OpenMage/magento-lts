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
use OpenMage\Console\Command\AbstractCommand;
use OpenMage\Console\Output\TableRenderer;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'cache:list', description: 'List the cache types with their status')]
final class ListCommand extends AbstractCommand
{
    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, TableRenderer::OPTION_DESCRIPTION, 'table')
            ->setHelp('Lists the cache types of the admin cache management: code, label, whether the type is enabled,'
                . ' and whether it is invalidated, i.e. waits for a refresh.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = TableRenderer::checkFormat($input->getOption('format'));

        $cache = Mage::app()->getCacheInstance();
        $invalidated = $cache->getInvalidatedTypes();

        $rows = [];
        foreach ($cache->getTypes() as $code => $type) {
            $rows[] = [
                (string) $code,
                (string) $type->getData('cache_type'),
                $type->getData('status') === 1 ? 'enabled' : 'disabled',
                isset($invalidated[$code]) ? 'yes' : 'no',
            ];
        }

        (new TableRenderer())->render($output, ['code', 'label', 'status', 'invalidated'], $rows, $format);

        return Command::SUCCESS;
    }
}
