<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

/**
 * File storage model class
 *
 * @package    Mage_Core
 */
class Mage_Core_Model_File_Storage extends Mage_Core_Model_Abstract
{
    /**
     * Storage systems ids
     */
    public const STORAGE_MEDIA_FILE_SYSTEM         = 0;

    public const STORAGE_MEDIA_DATABASE            = 1;

    /**
     * Config paths for storing storage configuration
     */
    public const XML_PATH_STORAGE_MEDIA            = 'default/system/media_storage_configuration/media_storage';

    public const XML_PATH_STORAGE_MEDIA_DATABASE   = 'default/system/media_storage_configuration/media_database';

    public const XML_PATH_MEDIA_RESOURCE_WHITELIST = 'default/system/media_storage_configuration/allowed_resources';

    public const XML_PATH_MEDIA_RESOURCE_IGNORED   = 'default/system/media_storage_configuration/ignored_resources';

    public const XML_PATH_MEDIA_LOADED_MODULES     = 'default/system/media_storage_configuration/loaded_modules';

    public const XML_PATH_MEDIA_UPDATE_TIME        = 'system/media_storage_configuration/configuration_update_time';

    /**
     * Media directories that hold private files (customer uploads, downloadable products, import files).
     * get.php never serves files under them, whatever allowed_resources lists.
     */
    public const SCRIPT_DENIED_RESOURCES = ['custom_options', 'customer', 'customer_address', 'downloadable', 'import'];

    /**
     * Prefix of model events names
     *
     * @var string
     */
    protected $_eventPrefix = 'core_file_storage';

    /**
     * Show if there were errors while synchronize process
     *
     * @return bool
     */
    protected function _synchronizeHasErrors(Mage_Core_Model_Abstract $sourceModel, Mage_Core_Model_Abstract $destinationModel)
    {
        if ($sourceModel->hasErrors()) {
            return true;
        }

        return $destinationModel->hasErrors();
    }

    /**
     * Return synchronize process status flag
     *
     * @return Mage_Core_Model_File_Storage_Flag
     */
    public function getSyncFlag()
    {
        return Mage::getSingleton('core/file_storage_flag')->loadSelf();
    }

    /**
     * Retrieve storage model
     * If storage not defined - retrieve current storage
     *
     * params = array(
     *  connection  => string,  - define connection for model if needed
     *  init        => bool     - force initialization process for storage model
     * )
     *
     * @param  null|int                                                                      $storage
     * @param  array                                                                         $params
     * @return false|Mage_Core_Model_File_Storage_Database|Mage_Core_Model_File_Storage_File
     */
    public function getStorageModel($storage = null, $params = [])
    {
        if (is_null($storage)) {
            $storage = Mage::helper('core/file_storage')->getCurrentStorageCode();
        }

        switch ($storage) {
            case self::STORAGE_MEDIA_FILE_SYSTEM:
                $model = Mage::getModel('core/file_storage_file');
                break;
            case self::STORAGE_MEDIA_DATABASE:
                $connection = $params['connection'] ?? null;
                $model = Mage::getModel('core/file_storage_database', ['connection' => $connection]);
                break;
            default:
                return false;
        }

        if (isset($params['init']) && $params['init']) {
            $model->init();
        }

        return $model;
    }

    /**
     * Synchronize current media storage with defined
     * $storage = array(
     *  type        => int
     *  connection  => string
     * )
     *
     * @param  array $storage
     * @return $this
     */
    public function synchronize($storage)
    {
        if (is_array($storage) && isset($storage['type'])) {
            $storageDest    = (int) $storage['type'];
            $connection     = $storage['connection'] ?? null;
            $helper         = Mage::helper('core/file_storage');

            // if unable to sync to internal storage from itself
            if ($storageDest == $helper->getCurrentStorageCode() && $helper->isInternalStorage()) {
                return $this;
            }

            $sourceModel        = $this->getStorageModel();
            $destinationModel   = $this->getStorageModel($storageDest, ['connection' => $connection]);

            if (!$sourceModel || !$destinationModel) {
                return $this;
            }

            // the destination is cleared before the source is read, so a storage must never be synchronized to itself
            if ($this->_isSameStorage($sourceModel, $destinationModel)) {
                return $this;
            }

            $destinationModel->init();

            $hasErrors = false;
            $flag = $this->getSyncFlag();
            $flagData = [
                'source'                        => $sourceModel->getStorageName(),
                'destination'                   => $destinationModel->getStorageName(),
                'destination_storage_type'      => $storageDest,
                'destination_connection_name'   => (string) $destinationModel->getConfigConnectionName(),
                'has_errors'                    => false,
                'timeout_reached'               => false,
            ];
            $flag->setFlagData($flagData);

            $destinationModel->clear();

            $offset = 0;
            while (($dirs = $sourceModel->exportDirectories($offset)) !== false) {
                $flagData['timeout_reached'] = false;
                if (!$hasErrors) {
                    $hasErrors = $this->_synchronizeHasErrors($sourceModel, $destinationModel);
                    if ($hasErrors) {
                        $flagData['has_errors'] = true;
                    }
                }

                $flag->setFlagData($flagData)
                    ->save();

                $destinationModel->importDirectories($dirs);
                $offset += count($dirs);
            }

            unset($dirs);

            $offset = 0;
            while (($files = $sourceModel->exportFiles($offset, 1)) !== false) {
                $flagData['timeout_reached'] = false;
                if (!$hasErrors) {
                    $hasErrors = $this->_synchronizeHasErrors($sourceModel, $destinationModel);
                    if ($hasErrors) {
                        $flagData['has_errors'] = true;
                    }
                }

                $flag->setFlagData($flagData)
                    ->save();

                $destinationModel->importFiles($files);
                $offset += count($files);
            }

            unset($files);
        }

        return $this;
    }

    /**
     * Check whether two storage models hold the same media storage
     *
     * Database storages are compared by the database their connections reach, not by connection name:
     * a connection name without its own configuration falls back to the default connection, and two
     * configured connections can point at the same database.
     */
    protected function _isSameStorage(Mage_Core_Model_Abstract $sourceModel, Mage_Core_Model_Abstract $destinationModel): bool
    {
        if ($sourceModel instanceof Mage_Core_Model_File_Storage_File) {
            return $destinationModel instanceof Mage_Core_Model_File_Storage_File;
        }

        if (!$sourceModel instanceof Mage_Core_Model_File_Storage_Database
            || !$destinationModel instanceof Mage_Core_Model_File_Storage_Database
        ) {
            return false;
        }

        $sourceAdapter = $sourceModel->getResource()->getReadConnection();
        $destinationAdapter = $destinationModel->getResource()->getReadConnection();
        if ($sourceAdapter === $destinationAdapter) {
            return true;
        }

        // a connection that cannot be told apart from the source is treated as the source
        if (!$sourceAdapter instanceof Zend_Db_Adapter_Abstract || !$destinationAdapter instanceof Zend_Db_Adapter_Abstract) {
            return true;
        }

        if ($this->_getConnectionTarget($sourceAdapter) === $this->_getConnectionTarget($destinationAdapter)) {
            return true;
        }

        $serverQuery = 'SELECT @@hostname AS server_host, @@port AS server_port, DATABASE() AS database_name';

        return $sourceAdapter->fetchRow($serverQuery) === $destinationAdapter->fetchRow($serverQuery);
    }

    /**
     * Return the server and database a connection is configured for
     *
     * @return array<string, string>
     */
    protected function _getConnectionTarget(Zend_Db_Adapter_Abstract $adapter): array
    {
        $config = $adapter->getConfig();

        return [
            'host'          => strtolower((string) ($config['host'] ?? '')),
            'port'          => (string) ($config['port'] ?? ''),
            'unix_socket'   => (string) ($config['unix_socket'] ?? ''),
            'dbname'        => (string) ($config['dbname'] ?? ''),
        ];
    }

    /**
     * Return current media directory, allowed resources for get.php script, etc.
     *
     * @return array<string, mixed>
     */
    public static function getScriptConfig()
    {
        $config = [];
        $config['media_directory'] = Mage::getBaseDir('media');

        $loadedModules = (array) Mage::app()->getConfig()->getNode(self::XML_PATH_MEDIA_LOADED_MODULES);
        foreach ($loadedModules as $loadedModule) {
            $config['loaded_modules'][] = $loadedModule->getName();
        }

        $config['allowed_resources'] = [];
        $allowedResources = (array) Mage::app()->getConfig()->getNode(self::XML_PATH_MEDIA_RESOURCE_WHITELIST);
        foreach ($allowedResources as $allowedResource) {
            $config['allowed_resources'][] = (string) $allowedResource;
        }

        $config['update_time'] = Mage::getStoreConfig(self::XML_PATH_MEDIA_UPDATE_TIME);
        $config['use_database'] = Mage::helper('core/file_storage_database')->checkDbUsage();

        return $config;
    }

    /**
     * Return the path of a get.php request relative to the media directory
     *
     * Empty and "." segments are dropped and "\" counts as a separator, so the result names the file that the
     * request reaches. Returns null when the path is not below the media directory or contains "..".
     *
     * @param string $pathInfo       request path relative to the Magento root, e.g. "media/catalog/a.jpg"
     * @param string $mediaDirectory media directory relative to the Magento root, e.g. "media"
     */
    public static function getScriptResourcePath(string $pathInfo, string $mediaDirectory): ?string
    {
        $pathSegments = self::_splitScriptPath($pathInfo);
        $mediaSegments = self::_splitScriptPath($mediaDirectory);
        if ($pathSegments === null || $mediaSegments === null || $mediaSegments === []
            || count($pathSegments) <= count($mediaSegments)
        ) {
            return null;
        }

        foreach ($mediaSegments as $index => $mediaSegment) {
            if (strcasecmp($pathSegments[$index], $mediaSegment) !== 0) {
                return null;
            }
        }

        return implode('/', array_slice($pathSegments, count($mediaSegments)));
    }

    /**
     * Check whether get.php may serve a file, by its path relative to the media directory
     *
     * An allowed_resources entry matches whole path segments, ignoring case: "catalog" allows "catalog/a.jpg"
     * but not "catalogfoo/a.jpg". Empty entries allow nothing. Files under the directories in
     * SCRIPT_DENIED_RESOURCES are never allowed.
     *
     * @param string       $resource         path relative to the media directory, see getScriptResourcePath()
     * @param array<mixed> $allowedResources allowed_resources entries
     */
    public static function isScriptResourceAllowed(string $resource, array $allowedResources): bool
    {
        $segments = self::_splitScriptPath($resource);
        if ($segments === null || $segments === []) {
            return false;
        }

        foreach (self::SCRIPT_DENIED_RESOURCES as $deniedResource) {
            if (strcasecmp($segments[0], $deniedResource) === 0) {
                return false;
            }
        }

        $resource = strtolower(implode('/', $segments)) . '/';
        foreach ($allowedResources as $allowedResource) {
            if (!is_string($allowedResource)) {
                continue;
            }

            $allowedSegments = self::_splitScriptPath($allowedResource);
            if ($allowedSegments === null) {
                continue;
            }

            if ($allowedSegments === []) {
                continue;
            }

            if (str_starts_with($resource, strtolower(implode('/', $allowedSegments)) . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Split a path on "/" and "\", dropping empty and "." segments
     *
     * @return null|list<string> null when a segment is ".."
     */
    protected static function _splitScriptPath(string $path): ?array
    {
        $segments = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $segment) {
            if ($segment === '..') {
                return null;
            }

            if ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return $segments;
    }
}
