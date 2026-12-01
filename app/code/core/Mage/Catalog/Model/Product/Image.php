<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Catalog product link model
 *
 * @package    Mage_Catalog
 *
 * @method $this setImageOpacity(int $value)
 */
class Mage_Catalog_Model_Product_Image extends Mage_Core_Model_Abstract
{
    public const DIMENSIONS_SEPARATOR = 'x';


    /**
     * Always ask to copy images on duplicated product
     *
     * @var int
     */
    public const ON_DUPLICATE_ASK = -1;

    /**
     * Copy images to the new product
     *
     * @var int
     */
    public const ON_DUPLICATE_COPY = 0;


    /**
     * Always ask
     *
     * @var int
     */
    public const ON_DUPLICATE_SKIP = 1;

    /**
     * Requested width for the scaled image
     * @var int
     */
    protected $_width;

    /**
     * Requested height for the scaled image
     * @var int
     */
    protected $_height;

    protected $_quality = 90;

    /**
     * @var bool
     */
    protected $_keepAspectRatio  = true;

    protected $_keepFrame        = true;

    /**
     * If set to true and image format supports transparency (e.g. PNG),
     * transparency will be kept in scaled images. Otherwise transparent areas will be changed to $_backgroundColor
     * @var bool
     */
    protected $_keepTransparency = true;

    /**
     *  If true, images will not be scaled up (when original image is smaller then requested size)
     * @var bool
     */
    protected $_constrainOnly    = false;

    /**
     * Array with RGB values for background color e.g. [255, 255, 255]
     * used e.g. when filling transparent color in scaled images
     *
     * @var array
     */
    protected $_backgroundColor  = [255, 255, 255];

    protected $_backgroundColorStr = 'ffffff';

    /**
     * Absolute path to and original (full resolution) image
     * @var string
     */
    protected $_baseFile;

    protected $_isBaseFilePlaceholder;

    /**
     * @var string Absolute path to scaled/transformed image
     */
    protected $_newFile;

    /**
     * @var Varien_Image
     */
    protected $_processor;

    /**
     * @var string e.g. "small_image"
     */
    protected $_destinationSubdir;

    protected $_angle;

    protected $_watermarkFile;

    protected $_watermarkPosition;

    protected $_watermarkWidth;

    protected $_watermarkHeigth;

    protected $_watermarkImageOpacity = 70;

    /**
     * @var string directory
     */
    protected static $_baseMediaPath;

    /**
     * @param  null|int $width
     * @return $this
     */
    public function setWidth($width)
    {
        $this->_width = $width;
        return $this;
    }

    /**
     * @return null|int
     */
    public function getWidth()
    {
        return $this->_width;
    }

    /**
     * @param  null|int $height
     * @return $this
     */
    public function setHeight($height)
    {
        $this->_height = $height;
        return $this;
    }

    /**
     * @return null|int
     */
    public function getHeight()
    {
        return $this->_height;
    }

    /**
     * Set image quality, values in percentage from 0 to 100
     *
     * @param  int   $quality
     * @return $this
     */
    public function setQuality($quality)
    {
        $this->_quality = $quality;
        return $this;
    }

    /**
     * Get image quality
     *
     * @return int
     */
    public function getQuality()
    {
        return $this->_quality;
    }

    /**
     * @param  bool  $keep
     * @return $this
     */
    public function setKeepAspectRatio($keep)
    {
        $this->_keepAspectRatio = (bool) $keep;
        return $this;
    }

    /**
     * @param  bool  $keep
     * @return $this
     */
    public function setKeepFrame($keep)
    {
        $this->_keepFrame = (bool) $keep;
        return $this;
    }

    /**
     * @param  bool  $keep
     * @return $this
     */
    public function setKeepTransparency($keep)
    {
        $this->_keepTransparency = (bool) $keep;
        return $this;
    }

    /**
     * @param  bool  $flag
     * @return $this
     */
    public function setConstrainOnly($flag)
    {
        $this->_constrainOnly = (bool) $flag;
        return $this;
    }

    /**
     * @return $this
     */
    public function setBackgroundColor(array $rgbArray)
    {
        $this->_backgroundColor = $rgbArray;
        $this->_backgroundColorStr = $this->_rgbToString($rgbArray);
        return $this;
    }

    /**
     * @param  string $size in format WIDTHxHEIGHT, WIDTHx, xHEIGHT or single numeric value
     * @return $this
     */
    public function setSize($size)
    {
        if (is_numeric($size)) {
            $this->setWidth((int) $size)->setHeight((int) $size);
            return $this;
        }

        $width = null;
        $height = null;

        $endsWithSeparator = false;
        $startsWithSeparator = false;

        $hasDimensions = str_contains($size, self::DIMENSIONS_SEPARATOR);

        if ($hasDimensions) {
            $endsWithSeparator = str_ends_with($size, self::DIMENSIONS_SEPARATOR);
            $startsWithSeparator = str_starts_with($size, self::DIMENSIONS_SEPARATOR);
        }

        if ($startsWithSeparator && !$endsWithSeparator) {
            $dimension = substr($size, 1);
            $height = $dimension ? (int) $dimension : null;
        }

        if ($endsWithSeparator && !$startsWithSeparator) {
            $dimension = substr($size, 0, -1);
            $width = $dimension ? (int) $dimension : null;
        }

        // determine width and height from string
        if ($hasDimensions && (!$endsWithSeparator && !$startsWithSeparator)) {
            [$width, $height] = array_map(
                static function ($value) {
                    return $value === '' ? null : (int) $value;
                },
                explode(self::DIMENSIONS_SEPARATOR, strtolower($size), 2),
            );
        }

        // set sizes
        $this->setWidth($width)->setHeight($height);

        return $this;
    }

    /**
     * @param  null|string $file
     * @return bool
     * @deprecated
     */
    protected function _checkMemory($file = null)
    {
        if ($this->_getMemoryLimit() > ($this->_getMemoryUsage() + $this->_getNeedMemoryForFile($file))) {
            return true;
        }

        return $this->_getMemoryLimit() == -1;
    }

    /**
     * @return int
     * @deprecated
     */
    protected function _getMemoryLimit()
    {
        $memoryLimit = trim(strtoupper(ini_get('memory_limit')));

        if (!isset($memoryLimit[0])) {
            $memoryLimit = '128M';
        }

        return ini_parse_quantity($memoryLimit);
    }

    /**
     * @return int
     * @deprecated
     */
    protected function _getMemoryUsage()
    {
        if (function_exists('memory_get_usage')) {
            return memory_get_usage();
        }

        return 0;
    }

    /**
     * @param  string    $file
     * @return float|int
     * @deprecated
     */
    protected function _getNeedMemoryForFile($file = null)
    {
        $file ??= $this->getBaseFile();
        if (!$file) {
            return 0;
        }

        if (!file_exists($file) || !is_file($file)) {
            return 0;
        }

        $imageInfo = getimagesize($file);

        if ($imageInfo === false) {
            return 0;
        }

        if (!isset($imageInfo['channels'])) {
            // if there is no info about this parameter lets set it for maximum
            $imageInfo['channels'] = 4;
        }

        if (!isset($imageInfo['bits'])) {
            // if there is no info about this parameter lets set it for maximum
            $imageInfo['bits'] = 8;
        }

        return round(($imageInfo[0] * $imageInfo[1] * $imageInfo['bits'] * $imageInfo['channels'] / 8 + 2 ** 16) * 1.65);
    }

    /**
     * Convert array of 3 items (decimal r, g, b) to string of their hex values
     *
     * @param  array  $rgbArray
     * @return string
     */
    protected function _rgbToString($rgbArray)
    {
        $result = [];
        foreach ($rgbArray as $value) {
            $result[] = $value === null ? 'null' : sprintf('%02s', dechex($value));
        }

        return implode('', $result);
    }

    /**
     * Set filenames for base file and new file
     *
     * @param  string    $file
     * @return $this
     * @throws Exception
     */
    public function setBaseFile($file)
    {
        $this->_isBaseFilePlaceholder = false;

        if (($file) && (!str_starts_with($file, '/'))) {
            $file = '/' . $file;
        }

        if (empty(self::$_baseMediaPath)) {
            self::$_baseMediaPath = Mage::getSingleton('catalog/product_media_config')->getBaseMediaPath();
        }

        $baseDir = self::$_baseMediaPath;

        if ($file == '/no_selection') {
            $file = null;
        }

        if ($file && !$this->_isBaseFileAllowed($baseDir, $file)) {
            $file = null;
        }

        if (!$file) {
            // check if placeholder defined in config
            $isConfigPlaceholder = Mage::getStoreConfig("catalog/placeholder/{$this->getDestinationSubdir()}_placeholder");
            $configPlaceholder   = '/placeholder/' . $isConfigPlaceholder;
            if ($isConfigPlaceholder && $this->_isBaseFileAllowed($baseDir, $configPlaceholder)) {
                $file = $configPlaceholder;
            } else {
                // replace file with skin or default skin placeholder
                $skinBaseDir     = Mage::getDesign()->getSkinBaseDir();
                $skinPlaceholder = "/images/catalog/product/placeholder/{$this->getDestinationSubdir()}.jpg";
                $file = $skinPlaceholder;
                if (file_exists($skinBaseDir . $file)) {
                    $baseDir = $skinBaseDir;
                } else {
                    $baseDir = Mage::getDesign()->getSkinBaseDir(['_theme' => 'default']);
                    if (!file_exists($baseDir . $file)) {
                        $baseDir = Mage::getDesign()->getSkinBaseDir(['_theme' => 'default', '_package' => 'base']);
                    }
                }
            }

            $this->_isBaseFilePlaceholder = true;
        }

        $baseFile = $baseDir . $file;

        // The cache file is the destination subdirectory and the file appended to the cache directory
        if (!file_exists($baseFile)
            || !Mage::getSingleton('catalog/product_media_config')->isValidFile('/' . $this->getDestinationSubdir() . $file)
        ) {
            throw new Exception(Mage::helper('catalog')->__('Image file was not found.'));
        }

        $this->_baseFile = $baseFile;

        // build new filename (most important params)
        $path = [
            self::$_baseMediaPath,
            'cache',
            Mage::app()->getStore()->getId(),
            $path[] = $this->getDestinationSubdir(),
        ];
        if ((!empty($this->_width)) || (!empty($this->_height))) {
            $path[] = "{$this->_width}x{$this->_height}";
        }

        // add misc params as a hash
        $miscParams = [
            ($this->_keepAspectRatio ? '' : 'non') . 'proportional',
            ($this->_keepFrame ? '' : 'no') . 'frame',
            ($this->_keepTransparency ? '' : 'no') . 'transparency',
            ($this->_constrainOnly ? 'do' : 'not') . 'constrainonly',
            $this->_backgroundColorStr,
            'angle' . $this->_angle,
            'quality' . $this->_quality,
        ];

        // if has watermark add watermark params to hash
        if ($this->getWatermarkFile()) {
            $miscParams[] = $this->getWatermarkFile();
            $miscParams[] = $this->getWatermarkImageOpacity();
            $miscParams[] = $this->getWatermarkPosition();
            $miscParams[] = $this->getWatermarkWidth();
            $miscParams[] = $this->getWatermarkHeigth();
        }

        $path[] = md5(implode('_', $miscParams));

        // append prepared filename
        $this->_newFile = implode('/', $path) . $file; // the $file contains heading slash

        return $this;
    }

    /**
     * @return string
     */
    public function getBaseFile()
    {
        return $this->_baseFile;
    }

    /**
     * @return string
     */
    public function getNewFile()
    {
        return $this->_newFile;
    }

    /**
     * @param  Varien_Image $processor
     * @return $this
     */
    public function setImageProcessor($processor)
    {
        $this->_processor = $processor;
        return $this;
    }

    /**
     * @return Varien_Image
     */
    public function getImageProcessor()
    {
        if (!$this->_processor) {
            $this->_processor = Mage::getModel('varien/image', $this->getBaseFile());
        }

        $this->_processor->keepAspectRatio($this->_keepAspectRatio);
        $this->_processor->keepFrame($this->_keepFrame);
        $this->_processor->keepTransparency($this->_keepTransparency);
        $this->_processor->constrainOnly($this->_constrainOnly);
        $this->_processor->backgroundColor($this->_backgroundColor);
        $this->_processor->quality($this->_quality);
        return $this->_processor;
    }

    /**
     * @return $this
     * @see Varien_Image_Adapter_Abstract
     */
    public function resize()
    {
        if (is_null($this->getWidth()) && is_null($this->getHeight())) {
            return $this;
        }

        $this->getImageProcessor()->resize($this->_width, $this->_height);
        return $this;
    }

    /**
     * @param  int   $angle
     * @return $this
     */
    public function rotate($angle)
    {
        $angle = (int) $angle;
        $this->getImageProcessor()->rotate($angle);
        return $this;
    }

    /**
     * Set angle for rotating
     *
     * This func actually affects only the cache filename.
     *
     * @param  int   $angle
     * @return $this
     */
    public function setAngle($angle)
    {
        $this->_angle = $angle;
        return $this;
    }

    /**
     * Add watermark to image
     * size param in format 100x200
     *
     * @param  string    $file
     * @param  string    $position
     * @param  array     $size
     * @param  int       $width
     * @param  int       $heigth
     * @param  int       $imageOpacity
     * @return $this
     * @throws Exception
     */
    public function setWatermark($file, $position = null, $size = null, $width = null, $heigth = null, $imageOpacity = null)
    {
        if ($this->_isBaseFilePlaceholder) {
            return $this;
        }

        if ($file) {
            $this->setWatermarkFile($file);
        } else {
            return $this;
        }

        if ($position) {
            $this->setWatermarkPosition($position);
        }

        if ($size) {
            $this->setWatermarkSize($size);
        }

        if ($width) {
            $this->setWatermarkWidth($width);
        }

        if ($heigth) {
            $this->setWatermarkHeigth($heigth);
        }

        if ($imageOpacity) {
            $this->setImageOpacity($imageOpacity);
        }

        $filePath = $this->_getWatermarkFilePath();

        if ($filePath) {
            $this->getImageProcessor()
                ->setWatermarkPosition($this->getWatermarkPosition())
                ->setWatermarkImageOpacity($this->getWatermarkImageOpacity())
                ->setWatermarkWidth($this->getWatermarkWidth())
                ->setWatermarkHeigth($this->getWatermarkHeigth())
                ->watermark($filePath);
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function saveFile()
    {
        $filename = $this->getNewFile();
        $this->getImageProcessor()->save($filename);
        Mage::helper('core/file_storage_database')->saveFile($filename);
        return $this;
    }

    /**
     * @return string
     */
    public function getUrl()
    {
        $baseDir = Mage::getBaseDir('media');
        $path = str_replace($baseDir . DS, '', $this->_newFile);
        return Mage::getBaseUrl('media') . str_replace(DS, '/', $path);
    }

    public function push()
    {
        $this->getImageProcessor()->display();
    }

    /**
     * @param  string $dir
     * @return $this
     */
    public function setDestinationSubdir($dir)
    {
        $this->_destinationSubdir = $dir;
        return $this;
    }

    /**
     * @return string
     */
    public function getDestinationSubdir()
    {
        return $this->_destinationSubdir;
    }

    /**
     * @return bool
     */
    public function isCached()
    {
        return $this->_fileExists($this->_newFile);
    }

    /**
     * Set watermark file name
     *
     * @param  string $file
     * @return $this
     */
    public function setWatermarkFile($file)
    {
        $this->_watermarkFile = $file;
        return $this;
    }

    /**
     * Get watermark file name
     *
     * @return string
     */
    public function getWatermarkFile()
    {
        return $this->_watermarkFile;
    }

    /**
     * Get relative watermark file path
     * or false if file not found
     *
     * @return bool|string
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    protected function _getWatermarkFilePath()
    {
        $filePath = false;

        if (!$file = $this->getWatermarkFile()) {
            return $filePath;
        }

        if (!Mage::getSingleton('catalog/product_media_config')->isValidFile($file)) {
            return $filePath;
        }

        $baseDir = Mage::getSingleton('catalog/product_media_config')->getBaseMediaPath();

        if ($this->_fileExists($baseDir . '/watermark/stores/' . Mage::app()->getStore()->getId() . $file)) {
            $filePath = $baseDir . '/watermark/stores/' . Mage::app()->getStore()->getId() . $file;
        } elseif ($this->_fileExists($baseDir . '/watermark/websites/' . Mage::app()->getWebsite()->getId() . $file)) {
            $filePath = $baseDir . '/watermark/websites/' . Mage::app()->getWebsite()->getId() . $file;
        } elseif ($this->_fileExists($baseDir . '/watermark/default/' . $file)) {
            $filePath = $baseDir . '/watermark/default/' . $file;
        } elseif ($this->_fileExists($baseDir . '/watermark/' . $file)) {
            $filePath = $baseDir . '/watermark/' . $file;
        } else {
            $baseDir = Mage::getDesign()->getSkinBaseDir();
            if ($this->_fileExists($baseDir . $file)) {
                $filePath = $baseDir . $file;
            }
        }

        return $filePath;
    }

    /**
     * Set watermark position
     *
     * @param  string $position
     * @return $this
     */
    public function setWatermarkPosition($position)
    {
        $this->_watermarkPosition = $position;
        return $this;
    }

    /**
     * Get watermark position
     *
     * @return string
     */
    public function getWatermarkPosition()
    {
        return $this->_watermarkPosition;
    }

    /**
     * Set watermark image opacity
     *
     * @param  int   $imageOpacity
     * @return $this
     */
    public function setWatermarkImageOpacity($imageOpacity)
    {
        $this->_watermarkImageOpacity = $imageOpacity;
        return $this;
    }

    /**
     * Get watermark image opacity
     *
     * @return int
     */
    public function getWatermarkImageOpacity()
    {
        return $this->_watermarkImageOpacity;
    }

    /**
     * Set watermark size
     *
     * @param  array $size
     * @return $this
     */
    public function setWatermarkSize($size)
    {
        if (is_array($size)) {
            $this->setWatermarkWidth($size['width'])
                ->setWatermarkHeigth($size['heigth']);
        }

        return $this;
    }

    /**
     * Set watermark width
     *
     * @param  int   $width
     * @return $this
     */
    public function setWatermarkWidth($width)
    {
        $this->_watermarkWidth = $width;
        return $this;
    }

    /**
     * Get watermark width
     *
     * @return int
     */
    public function getWatermarkWidth()
    {
        return $this->_watermarkWidth;
    }

    /**
     * Set watermark height
     *
     * @param  int   $heigth
     * @return $this
     */
    public function setWatermarkHeigth($heigth)
    {
        $this->_watermarkHeigth = $heigth;
        return $this;
    }

    /**
     * Get watermark height
     *
     * @return string
     */
    public function getWatermarkHeigth()
    {
        return $this->_watermarkHeigth;
    }

    public function clearCache()
    {
        $directory = Mage::getBaseDir('media') . DS . 'catalog' . DS . 'product' . DS . 'cache' . DS;
        $ioFile = new Varien_Io_File();
        $ioFile->rmdir($directory, true);

        Mage::helper('core/file_storage_database')->deleteFolder($directory);
    }

    /**
     * Check that an image value names an existing file inside the product media directory
     *
     * The value is stored on the product (image, small_image, thumbnail and other media image
     * attributes) or in the placeholder setting. A value with a NUL byte or a parent directory
     * segment is treated as a missing file, so the placeholder is used and nothing outside the
     * directory is read or copied into the image cache. A symlink the merchant placed inside the
     * directory still works.
     *
     * @param string $baseDir product media directory
     * @param string $file    value with a leading slash
     */
    protected function _isBaseFileAllowed($baseDir, $file): bool
    {
        $config = Mage::getSingleton('catalog/product_media_config');

        return $config->isValidFile($file)
            && $this->_fileExists($baseDir . $file)
            && $config->isPathInsideDirectory($baseDir . $file, $baseDir);
    }

    /**
     * First check this file on FS
     * If it doesn't exist - try to download it from DB
     *
     * @param  string $filename
     * @return bool
     */
    protected function _fileExists($filename)
    {
        if (file_exists($filename)) {
            return true;
        }

        return Mage::helper('core/file_storage_database')->saveFileToFilesystem($filename);
    }
}
