<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Setup;

use OpenMage\Console\Output\TableRenderer;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'setup:status', description: 'List the setup resources with their versions; exits with 2 when updates are pending')]
final class StatusCommand extends AbstractSetupCommand
{
    public const EXIT_PENDING = 2;

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, TableRenderer::OPTION_DESCRIPTION, 'table')
            ->addOption('pending', null, InputOption::VALUE_NONE, 'List the pending resources only')
            ->setHelp('Compares the version of each setup resource in the module files with its schema and data'
                . ' versions in the core_resource table.' . PHP_EOL
                . 'Exits with the code 2 when a resource is pending: run setup:upgrade to apply its scripts.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = TableRenderer::checkFormat($input->getOption('format'));
        $this->reloadConfigFromFiles();

        $rows = [];
        $pending = false;
        foreach ($this->getResourceStatuses() as $code => $status) {
            $isPending = $status['status'] === self::STATUS_PENDING;
            $pending = $pending || $isPending;
            if ($isPending || $input->getOption('pending') !== true) {
                $rows[] = [
                    $code,
                    $status['module'],
                    $status['config'],
                    $status['schema'] === false ? null : $status['schema'],
                    $status['data'] === false ? null : $status['data'],
                    $status['status'],
                ];
            }
        }

        (new TableRenderer())->render($output, ['resource', 'module', 'version', 'schema', 'data', 'status'], $rows, $format);

        return $pending ? self::EXIT_PENDING : Command::SUCCESS;
    }
}
