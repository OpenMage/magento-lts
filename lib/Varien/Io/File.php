<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Varien_Io
 */

use Carbon\Carbon;

/**
 * Filesystem client
 *
 * @package    Varien_Io
 */
class Varien_Io_File extends Varien_Io_Abstract
{
    /**
     * Save initial working directory
     *
     * @var string
     */
    protected $_iwd;

    /**
     * Use virtual current working directory for application integrity
     *
     * @var string
     */
    protected $_cwd;

    /**
     * Used to grep ls() output
     *
     * @const
     */
    public const GREP_FILES = 'files_only';

    /**
     * Used to grep ls() output
     *
     * @const
     */
    public const GREP_DIRS = 'dirs_only';

    /**
     * If this variable is set to TRUE, our library will be able to automatically create
     * non-existent directories.
     *
     * @var bool
     * @access protected
     */
    protected $_allowCreateFolders = false;

    /**
     * Stream open file pointer
     *
     * @var null|resource
     */
    protected $_streamHandler;

    /**
     * Stream mode filename
     *
     * @var string
     */
    protected $_streamFileName;

    /**
     * Stream mode chmod
     *
     * @var int
     */
    protected $_streamChmod;

    /**
     * Lock file
     *
     * @var bool
     */
    protected $_streamLocked = false;

    /**
     * @var Exception
     */
    protected $_streamException;

    /**
     * Delimiter used by streamWriteCsv() when none is passed
     *
     * @var string
     */
    protected $_csvDelimiter = ',';

    /**
     * @var string[]
     */
    public const ALLOWED_IMAGES_EXTENSIONS = ['webp', 'jpg', 'jpeg', 'png', 'gif', 'bmp', 'avif'];

    public function __construct()
    {
        // Initialize shutdown function
        register_shutdown_function([$this, 'destruct']);
    }

    /**
     * stream close on shutdown
     */
    public function destruct()
    {
        if ($this->_streamHandler) {
            $this->streamClose();
        }
    }

    /**
     * Open file in stream mode
     * For set folder for file use open method
     *
     * @param  string $fileName
     * @param  string $mode
     * @return bool
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     * @throws Exception
     */
    public function streamOpen($fileName, $mode = 'w+', $chmod = 0666)
    {
        $writeableMode = preg_match('#^[wax]#i', $mode);
        if ($writeableMode && !is_writable($this->_cwd)) {
            throw new Exception('Permission denied for write to ' . $this->getFilteredPath($this->_cwd));
        }

        if ($this->_cwd) {
            @chdir($this->_cwd);
        }

        $this->_streamHandler = @fopen($fileName, $mode);
        if ($this->_iwd) {
            @chdir($this->_iwd);
        }

        if ($this->_streamHandler === false) {
            throw new Exception('Error write to file ' . $this->getFilteredPath($fileName));
        }

        $this->_streamFileName = $fileName;
        $this->_streamChmod = $chmod;
        return true;
    }

    /**
     * Lock file
     *
     * @return bool
     */
    public function streamLock($exclusive = true)
    {
        if (!$this->_streamHandler) {
            return false;
        }

        $this->_streamLocked = true;
        $lock = $exclusive ? LOCK_EX : LOCK_SH;
        return flock($this->_streamHandler, $lock);
    }

    /**
     * Unlock file
     *
     * @return bool
     */
    public function streamUnlock()
    {
        if (!$this->_streamHandler || !$this->_streamLocked) {
            return false;
        }

        $this->_streamLocked = false;
        return flock($this->_streamHandler, LOCK_UN);
    }

    /**
     * Binary-safe file read
     *
     * @param  int         $length
     * @return bool|string
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function streamRead($length = 1024)
    {
        if (!$this->_streamHandler) {
            return false;
        }

        if (feof($this->_streamHandler)) {
            return false;
        }

        return @fgets($this->_streamHandler, $length);
    }

    /**
     * Gets line from file pointer and parse for CSV fields
     *
     * @return null|array|false
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function streamReadCsv($delimiter = ',', $enclosure = '"')
    {
        if (!$this->_streamHandler) {
            return false;
        }

        return @fgetcsv($this->_streamHandler, 0, $delimiter, $enclosure, '\\');
    }

    /**
     * Binary-safe file write
     *
     * @param  string   $str
     * @return bool|int
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function streamWrite($str)
    {
        if (!$this->_streamHandler) {
            return false;
        }

        return @fwrite($this->_streamHandler, $str);
    }

    /**
     * Format line as CSV and write to file pointer
     *
     * @param  null|string $delimiter defaults to the delimiter set by setCsvDelimiter()
     * @param  string      $enclosure
     * @return bool|int
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function streamWriteCsv(array $row, $delimiter = null, $enclosure = '"')
    {
        if (!$this->_streamHandler) {
            return false;
        }

        return @fputcsv($this->_streamHandler, $row, $delimiter ?? $this->_csvDelimiter, $enclosure, '\\');
    }

    /**
     * Close an open file pointer
     * Set chmod on a file
     *
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function streamClose()
    {
        if (!$this->_streamHandler) {
            return false;
        }

        if ($this->_streamLocked) {
            $this->streamUnlock();
        }

        if ($this->_isValidSource($this->_streamHandler)) {
            @fclose($this->_streamHandler);
        }

        $this->_streamHandler = null;
        $this->chmod($this->_streamFileName, $this->_streamChmod);
        return true;
    }

    /**
     * Retrieve open file statistic
     *
     * @param  null|string                                      $part    the part of statistic
     * @param  int|string                                       $default default value for part
     * @return ($part is null ? array|false : false|int|string)
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function streamStat($part = null, $default = null)
    {
        if (!$this->_streamHandler) {
            return false;
        }

        $stat = @fstat($this->_streamHandler);
        if (!is_null($part)) {
            return $stat[$part] ?? $default;
        }

        return $stat;
    }

    /**
     * Retrieve stream methods exception
     *
     * @return Exception
     */
    public function getStreamException()
    {
        return $this->_streamException;
    }

    /**
     * Open a connection
     *
     * Possible arguments:
     * - path     default current path
     *
     * @return bool
     * @throws Exception
     */
    #[Override]
    public function open(array $args = [])
    {
        if (!empty($args['path']) && $this->_allowCreateFolders) {
            $this->checkAndCreateFolder($args['path']);
        }

        $this->_iwd = getcwd();
        if (!empty($args['path'])) {
            $this->cd($args['path']);
        } elseif (is_string($this->_iwd)) {
            $this->cd($this->_iwd);
        } else {
            return false;
        }
        return true;
    }

    /**
     * Used to set the _allowCreateFolders value
     *
     * @param bool $flag
     * @access public
     * @return $this
     * @see _allowCreateFolders
     */
    #[Override]
    public function setAllowCreateFolders($flag)
    {
        $this->_allowCreateFolders = $flag;
        return $this;
    }

    /**
     * Set the delimiter used by streamWriteCsv() when none is passed
     *
     * @param  string $delimiter
     * @return $this
     */
    public function setCsvDelimiter($delimiter)
    {
        $this->_csvDelimiter = $delimiter;
        return $this;
    }

    /**
     * Close a connection
     *
     * @return bool
     */
    public function close()
    {
        return true;
    }

    /**
     * Create a directory
     *
     * @param  string $dir
     * @param  int    $mode
     * @param  bool   $recursive
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function mkdir($dir, $mode = 0777, $recursive = true)
    {
        if ($this->_cwd) {
            chdir($this->_cwd);
        }

        $result = @mkdir($dir, $mode, $recursive);
        if ($result) {
            @chmod($dir, $mode);
        }

        if ($this->_iwd) {
            chdir($this->_iwd);
        }

        return $result;
    }

    /**
     * Delete a directory
     *
     * @param  string $dir
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function rmdir($dir, $recursive = false)
    {
        if ($this->_cwd) {
            @chdir($this->_cwd);
        }

        $result = self::rmdirRecursive($dir, $recursive);
        if ($this->_iwd) {
            @chdir($this->_iwd);
        }

        return $result;
    }

    /**
     * Delete a directory recursively
     * @param  string $dir
     * @param  bool   $recursive
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public static function rmdirRecursive($dir, $recursive = true)
    {
        $result = true;
        if ($recursive) {
            if (is_dir($dir)) {
                foreach (scandir($dir) as $item) {
                    if (!strcmp($item, '.')) {
                        continue;
                    }

                    if (!strcmp($item, '..')) {
                        continue;
                    }

                    self::rmdirRecursive($dir . '/' . $item, $recursive);
                }

                $result = @rmdir($dir);
            } elseif (file_exists($dir)) {
                $result = @unlink($dir);
            }
        } else {
            $result = @rmdir($dir);
        }

        return $result;
    }

    /**
     * Get current working directory
     *
     * @return string
     */
    public function pwd()
    {
        return $this->_cwd;
    }

    /**
     * Change current working directory
     *
     * @param  string    $dir
     * @return bool
     * @throws Exception
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function cd($dir)
    {
        if (is_dir($dir)) {
            @chdir($this->_iwd);
            $this->_cwd = realpath($dir);
            return true;
        }

        throw new Exception('Unable to list current working directory.');
    }

    /**
     * Read a file to result, file or stream
     *
     * If $dest is null the output will be returned.
     * Otherwise it will be saved to the file or stream and operation result is returned.
     *
     * @param  string          $filename
     * @param  resource|string $dest
     * @return bool|string
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function read($filename, $dest = null)
    {
        if (!$this->_isReadAllowed($filename)) {
            throw new Exception('Detected malicious path or filename input.');
        }

        if (!is_null($dest)) {
            chdir($this->_cwd);
            $result = @copy($filename, $dest);
            chdir($this->_iwd);
            return $result;
        }

        chdir($this->_cwd);
        $result = @file_get_contents($filename);
        chdir($this->_iwd);

        return $result;
    }

    /**
     * Write a file from string, file or stream
     *
     * @param string          $filename
     * @param resource|string $src
     * @param int             $mode
     *
     * @return bool|int
     * @throws Exception
     */
    public function write($filename, $src, $mode = null)
    {
        $this->_checkWritePath($filename);

        if (!$this->_isValidSource($src) || !$this->_isFilenameWriteable($filename)) {
            return false;
        }

        $srcIsFile = $this->_checkSrcIsFile($src);
        if ($srcIsFile) {
            $src = realpath($src);
            $result = $this->cp($src, $filename);
        } else {
            $result = $this->filePutContent($filename, $src);
        }

        if (!is_null($mode) && $result !== false) {
            $this->chmod($filename, $mode);
        }

        return $result;
    }

    /**
     * Write a string to a file
     *
     * Unlike write(), the string is always the content: it is never read as the path of a file
     * to copy. Use this for content that comes from outside the application, such as an upload
     * or an API call. The file name is confined to the working directory as in write().
     *
     * @param string   $filename
     * @param null|int $mode
     *
     * @return false|int number of bytes written, or false on failure
     * @throws Exception when the file name leaves the working directory
     */
    public function writeContent($filename, string $content, $mode = null)
    {
        $this->_checkWritePath($filename);

        if (!$this->_isFilenameWriteable($filename)) {
            return false;
        }

        $result = $this->filePutContent($filename, $content);

        if (!is_null($mode) && $result !== false) {
            $this->chmod($filename, $mode);
        }

        return $result;
    }

    /**
     * Refuse a file name to write that holds a NUL byte or ".." segment, or leaves the working directory
     *
     * @param string $filename
     *
     * @throws Exception
     */
    protected function _checkWritePath($filename): void
    {
        if (str_contains($filename, chr(0))
            || preg_match('#(^|[\\\\/])\.\.($|[\\\\/])#', $filename)
            || !$this->_isWriteAllowed($filename)
        ) {
            throw new Exception('Detected malicious path or filename input.');
        }
    }

    /**
     * Check that a file to read stays inside the working directory set by open()/cd()
     *
     * Without a working directory no boundary was requested and read() behaves as it always
     * has. With one, the same rules as for write() apply: no NUL byte, parent traversal or
     * stream wrapper, and the file must be inside the working directory (GHSA-gc76-8qvx-h92g).
     *
     * @param  string $filename
     * @return bool
     */
    protected function _isReadAllowed($filename)
    {
        if ((string) $this->_cwd === '') {
            return true;
        }

        $filename = (string) $filename;

        return !str_contains($filename, chr(0))
            && preg_match('#(^|[\\\\/])\.\.($|[\\\\/])#', $filename) !== 1
            && $this->_isWriteAllowed($filename);
    }

    /**
     * Check that a write target stays inside the working directory set by open()/cd()
     *
     * Without a working directory no boundary was requested, so nothing is enforced and
     * write() behaves as it always has. With one, the target folder is accepted when it is
     * inside the working directory either as written or once symlinks are resolved, so a
     * merchant-created symlink below the working directory (media or var on shared storage)
     * keeps working while an absolute path elsewhere is refused. A stream wrapper name such
     * as "file:///..." is refused, as PHP resolves it independently of the working
     * directory. Parent traversal has already been rejected by write().
     *
     * @param  string $filename
     * @return bool
     */
    protected function _isWriteAllowed($filename)
    {
        $cwd = (string) $this->_cwd;
        if ($cwd === '') {
            return true;
        }

        $filename = (string) $filename;
        if ($this->_isStreamWrapperPath($filename)) {
            return false;
        }

        if ($this->_isAbsolutePath($filename)) {
            $folder = dirname($filename);
        } else {
            $folder = dirname(rtrim($cwd, '\\/') . DIRECTORY_SEPARATOR . ltrim($filename, '\\/'));
        }

        if ($this->_isPathInside($this->_normalizeSeparators($folder), $this->_normalizeSeparators($cwd))) {
            return true;
        }

        $realRoot = realpath($cwd);
        $realFolder = $this->_getExistingParent($folder);

        return is_string($realRoot) && is_string($realFolder) && $this->_isPathInside($realFolder, $realRoot);
    }

    /**
     * Check whether a folder equals or lies below a root, on a separator boundary
     *
     * @param  string $folder
     * @param  string $root
     * @return bool
     */
    protected function _isPathInside($folder, $root)
    {
        $folder = rtrim($folder, '\\/') . DIRECTORY_SEPARATOR;
        $root = rtrim($root, '\\/') . DIRECTORY_SEPARATOR;

        return str_starts_with($folder, $root);
    }

    /**
     * Collapse repeated separators and "." segments without touching the file system
     *
     * @param  string $path
     * @return string
     */
    protected function _normalizeSeparators($path)
    {
        $path = (string) $path;
        $parts = preg_split('#[\\\\/]+#', $path);
        $segments = [];
        foreach ($parts === false ? [] : $parts as $segment) {
            if ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        $prefix = $this->_isAbsolutePath($path) && preg_match('#^[a-z]:#i', $path) !== 1
            ? DIRECTORY_SEPARATOR
            : '';

        return $prefix . implode(DIRECTORY_SEPARATOR, $segments);
    }

    /**
     * Resolve the nearest existing ancestor of a directory path
     *
     * The folder of a write target does not have to exist yet, but once parent
     * traversal has been rejected everything below an existing ancestor is a plain
     * suffix of it, so resolving that ancestor is enough to place the target.
     *
     * @param  string       $folder
     * @return false|string
     */
    protected function _getExistingParent($folder)
    {
        while (true) {
            $realFolder = realpath($folder);
            if ($realFolder !== false) {
                return $realFolder;
            }

            $parent = dirname($folder);
            if ($parent === $folder) {
                return false;
            }

            $folder = $parent;
        }
    }

    /**
     * Check path is absolute
     *
     * @param  string $path
     * @return bool
     */
    protected function _isAbsolutePath($path)
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('#^[a-z]:[\\\\/]#i', $path) === 1;
    }

    /**
     * Check whether PHP would hand a path to a stream wrapper rather than the local file system
     *
     * Any name that starts with a scheme ("file://", "php://", "data:", ...) counts, except a
     * Windows drive letter followed by a separator, which is an absolute local path.
     *
     * @param  string $path
     * @return bool
     */
    protected function _isStreamWrapperPath($path)
    {
        return preg_match('#^[a-z][a-z0-9+.\-]*:#i', $path) === 1
            && preg_match('#^[a-z]:[\\\\/]#i', $path) !== 1;
    }

    /**
     * Check source is valid
     *
     * @param  resource|string $src
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    protected function _isValidSource($src)
    {
        // In case of a string
        if (is_string($src)) {
            // If its a file we check for null byte
            // If it's not a valid path, file_exists() will return a falsey value, and the @ will keep it from complaining about the bad string.
            return !(@file_exists($src) && str_contains($src, chr(0)));
        }

        // In case of a string
        return is_resource($src);
    }

    /**
     * Check filename is writeable
     * If filename not exist check dirname writeable
     *
     * @param  string              $filename
     * @return bool
     * @throws Varien_Io_Exception
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    protected function _isFilenameWriteable($filename)
    {
        $error = false;
        if ($this->_cwd) {
            @chdir($this->_cwd);
        }

        if (file_exists($filename)) {
            if (!is_writable($filename)) {
                $error = "File '{$this->getFilteredPath($filename)}' isn't writeable";
            }
        } else {
            $folder = dirname($filename);
            if (!is_writable($folder)) {
                $error = "Folder '{$this->getFilteredPath($folder)}' isn't writeable";
            }
        }

        if ($this->_iwd) {
            @chdir($this->_iwd);
        }

        if ($error) {
            throw new Varien_Io_Exception($error);
        }

        return true;
    }

    /**
     * Check source is file
     *
     * @param  string $src
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    protected function _checkSrcIsFile($src)
    {
        $result = false;
        if (is_string($src) && @is_readable($src) && is_file($src)) {
            return true;
        }

        return $result;
    }

    /**
     * File put content wrapper
     *
     * @param string          $filename
     * @param resource|string $src
     *
     * @return int
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function filePutContent($filename, $src)
    {
        if ($this->_cwd) {
            @chdir($this->_cwd);
        }

        $result = @file_put_contents($filename, $src);
        if ($this->_iwd) {
            chdir($this->_iwd);
        }

        return $result;
    }

    /**
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function fileExists($file, $onlyFile = true)
    {
        if ($this->_cwd) {
            @chdir($this->_cwd);
        }

        $result = file_exists($file);
        if ($result && $onlyFile) {
            $result = is_file($file);
        }

        if ($this->_iwd) {
            @chdir($this->_iwd);
        }

        return $result;
    }

    /**
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function isWriteable($path)
    {
        if ($this->_cwd) {
            @chdir($this->_cwd);
        }

        $result = is_writable($path);
        if ($this->_iwd) {
            @chdir($this->_iwd);
        }

        return $result;
    }

    public function getDestinationFolder($filepath)
    {
        preg_match('/^(.*[!\/])/', $filepath, $mathces);
        return $mathces[0] ?? false;
    }

    /**
     * Create destination folder
     *
     * @param  string    $path
     * @return bool
     * @throws Exception
     */
    public function createDestinationDir($path)
    {
        if (!$this->_allowCreateFolders) {
            return false;
        }

        return $this->checkAndCreateFolder($this->getCleanPath($path));
    }

    /**
     * Check and create if not exists folder
     *
     * @param  string    $folder
     * @param  int       $mode
     * @return bool
     * @throws Exception
     */
    public function checkAndCreateFolder($folder, $mode = 0777)
    {
        if (is_dir($folder)) {
            return true;
        }

        if (!is_dir(dirname($folder))) {
            $this->checkAndCreateFolder(dirname($folder), $mode);
        }

        if (!is_dir($folder) && !$this->mkdir($folder, $mode)) {
            throw new Exception("Unable to create directory '{$this->getFilteredPath($folder)}'. Access forbidden.");
        }

        return true;
    }

    /**
     * Delete a file
     *
     * @param  string $filename
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function rm($filename)
    {
        if ($this->_cwd) {
            @chdir($this->_cwd);
        }

        $result = @unlink($filename);
        if ($this->_iwd) {
            @chdir($this->_iwd);
        }

        return $result;
    }

    /**
     * Rename or move a directory or a file
     *
     * @param  string $src
     * @param  string $dest
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function mv($src, $dest)
    {
        if ($this->_cwd) {
            chdir($this->_cwd);
        }

        $result = @rename($src, $dest);
        if ($this->_iwd) {
            chdir($this->_iwd);
        }

        return $result;
    }

    /**
     * Copy a file
     *
     * @param  string $src
     * @param  string $dest
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function cp($src, $dest)
    {
        if ($this->_cwd) {
            @chdir($this->_cwd);
        }

        $result = @copy($src, $dest);
        if ($this->_iwd) {
            @chdir($this->_iwd);
        }

        return $result;
    }

    /**
     * Change mode of a directory or a file
     *
     * @param  string $filename
     * @param  int    $mode
     * @return bool
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function chmod($filename, $mode)
    {
        if ($this->_cwd) {
            chdir($this->_cwd);
        }

        $result = file_exists($filename) && @chmod($filename, $mode);
        if ($this->_iwd) {
            chdir($this->_iwd);
        }

        return $result;
    }

    /**
     * Get list of cwd subdirectories and files
     *
     * Suggestions (from moshe):
     * - Use filemtime instead of filectime for performance
     * - Change $grep to $flags and use binary flags
     *   - LS_DIRS  = 1
     *   - LS_FILES = 2
     *   - LS_ALL   = 3
     *
     * @param Varien_Io_File $grep const
     * @access public
     * @return array
     * @throws Exception
     */
    public function ls($grep = null)
    {
        $ignoredDirectories = ['.', '..'];

        if (is_dir($this->_cwd)) {
            $dir = $this->_cwd;
        } elseif (is_dir($this->_iwd)) {
            $dir = $this->_iwd;
        } else {
            throw new Exception('Unable to list current working directory.');
        }

        $list = [];

        if ($dirHandle = opendir($dir)) {
            while (($entry = readdir($dirHandle)) !== false) {
                $listItem = [];

                $fullpath = $dir . DIRECTORY_SEPARATOR . $entry;
                if (($grep == self::GREP_DIRS) && (!is_dir($fullpath))) {
                    continue;
                }

                if (($grep == self::GREP_FILES) && (!is_file($fullpath))) {
                    continue;
                }

                if (in_array($entry, $ignoredDirectories, true)) {
                    continue;
                }

                $listItem['text'] = $entry;
                $listItem['mod_date'] = Carbon::createFromTimestamp(filectime($fullpath))->format(Varien_Date::DATETIME_PHP_FORMAT);
                $listItem['permissions'] = $this->_parsePermissions(fileperms($fullpath));
                $listItem['owner'] = $this->_getFileOwner($fullpath);

                if (is_file($fullpath)) {
                    $pathinfo = pathinfo($fullpath);
                    $listItem['size'] = filesize($fullpath);
                    $listItem['leaf'] = true;
                    if (isset($pathinfo['extension'])
                        && in_array(strtolower($pathinfo['extension']), self::ALLOWED_IMAGES_EXTENSIONS, true)
                        && $listItem['size'] > 0
                    ) {
                        $listItem['is_image'] = true;
                        $listItem['filetype'] = $pathinfo['extension'];
                    } elseif ($listItem['size'] == 0) {
                        $listItem['is_image'] = false;
                        $listItem['filetype'] = 'unknown';
                    } elseif (isset($pathinfo['extension'])) {
                        $listItem['is_image'] = false;
                        $listItem['filetype'] = $pathinfo['extension'];
                    } else {
                        $listItem['is_image'] = false;
                        $listItem['filetype'] = 'unknown';
                    }
                } else {
                    $listItem['leaf'] = false;
                    $listItem['id'] = $fullpath;
                }

                $list[] = $listItem;
            }

            closedir($dirHandle);
        } else {
            throw new Exception('Unable to list current working directory. Access forbidden.');
        }

        return $list;
    }

    /**
     * Convert integer permissions format into human readable
     *
     * @param int $mode
     * @access protected
     * @return string
     */
    protected function _parsePermissions($mode)
    {
        if ($mode & 0x1000) {
            $type = 'p';
        } elseif ($mode & 0x2000) { /* FIFO pipe */
            $type = 'c';
        } elseif ($mode & 0x4000) { /* Character special */
            $type = 'd';
        } elseif ($mode & 0x6000) { /* Directory */
            $type = 'b';
        } elseif ($mode & 0x8000) { /* Block special */
            $type = '-';
        } elseif ($mode & 0xA000) { /* Regular */
            $type = 'l';
        } elseif ($mode & 0xC000) { /* Symbolic Link */
            $type = 's';
        } else { /* Socket */
            $type = 'u';
        } /* UNKNOWN */

        /* Determine permissions */
        $owner['read'] = ($mode & 00400) ? 'r' : '-';
        $owner['write'] = ($mode & 00200) ? 'w' : '-';
        $owner['execute'] = ($mode & 00100) ? 'x' : '-';
        $group['read'] = ($mode & 00040) ? 'r' : '-';
        $group['write'] = ($mode & 00020) ? 'w' : '-';
        $group['execute'] = ($mode & 00010) ? 'x' : '-';
        $world['read'] = ($mode & 00004) ? 'r' : '-';
        $world['write'] = ($mode & 00002) ? 'w' : '-';
        $world['execute'] = ($mode & 00001) ? 'x' : '-';

        /* Adjust for SUID, SGID and sticky bit */
        if ($mode & 0x800) {
            $owner['execute'] = ($owner['execute'] == 'x') ? 's' : 'S';
        }

        if ($mode & 0x400) {
            $group['execute'] = ($group['execute'] == 'x') ? 's' : 'S';
        }

        if ($mode & 0x200) {
            $world['execute'] = ($world['execute'] == 'x') ? 't' : 'T';
        }

        $str = sprintf('%1s', $type);
        $str .= sprintf('%1s%1s%1s', $owner['read'], $owner['write'], $owner['execute']);
        $str .= sprintf('%1s%1s%1s', $group['read'], $group['write'], $group['execute']);
        $str .= sprintf('%1s%1s%1s', $world['read'], $world['write'], $world['execute']);
        return trim($str);
    }

    /**
     * Get file owner
     *
     * @param string $filename
     * @access protected
     * @return string
     */
    protected function _getFileOwner($filename)
    {
        if (!function_exists('posix_getpwuid')) {
            return 'n/a';
        }

        $owner     = posix_getpwuid(fileowner($filename));
        $groupinfo = posix_getgrnam((string) filegroup($filename));

        return $owner['name'] . ' / ' . $groupinfo;
    }

    #[Override]
    public function dirsep()
    {
        return DIRECTORY_SEPARATOR;
    }

    public function dirname($file)
    {
        return $this->getCleanPath(dirname($file));
    }

    public function getStreamHandler()
    {
        return $this->_streamHandler;
    }
}
