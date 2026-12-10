<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Cron;

use Mage;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'cron:run', description: 'Run the scheduled cron jobs, as cron.php does')]
final class RunCommand extends AbstractCronCommand
{
    public const MODES = ['always', 'default'];

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('mode', null, InputOption::VALUE_REQUIRED, 'Only this mode: always or default')
            ->setHelp('Dispatches the "always" then the "default" crontab events in this process, as cron.php does'
                . ' when shell_exec() is disabled, e.g. in a crontab: * * * * * /path/to/bin/openmage cron:run' . PHP_EOL
                . '"always" runs the jobs scheduled as "always"; "default" runs the pending jobs due, then schedules'
                . ' the next ones and cleans the history.' . PHP_EOL
                . 'A mode still running in another process is skipped. A failing job does not stop the others nor'
                . ' change the exit code: cron:history lists the errors.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $mode = $input->getOption('mode');
        if ($mode !== null && !in_array($mode, self::MODES, true)) {
            throw new InvalidOptionException(sprintf(
                'Unknown mode "%s", expected one of: %s.',
                is_scalar($mode) ? (string) $mode : get_debug_type($mode),
                implode(', ', self::MODES),
            ));
        }

        foreach ($mode === null ? self::MODES : [$mode] as $event) {
            $this->dispatch($output, $event);
        }

        return Command::SUCCESS;
    }

    /**
     * The lock replaces the check of cron.sh, which does not start a mode still running.
     */
    private function dispatch(OutputInterface $output, string $event): void
    {
        $lockFile = Mage::getConfig()?->getVarDir('locks') . DS . 'cron_' . $event . '.lock';
        $lock = @fopen($lockFile, 'c');
        if ($lock === false) {
            throw new RuntimeException(sprintf('Cannot open the lock file %s.', $lockFile));
        }

        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                $output->writeln(sprintf('<comment>Cron mode "%s" is still running in another process, skipped.</comment>', $event));

                return;
            }

            $output->writeln(sprintf('<info>Running cron mode <comment>%s</comment></info>', $event), OutputInterface::VERBOSITY_VERBOSE);
            Mage::dispatchEvent($event);
            flock($lock, LOCK_UN);
        } finally {
            fclose($lock);
        }
    }
}
