<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Attribute\Data;

use Generator;

trait FileTrait
{
    public static function provideUploadExtension(): Generator
    {
        $refused = '"Document" is not a valid file extension.';
        // Passes the extension checks; refused afterwards only because the test file is not an HTTP upload
        $accepted = '"Document" is not a valid file.';

        yield 'svg, no allow-list' => ['avatar.svg', null, $refused];
        yield 'svg upper case, no allow-list' => ['Avatar.SVG', null, $refused];
        yield 'svgz, no allow-list' => ['avatar.svgz', null, $refused];
        yield 'xml, no allow-list' => ['data.xml', null, $refused];
        yield 'xhtml, no allow-list' => ['page.xhtml', null, $refused];
        yield 'html, no allow-list' => ['page.html', null, $refused];
        yield 'xsl, no allow-list' => ['style.xsl', null, $refused];
        yield 'shtml, no allow-list' => ['page.shtml', null, $refused];
        yield 'xhtm, no allow-list' => ['page.xhtm', null, $refused];
        yield 'rss, no allow-list' => ['feed.rss', null, $refused];
        yield 'svg before another extension, no allow-list' => ['avatar.svg.x', null, $refused];
        yield 'svg with trailing dot, no allow-list' => ['avatar.svg.', null, $refused];
        yield 'jpg, no allow-list' => ['photo.jpg', null, $accepted];
        yield 'pdf named svg, no allow-list' => ['svg.pdf', null, $accepted];
        yield 'no extension, no allow-list' => ['readme', null, $accepted];
        yield 'svg, listed' => ['logo.svg', 'png, svg', $accepted];
        yield 'svg, not listed' => ['logo.svg', 'png, jpg', $refused];
        yield 'png, listed' => ['logo.png', 'png, svg', $accepted];
        // the allow-list ignores letter case
        yield 'upper case png, listed' => ['LOGO.PNG', 'png, svg', $accepted];
        yield 'png, listed upper case' => ['logo.png', 'PNG, SVG', $accepted];
        yield 'upper case gif, not listed' => ['logo.GIF', 'png, svg', $refused];
    }
}
