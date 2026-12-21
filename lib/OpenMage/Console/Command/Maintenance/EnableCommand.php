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
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'maintenance:enable', description: 'Enable the maintenance mode, optionally for all but the given IP addresses')]
final class EnableCommand extends AbstractMaintenanceCommand
{
    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('ip', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'IP address that still reaches the store; "none" clears the list')
            ->setHelp('Creates maintenance.flag in the OpenMage root: the store answers with the 503 page.' . PHP_EOL
                . 'With --ip, replaces the addresses of maintenance.ip, which still reach the store, e.g.'
                . ' maintenance:enable --ip=203.0.113.10 --ip=203.0.113.11' . PHP_EOL
                . 'Without --ip, keeps maintenance.ip as it is; --ip=none removes it.' . PHP_EOL
                . 'Runs without database.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var list<string> $ips */
        $ips = $input->getOption('ip');
        $invalidIps = array_filter(
            $ips,
            static fn(string $ip): bool => $ip !== 'none' && filter_var($ip, FILTER_VALIDATE_IP) === false,
        );
        if ($invalidIps !== []) {
            throw new RuntimeException(sprintf('Invalid IP address: %s.', implode(', ', $invalidIps)));
        }

        if (in_array('none', $ips, true)) {
            $this->removeIpFile();
            $output->writeln('<info>Allowed IP addresses cleared.</info>');
        } elseif ($ips !== []) {
            $this->writeFile($this->getIpFile(), implode(PHP_EOL, array_unique($ips)) . PHP_EOL);
            $output->writeln(sprintf('<info>Allowed IP addresses: <comment>%s</comment></info>', implode(', ', array_unique($ips))));
        }

        if ($this->isMaintenanceEnabled()) {
            $output->writeln('<info>Maintenance mode is already enabled.</info>');

            return Command::SUCCESS;
        }

        $this->writeFile($this->getFlagFile(), '');
        $output->writeln('<info>Maintenance mode enabled.</info>');

        return Command::SUCCESS;
    }

    private function writeFile(string $file, string $content): void
    {
        if (@file_put_contents($file, $content) === false) {
            throw new RuntimeException(sprintf('Cannot write %s.', $file));
        }
    }

    private function removeIpFile(): void
    {
        $ipFile = $this->getIpFile();
        if (file_exists($ipFile) && !@unlink($ipFile)) {
            throw new RuntimeException(sprintf('Cannot remove %s.', $ipFile));
        }
    }
}
