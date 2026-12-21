<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ImportExport
 */

/**
 * Import entity product model
 *
 * @package    Mage_ImportExport
 */
class Mage_ImportExport_Model_Import_Uploader extends Mage_Core_Model_File_Uploader
{
    protected $_tmpDir  = '';

    protected $_destDir = '';

    protected $_allowedMimeTypes = [
        'webp' => 'image/webp',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'png' => 'image/png',
    ];

    public const DEFAULT_FILE_TYPE = 'application/octet-stream';

    /**
     * Mage_ImportExport_Model_Import_Uploader constructor.
     * @param null|string $filePath
     */
    public function __construct($filePath = null)
    {
        if (!is_null($filePath)) {
            $this->_setUploadFile($filePath);
        }
    }

    /**
     * Initiate uploader defoult settings
     */
    public function init()
    {
        $this->setAllowRenameFiles(true);
        $this->setAllowCreateFolders(true);
        $this->setFilesDispersion(true);
        $this->setAllowedExtensions(array_keys($this->_allowedMimeTypes));
        $this->addValidateCallback(
            'catalog_product_image',
            Mage::helper('catalog/image'),
            'validateUploadFile',
        );
        $this->addValidateCallback(
            Mage_Core_Model_File_Validator_Image::NAME,
            Mage::getModel('core/file_validator_image'),
            'validate',
        );
        $this->_uploadType = self::SINGLE_STYLE;
    }

    /**
     * Proceed moving a file from TMP to destination folder
     *
     * @param  string    $fileName
     * @return array
     * @throws Exception
     */
    public function move($fileName)
    {
        if (!$this->_isAllowedTmpFile($fileName)) {
            Mage::throwException(
                Mage::helper('importexport')->__('File "%s" was not found in the import directory.', $fileName),
            );
        }

        $filePath = realpath($this->getTmpDir() . DS . $fileName);
        $this->_setUploadFile($filePath);
        $result = $this->save($this->getDestDir());
        $result['name'] = self::getCorrectFileName($result['name']);
        return $result;
    }

    /**
     * Check that a file name from the import file names a file inside the import directory
     *
     * The name is joined onto the import directory, so a NUL byte or a parent directory segment
     * (with either slash) is refused, and the result must be an existing file inside the
     * directory as written or once symlinks are resolved. A symlink the merchant placed inside
     * the import directory still works.
     *
     * @param mixed $fileName
     */
    protected function _isAllowedTmpFile($fileName): bool
    {
        $mediaConfig = Mage::getSingleton('catalog/product_media_config');
        if (!$mediaConfig->isValidFile($fileName)) {
            return false;
        }

        $tmpDir = (string) $this->getTmpDir();
        $filePath = $tmpDir . DS . $fileName;

        return $tmpDir !== ''
            && is_file($filePath)
            && $mediaConfig->isPathInsideDirectory($filePath, $tmpDir);
    }

    /**
     * Prepare information about the file for moving
     *
     * @param string $filePath
     */
    protected function _setUploadFile($filePath)
    {
        if (!is_readable($filePath)) {
            Mage::throwException("File '{$filePath}' was not found or has read restriction.");
        }

        $this->_file = $this->_readFileInfo($filePath);

        $this->_validateFile();
    }

    /**
     * Reads file info
     *
     * @param  string                         $filePath
     * @return array<string, bool|int|string>
     */
    protected function _readFileInfo($filePath)
    {
        $fileInfo = pathinfo($filePath);

        return [
            'name' => $fileInfo['basename'],
            'type' => $this->_getMimeTypeByExt($fileInfo['extension']),
            'tmp_name' => $filePath,
            'error' => 0,
            'size' => filesize($filePath),
        ];
    }

    /**
     * Validate uploaded file by type and etc.
     */
    #[Override]
    protected function _validateFile()
    {
        $filePath = $this->_file['tmp_name'];
        $this->_fileExists = is_readable($filePath);

        $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);
        if (!$this->checkAllowedExtension($fileExtension)) {
            throw new Exception('Disallowed file type.');
        }

        //run validate callbacks
        foreach ($this->_validateCallbacks as $params) {
            if (is_object($params['object']) && method_exists($params['object'], $params['method'])) {
                $params['object']->{$params['method']}($filePath);
            }
        }
    }

    /**
     * Returns file MIME type by extension
     *
     * @param  string $ext
     * @return string
     */
    protected function _getMimeTypeByExt($ext)
    {
        if (array_key_exists($ext, $this->_allowedMimeTypes)) {
            return $this->_allowedMimeTypes[$ext];
        }

        return '';
    }

    /**
     * Obtain TMP file path prefix
     *
     * @return string
     */
    public function getTmpDir()
    {
        return $this->_tmpDir;
    }

    /**
     * Set TMP file path prefix
     *
     * @param  string $path
     * @return bool
     */
    public function setTmpDir($path)
    {
        if (is_string($path) && is_readable($path)) {
            $this->_tmpDir = $path;
            return true;
        }

        return false;
    }

    /**
     * Obtain destination file path prefix
     *
     * @return string
     */
    public function getDestDir()
    {
        return $this->_destDir;
    }

    /**
     * Set destination file path prefix
     *
     * @param  string $path
     * @return bool
     */
    public function setDestDir($path)
    {
        if (is_string($path) && is_writable($path)) {
            $this->_destDir = $path;
            return true;
        }

        return false;
    }

    /**
     * Move files from TMP folder into destination folder
     *
     * @param  string $tmpPath
     * @param  string $destPath
     * @return bool
     */
    #[Override]
    protected function _moveFile($tmpPath, $destPath)
    {
        $sourceFile = realpath($tmpPath);
        if ($sourceFile !== false) {
            return copy($sourceFile, $destPath);
        }

        return false;
    }
}
