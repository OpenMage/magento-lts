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

trait EscapeUrlForEventHandlerTrait
{
    /**
     * Expected attribute text, the URL, and the URL the script must receive
     *
     * @return Generator<string, array{string, null|string, string}>
     */
    public static function provideEscapeUrlForEventHandlerData(): Generator
    {
        yield 'plain URL' => [
            'https://example.com/red-shirt.html',
            'https://example.com/red-shirt.html',
            'https://example.com/red-shirt.html',
        ];
        yield 'query separator' => [
            'https://example.com/red-shirt.html?options=cart&amp;___store=de',
            'https://example.com/red-shirt.html?options=cart&___store=de',
            'https://example.com/red-shirt.html?options=cart&___store=de',
        ];
        // Mage_Core_Model_Url with "_escape": encoded once, not as "&amp;amp;"
        yield 'escaped query separator' => [
            'https://example.com/red-shirt.html?options=cart&amp;___store=de',
            'https://example.com/red-shirt.html?options=cart&amp;___store=de',
            'https://example.com/red-shirt.html?options=cart&___store=de',
        ];
        yield 'character reference in the request path' => [
            'https://example.com/xq&amp;apos;-alert(1)-&amp;apos;.html',
            'https://example.com/xq&apos;-alert(1)-&apos;.html',
            'https://example.com/xq&apos;-alert(1)-&apos;.html',
        ];
        yield 'decimal reference in the request path' => [
            'https://example.com/xq&amp;#39;-alert(1)-&amp;#39.html',
            'https://example.com/xq&#39;-alert(1)-&#39.html',
            'https://example.com/xq&#39;-alert(1)-&#39.html',
        ];
        yield 'apostrophe' => [
            'https://example.com/o\\&#039;neill.html',
            "https://example.com/o'neill.html",
            "https://example.com/o'neill.html",
        ];
        yield 'double quote and angle brackets' => [
            'https://example.com/a&quot;&lt;b&gt;.html',
            'https://example.com/a"<b>.html',
            'https://example.com/a"<b>.html',
        ];
        yield 'backslash' => [
            'https://example.com/a\\\\\\&#039;b.html',
            "https://example.com/a\\'b.html",
            "https://example.com/a\\'b.html",
        ];
        // Browsers drop line breaks from URLs, so the scheme is removed after them
        yield 'script scheme split by a line break' => [
            ':alert(1)',
            "java\nscript:alert(1)",
            ':alert(1)',
        ];
        yield 'null' => ['', null, ''];
    }

    /**
     * Text for a string literal in an event handler, e.g. a confirmation message with stored data in it
     *
     * @return Generator<string, array{null|string}>
     */
    public static function provideEscapeJsStringForEventHandlerData(): Generator
    {
        yield 'double quote and tag' => ['x"><img src=x onerror=alert(1)>'];
        yield 'decimal reference for a quote' => ['x&#39;);alert(1);//'];
        yield 'named reference for a quote' => ['x&apos;);alert(1);//'];
        yield 'hex reference for a quote' => ['x&#x27;);alert(1);//'];
        yield 'encoded double quote' => ['x&quot; onmouseover=alert(1) x=&quot;'];
        yield 'plain quotes and backslash' => ["it's a \"quoted\" \\ test"];
        yield 'line break' => ["first line\nsecond line"];
        yield 'script end' => ['</script><script>alert(1)</script>'];
        yield 'null' => [null];
    }
}
