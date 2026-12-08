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
use Mage_Core_Model_Resource;
use OpenMage\Console\Command\AbstractCommand;
use OpenMage\Console\Output\TableRenderer;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'log:status', description: 'List the log tables with their number of rows and their size')]
final class StatusCommand extends AbstractCommand
{
    /**
     * Tables listed by shell/log.php
     */
    public const TABLES = [
        'log/customer',
        'log/visitor',
        'log/visitor_info',
        'log/url_table',
        'log/url_info_table',
        'log/quote_table',
        'reports/viewed_product_index',
        'reports/compared_product_index',
        'reports/event',
        'catalog/compare_item',
    ];

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, TableRenderer::OPTION_DESCRIPTION, 'table')
            ->setHelp('Lists the log and report tables that grow with the visits, with their number of rows and the size'
                . ' of their data and indexes, as the database reports them in information_schema.' . PHP_EOL
                . 'For InnoDB tables, the number of rows is an estimate.' . PHP_EOL
                . 'The table format adds a total and prints readable sizes; json and csv print the sizes in bytes.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = TableRenderer::checkFormat($input->getOption('format'));

        $rows = $this->getTableStatuses();
        if ($format !== 'table') {
            (new TableRenderer())->render($output, ['table', 'rows', 'data_size', 'index_size'], $rows, $format);

            return Command::SUCCESS;
        }

        $total = ['total', 0, 0, 0];
        $display = [];
        foreach ($rows as [$table, $count, $data, $index]) {
            $total[1] += $count;
            $total[2] += $data;
            $total[3] += $index;
            $display[] = [$table, $count, self::formatSize($data), self::formatSize($index)];
        }

        $display[] = [$total[0], $total[1], self::formatSize($total[2]), self::formatSize($total[3])];
        (new TableRenderer())->render($output, ['table', 'rows', 'data_size', 'index_size'], $display, $format);

        return Command::SUCCESS;
    }

    public static function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $size = (float) $bytes;
        $unit = 0;
        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            ++$unit;
        }

        return $unit === 0 ? sprintf('%d B', $bytes) : sprintf('%.2f %s', $size, $units[$unit]);
    }

    /**
     * Tables missing from the database are left out.
     *
     * @return list<array{string, int, int, int}>
     */
    private function getTableStatuses(): array
    {
        /** @var Mage_Core_Model_Resource $resource */
        $resource = Mage::getSingleton('core/resource');
        $connection = $resource->getConnection(Mage_Core_Model_Resource::DEFAULT_READ_RESOURCE);
        if ($connection === false) {
            throw new RuntimeException('No database connection to read the log tables.');
        }

        $tables = array_map(static fn(string $entity): string => $resource->getTableName($entity), self::TABLES);
        $statuses = $connection->fetchAssoc(
            $connection->select()
                ->from('information_schema.TABLES', ['TABLE_NAME', 'TABLE_ROWS', 'DATA_LENGTH', 'INDEX_LENGTH'])
                ->where('TABLE_SCHEMA = DATABASE()')
                ->where('TABLE_NAME IN (?)', $tables),
        );

        $rows = [];
        foreach ($tables as $table) {
            if (isset($statuses[$table])) {
                $rows[] = [
                    $table,
                    (int) $statuses[$table]['TABLE_ROWS'],
                    (int) $statuses[$table]['DATA_LENGTH'],
                    (int) $statuses[$table]['INDEX_LENGTH'],
                ];
            }
        }

        return $rows;
    }
}
