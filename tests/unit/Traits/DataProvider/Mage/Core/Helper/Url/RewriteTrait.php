<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Helper\Url;

use Generator;

trait RewriteTrait
{
    public static function provideValidRequestPath(): Generator
    {
        yield 'product' => ['red-shirt.html'];
        yield 'category with slash' => ['men/shirts/'];
        yield 'legacy page with query' => ['catalog.php?cat=3&page=2'];
        yield 'ampersand in query' => ['page.php?a=1&b=2&amp=3'];
        yield 'percent-encoded' => ['caf%C3%A9.html'];
        // Browsers send "&" in a path as it is, so such legacy rewrites match and must stay editable
        yield 'ampersand in path' => ['tops&tees.html'];
        yield 'ampersand in path before query' => ['tops&tees.html?a=1&b=2'];
        yield 'ampersand that is not a reference' => ['shoes&boots/&-more.html'];
        yield 'semicolon-less named reference' => ['tops&quot-tees.html'];
    }

    public static function provideInvalidRequestPath(): Generator
    {
        yield 'named reference' => ['xq&apos;-alert(1)-&apos;.html'];
        yield 'named reference, upper case' => ['xq&APOS;.html'];
        yield 'named reference in query' => ['page.php?a=1&quot;b'];
        yield 'decimal reference' => ['xq&#39;.html'];
        yield 'decimal reference without semicolon' => ['xq&#39-x.html'];
        yield 'hex reference' => ['xq&#x27;.html'];
        yield 'named reference in path before query' => ['tops&amp;tees.html?a=1&b=2'];
        yield 'apostrophe' => ["o'neill.html"];
        yield 'apostrophe in query' => ["page.php?q=o'neill"];
        yield 'double quote' => ['xq".html'];
        yield 'less than' => ['xq<b.html'];
        yield 'greater than' => ['xq>b.html'];
        yield 'backslash' => ['xq\\b.html'];
        yield 'backtick' => ['xq`b.html'];
        yield 'space' => ['xq b.html'];
        yield 'tab' => ["xq\tb.html"];
        yield 'newline' => ["xq\nb.html"];
        yield 'nul' => ["xq\0b.html"];
        yield 'delete' => ["xq\x7Fb.html"];
    }
}
