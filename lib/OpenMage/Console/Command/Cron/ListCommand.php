<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Cron;

use OpenMage\Console\Output\TableRenderer;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'cron:list', description: 'List the cron jobs with their schedule and model')]
final class ListCommand extends AbstractCronCommand
{
    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, TableRenderer::OPTION_DESCRIPTION, 'table')
            ->setHelp('Lists the jobs of crontab/jobs and default/crontab/jobs.' . PHP_EOL
                . 'The schedule is the value at <config_path> when set, otherwise <cron_expr>; "always" runs on each'
                . ' cron:run --mode=always, an empty schedule never runs.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = TableRenderer::checkFormat($input->getOption('format'));

        $rows = [];
        foreach ($this->getJobs() as $code => $job) {
            $rows[] = [$code, $this->getCronExpr($job), (string) $job->run->model];
        }

        (new TableRenderer())->render($output, ['code', 'schedule', 'model'], $rows, $format);

        return Command::SUCCESS;
    }
}
