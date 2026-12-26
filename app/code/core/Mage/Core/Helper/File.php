<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

declare(strict_types=1);

/**
 * Rules for files that customers upload
 *
 * @package    Mage_Core
 */
class Mage_Core_Helper_File extends Mage_Core_Helper_Abstract
{
    protected $_moduleName = 'Mage_Core';

    /**
     * Extensions a web server maps to a type that a browser renders as an active document in the store origin:
     * HTML, XHTML, SVG, generic XML and XSLT, and the XML document formats that common web server type maps
     * know (a browser renders an XML document, and runs the XHTML scripts in it, whatever its format).
     *
     * Uploads that are not limited to an allow-list refuse them: custom options and EAV file attributes. The
     * list cannot name every XML format, so the directories that keep customer uploads must stay private.
     */
    public const ACTIVE_CONTENT_EXTENSIONS = [
        'htm', 'html', 'shtml',
        'xhtml', 'xht', 'xhtm',
        'svg', 'svgz',
        'xml', 'xsl', 'xslt',
        'atom', 'kml', 'mml', 'rdf', 'rss', 'xspf', 'xul',
    ];

    /**
     * Whether any extension of a file name is an active-content type
     *
     * Every dot-separated part after the first is checked, ignoring case: a web server that maps each extension
     * of "photo.svg.x" to a type may serve it as SVG. Use this for a file that is stored under the name it was
     * uploaded with.
     */
    public function hasActiveContentExtension(string $fileName): bool
    {
        $parts = explode('.', strtolower(basename($fileName)));
        array_shift($parts);

        return array_intersect($parts, self::ACTIVE_CONTENT_EXTENSIONS) !== [];
    }
}
