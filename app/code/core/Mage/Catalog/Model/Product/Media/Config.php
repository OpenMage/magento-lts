<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Catalog product media config
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Product_Media_Config implements Mage_Media_Model_Image_Config_Interface
{
    /**
     * Filesystem directory path of product images
     * relatively to media folder
     *
     * @return string
     */
    public function getBaseMediaPathAddition()
    {
        return 'catalog' . DS . 'product';
    }

    /**
     * Web-based directory path of product images
     * relatively to media folder
     *
     * @return string
     */
    public function getBaseMediaUrlAddition()
    {
        return 'catalog/product';
    }

    /**
     * Filesystem directory path of temporary product images
     * relatively to media folder
     *
     * @return string
     */
    public function getBaseTmpMediaPathAddition()
    {
        return 'tmp' . DS . $this->getBaseMediaPathAddition();
    }

    /**
     * Web-based directory path of temporary product images
     * relatively to media folder
     *
     * @return string
     */
    public function getBaseTmpMediaUrlAddition()
    {
        return 'tmp/' . $this->getBaseMediaUrlAddition();
    }

    /**
     * @return string
     */
    public function getBaseMediaPath()
    {
        return Mage::getBaseDir('media') . DS . 'catalog' . DS . 'product';
    }

    /**
     * @return string
     */
    public function getBaseMediaUrl()
    {
        return Mage::getBaseUrl('media') . 'catalog/product';
    }

    /**
     * @return string
     */
    public function getBaseTmpMediaPath()
    {
        return Mage::getBaseDir('media') . DS . $this->getBaseTmpMediaPathAddition();
    }

    /**
     * @return string
     */
    public function getBaseTmpMediaUrl()
    {
        return Mage::getBaseUrl('media') . $this->getBaseTmpMediaUrlAddition();
    }

    /**
     * @param  string $file
     * @return string
     */
    public function getMediaUrl($file)
    {
        $file = $this->_prepareFileForUrl($file);

        if (str_starts_with($file, '/')) {
            return $this->getBaseMediaUrl() . $file;
        }

        return $this->getBaseMediaUrl() . '/' . $file;
    }

    /**
     * @param  string $file
     * @return string
     */
    public function getMediaPath($file)
    {
        $file = $this->_prepareFileForPath($file);

        if (substr($file, 0, 1) == DS) {
            return $this->getBaseMediaPath() . DS . substr($file, 1);
        }

        return $this->getBaseMediaPath() . DS . $file;
    }

    /**
     * @param  string $file
     * @return string
     */
    public function getTmpMediaUrl($file)
    {
        $file = $this->_prepareFileForUrl($file);

        if (str_starts_with($file, '/')) {
            $file = substr($file, 1);
        }

        return $this->getBaseTmpMediaUrl() . '/' . $file;
    }

    /**
     * Part of URL of temporary product images
     * relatively to media folder
     *
     * @param  string $file
     * @return string
     */
    public function getTmpMediaShortUrl($file)
    {
        $file = $this->_prepareFileForUrl($file);

        if (str_starts_with($file, '/')) {
            $file = substr($file, 1);
        }

        return $this->getBaseTmpMediaUrlAddition() . '/' . $file;
    }

    /**
     * Part of URL of product images relatively to media folder
     *
     * @param  string $file
     * @return string
     */
    public function getMediaShortUrl($file)
    {
        $file = $this->_prepareFileForUrl($file);

        if (str_starts_with($file, '/')) {
            $file = substr($file, 1);
        }

        return $this->getBaseMediaUrlAddition() . '/' . $file;
    }

    /**
     * @param  string $file
     * @return string
     */
    public function getTmpMediaPath($file)
    {
        $file = $this->_prepareFileForPath($file);

        if (substr($file, 0, 1) == DS) {
            return $this->getBaseTmpMediaPath() . DS . substr($file, 1);
        }

        return $this->getBaseTmpMediaPath() . DS . $file;
    }

    /**
     * Check that a stored image value can be joined onto a media directory without leaving it
     *
     * Product image attributes, gallery rows and placeholder settings hold a path relative
     * to the product media directory, such as "/c/a/file.jpg". The value is appended to that
     * directory and to the image cache directory, so it must not contain a NUL byte or a
     * parent directory segment (with either slash).
     *
     * @param mixed $file
     */
    public function isValidFile($file): bool
    {
        return is_string($file)
            && $file !== ''
            && !str_contains($file, chr(0))
            && preg_match('#(^|[\\\\/])\.\.($|[\\\\/])#', $file) !== 1;
    }

    /**
     * Check that a path lies inside a directory, either as written or once symlinks are resolved
     *
     * As written, "." segments and repeated separators are ignored and a ".." segment never
     * counts as inside. Resolved, both paths must exist. Accepting either keeps a symlink that
     * the merchant placed inside the directory (a subdirectory or file on other storage)
     * working, as Varien_Io_File does for its working directory. Callers refuse NUL bytes and
     * ".." segments with isValidFile() first; that syntax check is the boundary.
     */
    public function isPathInsideDirectory(string $path, string $directory): bool
    {
        $writtenPath = $this->_normalizePath($path);
        $writtenDirectory = $this->_normalizePath($directory);
        if ($writtenPath !== null && $writtenDirectory !== null
            && $this->_isPathBelow($writtenPath, $writtenDirectory)
        ) {
            return true;
        }

        $realPath = realpath($path);
        $realDirectory = realpath($directory);

        return $realPath !== false && $realDirectory !== false && $this->_isPathBelow($realPath, $realDirectory);
    }

    /**
     * Check that a path lies below a directory, on a separator boundary
     */
    protected function _isPathBelow(string $path, string $directory): bool
    {
        return str_starts_with($path, rtrim($directory, '\\/') . DIRECTORY_SEPARATOR);
    }

    /**
     * Collapse repeated separators and "." segments without touching the file system
     *
     * Returns null for a path with a ".." segment, whose place cannot be known without resolving it.
     */
    protected function _normalizePath(string $path): ?string
    {
        $segments = [];
        $parts = preg_split('#[\\\\/]+#', $path);
        foreach ($parts === false ? [] : $parts as $segment) {
            if ($segment === '') {
                continue;
            }

            if ($segment === '.') {
                continue;
            }

            if ($segment === '..') {
                return null;
            }

            $segments[] = $segment;
        }

        $prefix = preg_match('#^[\\\\/]#', $path) === 1 ? DIRECTORY_SEPARATOR : '';

        return $prefix . implode(DIRECTORY_SEPARATOR, $segments);
    }

    /**
     * @param  string $file
     * @return string
     */
    protected function _prepareFileForUrl($file)
    {
        return str_replace(DS, '/', $file);
    }

    /**
     * @param  string $file
     * @return string
     */
    protected function _prepareFileForPath($file)
    {
        return str_replace('/', DS, $file);
    }
}
