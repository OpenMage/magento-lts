<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Dev\PhpStorm;

use FilesystemIterator;
use Mage;
use Mage_Core_Model_Config;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Varien_Simplexml_Element;

/**
 * Maps the class aliases of the factories (Mage::getModel(), Mage::helper()...) to the class they return
 *
 * Ported from the dev:ide:phpstorm:meta command of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
final class ClassMapBuilder
{
    public const GROUP_BLOCKS = 'blocks';

    public const GROUP_HELPERS = 'helpers';

    public const GROUP_MODELS = 'models';

    public const GROUP_RESOURCE_MODELS = 'resource models';

    public const GROUP_RESOURCE_HELPERS = 'resource helpers';

    public const GROUPS = [
        self::GROUP_BLOCKS,
        self::GROUP_HELPERS,
        self::GROUP_MODELS,
        self::GROUP_RESOURCE_MODELS,
        self::GROUP_RESOURCE_HELPERS,
    ];

    private const CLASS_TYPES = [
        self::GROUP_BLOCKS => 'Block',
        self::GROUP_HELPERS => 'Helper',
        self::GROUP_MODELS => 'Model',
    ];

    private const CODE_POOLS = ['core', 'community', 'local'];

    /**
     * Setup scripts are not classes
     */
    private const SKIPPED_FILE_PREFIXES = ['install-', 'upgrade-', 'mysql4-', 'mssql-', 'oracle-'];

    public function __construct(
        private readonly Mage_Core_Model_Config $config,
        private readonly string $codeDir,
    ) {}

    /**
     * Aliases and classes of a group, sorted by class name
     *
     * @return array<string, string>
     */
    public function build(string $group): array
    {
        $classes = $group === self::GROUP_RESOURCE_HELPERS ? $this->resourceHelpers() : $this->scanGroup($group);
        asort($classes);

        return $classes;
    }

    /**
     * @return array<string, string>
     */
    private function scanGroup(string $group): array
    {
        $classes = [];
        foreach ($this->classPrefixes($group) as $alias => $classPrefix) {
            foreach ($this->classFiles($classPrefix) as $relativePath => $file) {
                $classByPath = $classPrefix . '_' . str_replace('/', '_', $relativePath);
                $classId = $this->classIdentifier($alias, $relativePath, $group);
                $class = $this->resolveClass($group, $classId);
                if ($class === '' || ($class === $classByPath && !$this->definesClass($file, $classByPath))) {
                    continue;
                }

                $classes[$classId] = $class;
                if ($group === self::GROUP_HELPERS && !str_contains($classId, '/')) {
                    $classes[$classId . '/data'] = $class;
                }
            }
        }

        return $classes;
    }

    /**
     * Class prefix of each alias of the group, followed by the core modules that rely on the default prefix
     *
     * @return array<string, string>
     */
    private function classPrefixes(string $group): array
    {
        $configGroup = $group === self::GROUP_RESOURCE_MODELS ? self::GROUP_MODELS : $group;
        $prefixes = [];
        foreach ($this->children('global/' . $configGroup) as $alias => $definition) {
            $prefix = $group === self::GROUP_RESOURCE_MODELS
                ? $this->resourceClassPrefix($definition)
                : (string) $definition->class;
            if ($prefix !== '') {
                $prefixes[$alias] = $prefix;
            }
        }

        if ($group === self::GROUP_RESOURCE_MODELS) {
            return $prefixes;
        }

        // Mage_Core_Model_Config::getGroupedClassName() falls back to Mage_<Alias>_<Type> for an undeclared alias
        foreach ($this->children('modules') as $name => $module) {
            if (!str_starts_with($name, 'Mage_') || (string) $module->active !== 'true') {
                continue;
            }

            $alias = strtolower(substr($name, 5));
            if (!isset($prefixes[$alias]) && ucfirst($alias) === substr($name, 5)) {
                $prefixes[$alias] = $name . '_' . self::CLASS_TYPES[$group];
            }
        }

        return $prefixes;
    }

    private function resourceClassPrefix(Varien_Simplexml_Element $definition): string
    {
        $resourceAlias = (string) $definition->resourceModel;
        if ($resourceAlias === '') {
            return '';
        }

        $resource = $this->config->getNode('global/models/' . $resourceAlias);

        return $resource instanceof Varien_Simplexml_Element ? (string) $resource->class : '';
    }

    /**
     * PHP files under the folder of a class prefix in the code pools, by path relative to it without extension
     *
     * @return array<string, SplFileInfo>
     */
    private function classFiles(string $classPrefix): array
    {
        $files = [];
        foreach (self::CODE_POOLS as $codePool) {
            $folder = $this->codeDir . '/' . $codePool . '/' . str_replace('_', '/', $classPrefix);
            if (!is_dir($folder)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
                $folder,
                FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS,
            ));
            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                $name = $file->getFilename();
                if (!$file->isFile() || !str_ends_with($name, '.php') || $this->isSkipped($name)) {
                    continue;
                }

                $relativePath = substr($file->getPathname(), strlen($folder) + 1, -4);
                $files[str_replace(DIRECTORY_SEPARATOR, '/', $relativePath)] = $file;
            }
        }

        ksort($files);

        return $files;
    }

    private function isSkipped(string $fileName): bool
    {
        foreach (self::SKIPPED_FILE_PREFIXES as $prefix) {
            if (str_starts_with($fileName, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Catalog/Product_Type.php of alias catalog gives catalog/product_type, Data.php of a helper gives the bare alias
     */
    private function classIdentifier(string $alias, string $relativePath, string $group): string
    {
        if ($group === self::GROUP_HELPERS && $relativePath === 'Data') {
            return $alias;
        }

        return $alias . '/' . implode('_', array_map(lcfirst(...), explode('/', $relativePath)));
    }

    private function resolveClass(string $group, string $classId): string
    {
        return (string) match ($group) {
            self::GROUP_BLOCKS => $this->config->getBlockClassName($classId),
            self::GROUP_HELPERS => $this->config->getHelperClassName($classId),
            self::GROUP_MODELS => $this->config->getModelClassName($classId),
            default => $this->config->getResourceModelClassName($classId),
        };
    }

    /**
     * Some files declare a class of another name, e.g. Mage_Payment_Model_Paygate_Request is in Payment/Model/Paygate/Request.php
     */
    private function definesClass(SplFileInfo $file, string $class): bool
    {
        $contents = @file_get_contents($file->getPathname());

        return is_string($contents) && preg_match('/\bclass\s+' . preg_quote($class, '/') . '\b/i', $contents) === 1;
    }

    /**
     * One resource helper per model alias, for the connection type of its resource
     *
     * @return array<string, string>
     */
    private function resourceHelpers(): array
    {
        $classes = [];
        foreach (array_keys($this->children('global/models')) as $alias) {
            $helper = Mage::getResourceHelper($alias);
            if (is_object($helper)) {
                $classes[$alias] = $helper::class;
            }
        }

        return $classes;
    }

    /**
     * @return array<string, Varien_Simplexml_Element>
     */
    private function children(string $path): array
    {
        $node = $this->config->getNode($path);
        $children = [];
        $nodes = $node instanceof Varien_Simplexml_Element ? $node->children() : null;
        if ($nodes instanceof Varien_Simplexml_Element) {
            foreach ($nodes as $name => $child) {
                $children[$name] = $child;
            }
        }

        return $children;
    }
}
