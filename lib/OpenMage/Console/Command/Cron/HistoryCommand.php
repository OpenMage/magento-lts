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
use Mage_Cron_Model_Resource_Schedule_Collection;
use Mage_Cron_Model_Schedule;
use OpenMage\Console\Output\TableRenderer;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Varien_Data_Collection;

#[AsCommand(name: 'cron:history', description: 'List the last entries of the cron schedule')]
final class HistoryCommand extends AbstractCronCommand
{
    public const STATUSES = [
        Mage_Cron_Model_Schedule::STATUS_PENDING,
        Mage_Cron_Model_Schedule::STATUS_RUNNING,
        Mage_Cron_Model_Schedule::STATUS_SUCCESS,
        Mage_Cron_Model_Schedule::STATUS_MISSED,
        Mage_Cron_Model_Schedule::STATUS_ERROR,
    ];

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('job', null, InputOption::VALUE_REQUIRED, 'Only the entries of this job code')
            ->addOption('status', null, InputOption::VALUE_REQUIRED, 'Only the entries with this status: ' . implode(', ', self::STATUSES))
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum number of entries', '50')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, TableRenderer::OPTION_DESCRIPTION, 'table')
            ->setHelp('Lists the rows of the cron_schedule table, the most recently scheduled first.' . PHP_EOL
                . 'Dates are in UTC, as stored. The JSON and CSV formats add the error messages.' . PHP_EOL
                . 'The table only keeps the history configured under System > Configuration > System > Cron.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = TableRenderer::checkFormat($input->getOption('format'));
        $limit = $this->getLimit($input->getOption('limit'));

        /** @var Mage_Cron_Model_Resource_Schedule_Collection $collection */
        $collection = Mage::getModel('cron/schedule')->getCollection();
        $collection
            ->setOrder('scheduled_at', Varien_Data_Collection::SORT_ORDER_DESC)
            ->setOrder('schedule_id', Varien_Data_Collection::SORT_ORDER_DESC)
            ->setPageSize($limit)
            ->setCurPage(1);

        $job = $input->getOption('job');
        if (is_string($job) && $job !== '') {
            $collection->addFieldToFilter('job_code', $job);
        }

        $status = $input->getOption('status');
        if ($status !== null) {
            if (!in_array($status, self::STATUSES, true)) {
                throw new InvalidOptionException(sprintf(
                    'Unknown status "%s", expected one of: %s.',
                    is_scalar($status) ? (string) $status : get_debug_type($status),
                    implode(', ', self::STATUSES),
                ));
            }

            $collection->addFieldToFilter('status', $status);
        }

        $headers = ['id', 'job', 'status', 'created_at', 'scheduled_at', 'executed_at', 'finished_at'];
        $withMessages = $format !== 'table';
        if ($withMessages) {
            $headers[] = 'messages';
        }

        $rows = [];
        /** @var Mage_Cron_Model_Schedule $schedule */
        foreach ($collection as $schedule) {
            $row = [
                (int) $schedule->getId(),
                (string) $schedule->getJobCode(),
                (string) $schedule->getStatus(),
                $schedule->getCreatedAt(),
                $schedule->getScheduledAt(),
                $schedule->getExecutedAt(),
                $schedule->getFinishedAt(),
            ];
            if ($withMessages) {
                $row[] = $schedule->getMessages();
            }

            $rows[] = $row;
        }

        (new TableRenderer())->render($output, $headers, $rows, $format);

        return Command::SUCCESS;
    }

    private function getLimit(mixed $limit): int
    {
        if (!is_string($limit) || !ctype_digit($limit) || (int) $limit < 1) {
            throw new InvalidOptionException(sprintf(
                'The --limit option expects a positive integer, "%s" given.',
                is_scalar($limit) ? (string) $limit : get_debug_type($limit),
            ));
        }

        return (int) $limit;
    }
}
