<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Maintenance;

use Symfony\Component\Console\Command\Command;

/**
 * Reads and writes the maintenance.flag and maintenance.ip files that index.php checks
 *
 * Runs without the application, so that the maintenance mode can be switched while the database is down.
 */
abstract class AbstractMaintenanceCommand extends Command
{
    public const FLAG_FILE = 'maintenance.flag';

    public const IP_FILE = 'maintenance.ip';

    protected function getFlagFile(): string
    {
        return BP . DIRECTORY_SEPARATOR . self::FLAG_FILE;
    }

    protected function getIpFile(): string
    {
        return BP . DIRECTORY_SEPARATOR . self::IP_FILE;
    }

    protected function isMaintenanceEnabled(): bool
    {
        return file_exists($this->getFlagFile());
    }

    /**
     * index.php splits maintenance.ip on spaces, commas and line breaks.
     *
     * @return list<string>
     */
    protected function getAllowedIps(): array
    {
        $ipFile = $this->getIpFile();
        if (!is_readable($ipFile)) {
            return [];
        }

        $ips = preg_split('/[\s,]+/', (string) file_get_contents($ipFile), -1, PREG_SPLIT_NO_EMPTY);

        return $ips === false ? [] : $ips;
    }
}
