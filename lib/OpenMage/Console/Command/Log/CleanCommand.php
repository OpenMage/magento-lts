<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Log;

use Mage;
use Mage_Log_Model_Log;
use OpenMage\Console\Command\AbstractCommand;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'log:clean', description: 'Remove the visitor, customer and URL log entries older than the configured number of days')]
final class CleanCommand extends AbstractCommand
{
    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('days', null, InputOption::VALUE_REQUIRED, 'Number of days of logs to keep, in place of the configured value')
            ->setHelp('Cleans the visitor, customer and URL logs as the log_clean cron job does, whether or not'
                . ' the cleaning is enabled in System > Configuration > Advanced > System > Log Cleaning.' . PHP_EOL
                . 'Keeps the entries of the last "Save Log, Days" days, or of the last --days days.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $days = $input->getOption('days');
        if ($days !== null) {
            Mage::app()->getStore()->setConfig(Mage_Log_Model_Log::XML_LOG_CLEAN_DAYS, $this->getDays($days));
        }

        /** @var Mage_Log_Model_Log $log */
        $log = Mage::getModel('log/log');
        $log->clean();

        $output->writeln(sprintf(
            '<info>Log entries older than %d day(s) removed</info>',
            Mage::getStoreConfigAsInt(Mage_Log_Model_Log::XML_LOG_CLEAN_DAYS),
        ));

        return Command::SUCCESS;
    }

    private function getDays(mixed $days): int
    {
        if (!is_string($days) || !ctype_digit($days) || (int) $days < 1) {
            throw new InvalidOptionException(sprintf(
                'The --days option expects a positive integer, "%s" given.',
                is_scalar($days) ? (string) $days : get_debug_type($days),
            ));
        }

        return (int) $days;
    }
}
