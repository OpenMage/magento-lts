<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage
 */

use Carbon\Carbon;

$start = microtime(true);
/**
 * Error reporting
 */
ini_set('display_errors', '0');

$ds = DIRECTORY_SEPARATOR;
$ps = PATH_SEPARATOR;
$bp = __DIR__;

require $bp . '/app/bootstrap.php';

/**
 * Set include path
 */
$paths = [];
$paths[] = $bp . $ds . 'app' . $ds . 'code' . $ds . 'local';
$paths[] = $bp . $ds . 'app' . $ds . 'code' . $ds . 'community';
$paths[] = $bp . $ds . 'app' . $ds . 'code' . $ds . 'core';
$paths[] = $bp . $ds . 'lib';

$appPath = implode($ps, $paths);
set_include_path($appPath . $ps . get_include_path());
include_once 'Mage/Core/functions.php';
include_once 'Varien/Autoload.php';

Varien_Autoload::register();

/** AUTOLOADER PATCH **/
$autoloaderPath = getenv('COMPOSER_VENDOR_PATH');
if (!$autoloaderPath) {
    $autoloaderPath = dirname($bp) . $ds . 'vendor';
    if (!is_dir($autoloaderPath)) {
        $autoloaderPath = $bp . $ds . 'vendor';
    }
}

require_once $autoloaderPath . $ds . 'autoload.php';
/** AUTOLOADER PATCH **/

$varDirectory = $bp . $ds . Mage_Core_Model_Config_Options::VAR_DIRECTORY;
$configCacheFile = $varDirectory . $ds . 'resource_config.json';
$mediaDirectory = null;
$allowedResources = [];
$useDatabase = false;

if (file_exists($configCacheFile) && is_readable($configCacheFile)) {
    $config = json_decode(file_get_contents($configCacheFile), true);

    //checking update time
    if (filemtime($configCacheFile) + $config['update_time'] > Carbon::now()->getTimestamp()) {
        $mediaDirectory = trim(str_replace($bp . $ds, '', $config['media_directory']), $ds);
        $allowedResources = array_merge($allowedResources, (array) ($config['allowed_resources'] ?? []));
        $useDatabase = ($config['use_database'] ?? false) === true;
    }
}

$request = new Zend_Controller_Request_Http();
$pathInfo = str_replace('..', '', ltrim($request->getPathInfo(), '/'));
$filePath = '';
$relativeFilename = '';

if ($mediaDirectory) {
    $relativeFilename = getRelativeFilename($pathInfo, $mediaDirectory);
    $filePath = getMediaFilePath($bp, $mediaDirectory, $relativeFilename);
    if (is_dir($filePath)) {
        sendNotFoundPage();
    }

    checkResource($relativeFilename, $allowedResources);

    // Serve a file restored earlier only while database storage is in use. Otherwise (or with a cache written
    // before use_database existed) the full check below runs, and returns 404 when database storage is off.
    if ($useDatabase) {
        sendFile($filePath);
    }
}

$mageFilename = 'app/Mage.php';
if (!file_exists($mageFilename)) {
    echo $mageFilename . ' was not found';
}

require_once $mageFilename;

umask(0);

/* Store or website code */
$mageRunCode = $_SERVER['MAGE_RUN_CODE'] ?? '';

/* Run store or run website */
$mageRunType = $_SERVER['MAGE_RUN_TYPE'] ?? 'store';

if (empty($mediaDirectory)) {
    Mage::init($mageRunCode, $mageRunType);
} else {
    Mage::init(
        $mageRunCode,
        $mageRunType,
        ['cache' => ['disallow_save' => true]],
        $config['loaded_modules'] ?? ['Mage_Core'],
    );
}

if (!$mediaDirectory) {
    $config = Mage_Core_Model_File_Storage::getScriptConfig();
    $mediaDirectory = str_replace($bp . $ds, '', $config['media_directory']);
    $allowedResources = array_merge($allowedResources, $config['allowed_resources']);

    $resource = fopen($configCacheFile, 'w');
    if (flock($resource, LOCK_EX | LOCK_NB)) {
        ftruncate($resource, 0);
        fwrite($resource, json_encode($config));
    }

    flock($resource, LOCK_UN);
    fclose($resource);

    $relativeFilename = getRelativeFilename($pathInfo, $mediaDirectory);
    $filePath = getMediaFilePath($bp, $mediaDirectory, $relativeFilename);
    checkResource($relativeFilename, $allowedResources);
}

if (substr_count($relativeFilename, '/') > 10) {
    sendNotFoundPage();
}

// Nothing to do if DB storage is disabled
if (!Mage::helper('core/file_storage_database')->checkDbUsage()) {
    sendNotFoundPage();
}

$localStorage = Mage::getModel('core/file_storage_file');
$remoteStorage = Mage::getModel('core/file_storage_database');
try {
    if ($localStorage->lockCreateFile($relativeFilename)) {
        try {
            $remoteStorage->loadByFilename($relativeFilename);
        } catch (Exception $exception) {
            Mage::logException($exception);
        }

        if ($remoteStorage->getId()) {
            $localStorage->saveFile($remoteStorage, false);
        } else {
            $localStorage->removeLockedFile($relativeFilename);
        }
    }

    sendFile($filePath);
} catch (Exception $exception) {
    Mage::logException($exception);
}

sendNotFoundPage();

/**
 * Send 404
 */
function sendNotFoundPage(): never
{
    header('HTTP/1.0 404 Not Found');
    exit;
}

/**
 * Return the requested path relative to the media directory, or send 404 when it is not below it
 */
function getRelativeFilename(string $pathInfo, string $mediaDirectory): string
{
    $relativeFilename = Mage_Core_Model_File_Storage::getScriptResourcePath($pathInfo, $mediaDirectory);
    if ($relativeFilename === null) {
        sendNotFoundPage();
    }

    return $relativeFilename;
}

/**
 * Return the absolute path of a file in the media directory
 */
function getMediaFilePath(string $bp, string $mediaDirectory, string $relativeFilename): string
{
    $ds = DIRECTORY_SEPARATOR;
    return rtrim($bp, $ds) . $ds . trim($mediaDirectory, '/\\') . $ds . str_replace('/', $ds, $relativeFilename);
}

/**
 * Check resource by whitelist
 *
 * Files under private media directories (custom options, customer, customer address, downloadable, import) are
 * never served.
 *
 * @param string $resource
 * @see Mage_Core_Model_File_Storage::isScriptResourceAllowed()
 */
function checkResource($resource, array $allowedResources): void
{
    if (!Mage_Core_Model_File_Storage::isScriptResourceAllowed((string) $resource, $allowedResources)) {
        sendNotFoundPage();
    }
}

/**
 * Send file to browser
 *
 * @param string $file
 */
function sendFile($file): void
{
    if (is_readable($file) && filesize($file) > 0) {
        $transfer = new Varien_File_Transfer_Adapter_Http();
        $transfer->send($file);
        exit;
    }
}
