<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

/**
 * Url rewrite helper
 *
 * @package    Mage_Core
 */
class Mage_Core_Helper_Url_Rewrite extends Mage_Core_Helper_Abstract
{
    /**
     * Validation error constants
     */
    public const VERR_MANYSLASHES = 1;

    // Too many slashes in a row of request path, e.g. '///foo//'
    public const VERR_ANCHOR = 2;      // Anchor is not supported in request path, e.g. 'foo#bar'

    public const VERR_CHARACTERS = 3;  // Character not allowed in request path, e.g. 'foo"bar' or 'foo&apos;bar'

    /**
     * Refused in a request path or suffix: whitespace and control characters, quotes, angle brackets, backslashes,
     * backticks, and an HTML character reference ("&#39;", "&#39", "&apos;") anywhere. A URL printed into an HTML
     * attribute turns a character reference into the character it stands for. Browsers percent-encode the other
     * characters, except the apostrophe, which the store's own links encode. A bare ampersand stays allowed, in
     * the path ("shoes&boots.html", which browsers send as it is) and between query parameters ("page.php?a=1&b=2"):
     * the few named references that a semicolon-less "&name" can still stand for ("&quot", "&lt") decode to no
     * apostrophe or backslash, so they cannot end a single-quoted JavaScript string.
     */
    public const REQUEST_PATH_INVALID_PATTERN = '/[\x00-\x20\x7F"\'<>\\\\`]|&(?:#|[a-z][a-z0-9]*;)/i';

    /**
     * Allowed request path length
     */
    public const TARGET_PATH_ALLOWED_LENGTH = 255;

    protected $_moduleName = 'Mage_Core';

    /**
     * Core func to validate request path
     * If something is wrong with a path it throws localized error message and error code,
     * that can be checked to by wrapper func to alternate error message
     *
     * @param  string              $requestPath
     * @return bool
     * @throws Mage_Core_Exception
     */
    protected function _validateRequestPath($requestPath)
    {
        if (strlen($requestPath) > self::TARGET_PATH_ALLOWED_LENGTH) {
            throw new Mage_Core_Exception(
                $this->__('Request path length exceeds allowed %s symbols.', self::TARGET_PATH_ALLOWED_LENGTH),
            );
        }

        if (preg_match(self::REQUEST_PATH_INVALID_PATTERN, $requestPath) === 1) {
            throw new Mage_Core_Exception(
                $this->__('Request path cannot contain whitespace, control characters, quotes, angle brackets, backslashes, backticks, or HTML character references.'),
                self::VERR_CHARACTERS,
            );
        }

        if (str_contains($requestPath, '//')) {
            throw new Mage_Core_Exception(
                $this->__('Two and more slashes together are not permitted in request path'),
                self::VERR_MANYSLASHES,
            );
        }

        if (str_contains($requestPath, '#')) {
            throw new Mage_Core_Exception(
                $this->__('Anchor symbol (#) is not supported in request path'),
                self::VERR_ANCHOR,
            );
        }

        return true;
    }

    /**
     * Validates request path
     * Either returns TRUE (success) or throws error (validation failed)
     *
     * @param  string $requestPath
     * @return bool
     */
    public function validateRequestPath($requestPath)
    {
        $this->_validateRequestPath($requestPath);
        return true;
    }

    /**
     * Validates suffix for url rewrites to inform user about errors in it
     * Either returns TRUE (success) or throws error (validation failed)
     *
     * @param  string                        $suffix
     * @return bool
     * @throws Exception|Mage_Core_Exception
     */
    public function validateSuffix($suffix)
    {
        try {
            $this->_validateRequestPath($suffix); // Suffix itself must be a valid request path
        } catch (Exception $exception) {
            // Make message saying about suffix, not request path
            switch ($exception->getCode()) {
                case self::VERR_MANYSLASHES:
                    throw new Mage_Core_Exception($this->__('Two and more slashes together are not permitted in url rewrite suffix'), $exception->getCode(), $exception);
                case self::VERR_ANCHOR:
                    throw new Mage_Core_Exception($this->__('Anchor symbol (#) is not supported in url rewrite suffix'), $exception->getCode(), $exception);
                case self::VERR_CHARACTERS:
                    throw new Mage_Core_Exception($this->__('Url rewrite suffix cannot contain whitespace, control characters, quotes, angle brackets, backslashes, backticks, or HTML character references.'), $exception->getCode(), $exception);
            }

            throw $exception;
        }

        return true;
    }
}
