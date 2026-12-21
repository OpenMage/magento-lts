<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Helper;

use Generator;

trait FileTrait
{
    public static function provideHasActiveContentExtension(): Generator
    {
        foreach (['html', 'htm', 'shtml', 'xhtml', 'xht', 'xhtm', 'svg', 'svgz', 'xml', 'xsl', 'xslt', 'rss', 'atom', 'rdf', 'mml'] as $extension) {
            yield $extension => [true, 'file.' . $extension];
        }

        yield 'upper case' => [true, 'File.SHTML'];
        yield 'before another extension' => [true, 'file.svg.x'];
        yield 'trailing dot' => [true, 'file.svg.'];
        yield 'with a directory' => [true, 'dir.jpg/file.html'];
        yield 'jpg' => [false, 'photo.jpg'];
        yield 'type as the base name' => [false, 'svg.pdf'];
        yield 'type as the base name only' => [false, 'html'];
        yield 'type in the directory' => [false, 'dir.html/file.pdf'];
        yield 'no extension' => [false, 'readme'];
        yield 'empty' => [false, ''];
    }
}
