<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Maintenance;

use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'maintenance:disable', description: 'Disable the maintenance mode')]
final class DisableCommand extends AbstractMaintenanceCommand
{
    #[Override]
    protected function configure(): void
    {
        $this->setHelp('Removes maintenance.flag from the OpenMage root and keeps maintenance.ip for the next maintenance.'
            . PHP_EOL . 'Runs without database.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->isMaintenanceEnabled()) {
            $output->writeln('<info>Maintenance mode is already disabled.</info>');

            return Command::SUCCESS;
        }

        if (!@unlink($this->getFlagFile())) {
            throw new RuntimeException(sprintf('Cannot remove %s.', $this->getFlagFile()));
        }

        $output->writeln('<info>Maintenance mode disabled.</info>');

        return Command::SUCCESS;
    }
}
