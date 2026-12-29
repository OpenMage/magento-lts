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
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'maintenance:status', description: 'Print whether the maintenance mode is enabled and the allowed IP addresses')]
final class StatusCommand extends AbstractMaintenanceCommand
{
    #[Override]
    protected function configure(): void
    {
        $this->setHelp('Reads maintenance.flag and maintenance.ip in the OpenMage root. Runs without database.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(sprintf('Maintenance mode is %s.', $this->isMaintenanceEnabled() ? 'enabled' : 'disabled'));

        $ips = $this->getAllowedIps();
        $output->writeln(sprintf('Allowed IP addresses: %s', $ips === [] ? 'none' : implode(', ', $ips)));

        return Command::SUCCESS;
    }
}
