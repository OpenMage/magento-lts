<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Setup;

use Mage;
use Mage_Core_Model_Config_Element;
use Mage_Core_Model_Resource;
use Mage_Core_Model_Resource_Setup;
use OpenMage\Console\Command\AbstractCommand;
use Symfony\Component\Console\Exception\RuntimeException;

/**
 * Reads the versions of the setup resources: from the module files and from the core_resource table
 */
abstract class AbstractSetupCommand extends AbstractCommand
{
    public const STATUS_UP_TO_DATE = 'up to date';

    public const STATUS_PENDING = 'pending';

    public const STATUS_DATABASE_NEWER = 'database newer';

    /**
     * Reloads the module configuration from the files without saving it to the configuration cache
     *
     * The configuration cache keeps the module versions of the code it was built from.
     */
    protected function reloadConfigFromFiles(): void
    {
        $cache = Mage::app()->getCacheInstance();
        $cache->banUse('config');
        try {
            Mage::app()->getConfig()->reinit();
        } finally {
            $cache->unbanUse('config');
        }
    }

    /**
     * Setup resources sorted by code, with their module and versions; false when core_resource has no version
     *
     * @return array<string, array{module: string, config: string, schema: false|string, data: false|string, status: string}>
     */
    protected function getResourceStatuses(): array
    {
        /** @var Mage_Core_Model_Resource $resource */
        $resource = Mage::getSingleton('core/resource');
        $adapter = $resource->getConnection(Mage_Core_Model_Resource::DEFAULT_READ_RESOURCE);
        if ($adapter === false) {
            throw new RuntimeException('No database connection to read the core_resource table.');
        }

        $select = $adapter->select()->from($resource->getTableName('core/resource'), ['code', 'version', 'data_version']);

        /** @var array<string, array{code: string, version: null|string, data_version: null|string}> $dbVersions */
        $dbVersions = $adapter->fetchAssoc($select);

        $statuses = [];
        $config = Mage::app()->getConfig();
        $resources = $config->getNode('global/resources');
        if (!$resources instanceof Mage_Core_Model_Config_Element) {
            return [];
        }

        /** @var Mage_Core_Model_Config_Element $node */
        foreach ($resources->children() as $code => $node) {
            if (!$node->setup instanceof Mage_Core_Model_Config_Element) {
                continue;
            }

            $module = (string) $node->setup->module;
            $version = (string) $config->getModuleConfig($module)->version;
            $schema = $dbVersions[$code]['version'] ?? false;
            $data = $dbVersions[$code]['data_version'] ?? false;
            $statuses[$code] = [
                'module' => $module,
                'config' => $version,
                'schema' => $schema,
                'data' => $data,
                'status' => $this->getStatus($version, $schema, $data),
            ];
        }

        ksort($statuses);

        return $statuses;
    }

    /**
     * Mirrors Mage_Core_Model_Resource_Setup::applyUpdates() and applyDataUpdates(): a resource without version in its
     * module configuration is never installed
     */
    private function getStatus(string $config, false|string $schema, false|string $data): string
    {
        if ($config === '') {
            return self::STATUS_UP_TO_DATE;
        }

        if ($schema !== false && version_compare($config, $schema) === Mage_Core_Model_Resource_Setup::VERSION_COMPARE_LOWER) {
            return self::STATUS_DATABASE_NEWER;
        }

        foreach ([$schema, $data] as $version) {
            if ($version === false || version_compare($config, $version) === Mage_Core_Model_Resource_Setup::VERSION_COMPARE_GREATER) {
                return self::STATUS_PENDING;
            }
        }

        return self::STATUS_UP_TO_DATE;
    }
}
