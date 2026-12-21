<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper;

use DOMDocument;
use DOMElement;
use Mage;
use Mage_Core_Helper_Translate as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ValueError;

/**
 * A database translation of a plain-text string cannot end the HTML attribute a template prints it in
 */
final class TranslateSanitizeTranslationTest extends OpenMageTest
{
    private const PAYLOAD = 'Account <a title="autofocus tabindex=1 onfocusin=alert(document.domain) x=">.</a>';

    private const MARKUP_ORIGINAL = 'Mage_Checkout::There is <a href="%s">1 item</a> in your cart.';

    /**
     * A plain-text string with a conversion, whose translation is formatted with an argument
     */
    private const FORMAT_ORIGINAL = 'Mage_Adminhtml::Total %d records found';

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideTranslations(): iterable
    {
        // original, translation, expected
        yield 'plain text' => ['Mage_Catalog::Add to Cart', 'In den Warenkorb', 'In den Warenkorb'];
        yield 'markup in an attribute value' => ['Mage_Page::Account', self::PAYLOAD, 'Account .'];
        yield 'unclosed tag' => ['Mage_Page::Account', 'x <a title="y onfocus=alert(1)', 'x &lt;a title=”y onfocus=alert(1)'];
        yield 'markup added by the translator' => ['Mage_Page::Account', '<b>Konto</b>', 'Konto'];
        yield 'comment' => ['Mage_Page::Account', 'Konto<!-- " -->', 'Konto'];
        yield 'apostrophe' => ["Mage_Customer::Don't have an account?", "Vous n'avez pas de compte ?", 'Vous n’avez pas de compte ?'];
        yield 'double quotes' => ['Mage_Page::Search', 'Suche "alles"', 'Suche “alles”'];
        yield 'single quotes' => ['Mage_Page::Search', "Suche 'alles'", 'Suche ‘alles’'];
        yield 'backtick' => ['Mage_Page::Search', 'don`t', 'don’t'];
        yield 'quote at the start' => ['Mage_Page::Search', '"x" (\'y\')', '“x” (‘y’)'];
        yield 'less and greater than' => ['Mage_Cron::Web > Secure', 'Web > Sicher, 1 < 2', 'Web &gt; Sicher, 1 &lt; 2'];
        yield 'numeric reference' => ['Mage_Checkout::What&#39;s this?', 'Qu&#39;est-ce que c&#x27;est ?', 'Qu’est-ce que c’est ?'];
        yield 'named references' => ['Mage_Page::Search', '&quot;x&quot; &apos;y&apos; &grave;s &lt;b&gt;z&lt;/b&gt;', '“x” ‘y’ ‘s z'];
        yield 'double encoded reference' => ['Mage_Page::Search', 'a&amp;#39;b &amp;amp;quot;', 'a’b “'];
        yield 'reference without semicolon' => ['Mage_Page::Search', 'a&#39b &#x22 &quot c', 'a&amp;#39b &amp;#x22 &amp;quot c'];
        yield 'other references' => ['Mage_Directory::Continue &raquo;', 'Weiter &raquo;&nbsp;&amp; mehr', "Weiter »\u{a0}& mehr"];
        yield 'ampersand' => ['Mage_Page::Search', 'Q&A', 'Q&A'];
        yield 'line breaks kept for JavaScript' => ['Mage_Adminhtml::Warning!\r\nAre you sure?', 'Achtung!\r\nSind Sie sicher?', 'Achtung!\r\nSind Sie sicher?'];
        yield 'markup string keeps markup' => [self::MARKUP_ORIGINAL, 'Il y a <a href="%s">1 article</a> dans l\'panier.', 'Il y a <a href="%s">1 article</a> dans l\'panier.'];
        yield 'markup string without module' => ['<strong>Attention</strong>: Captcha is case sensitive.', '<strong>Achtung</strong>: "x"', '<strong>Achtung</strong>: "x"'];
        yield 'markup only in the scope' => ['frontend/default/<b>::Account', self::PAYLOAD, 'Account .'];
        yield 'markup only in a scope with a separator' => ['frontend/default/x::<b>::Account', self::PAYLOAD, 'Account .'];
        yield 'separator in the string' => ['Mage_Cron::Invalid callback: %s::%s does not exist', 'Ungültig: "%s::%s"', 'Ungültig: “%s::%s”'];
        yield 'nested deeper than any translation' => ['Mage_Page::Search', str_repeat('<', 12) . 'a' . str_repeat('>a', 12), 'aaa'];
        yield 'references nested deeper than any translation' => ['Mage_Page::Search', '&' . str_repeat('amp;', 11) . 'apos;x', 'amp;apos;x'];
        yield 'trailing backslash' => ['Mage_Page::Search', 'x\\', 'x＼'];
        yield 'backslash before an argument' => ['Mage_Page::Search', '\\%s', '＼%s'];
        yield 'backslashes' => ['Mage_Page::Search', 'C:\\Temp \\u0027 \\\\\\', 'C:＼Temp ＼u0027 \\\\＼'];
        yield 'backslash pairs and line breaks kept' => ['Mage_Page::Search', 'a\\\\b\\r\\n\\tc', 'a\\\\b\\r\\n\\tc'];
        yield 'char conversion' => [self::FORMAT_ORIGINAL, 'Suche %c', 'Suche %%c'];
        yield 'positional char conversion' => ['Mage_CatalogInventory::Only %s left', 'Nur %1$cimg src=x onerror=alert(1) ', 'Nur %%1$cimg src=x onerror=alert(1) '];
        yield 'char conversion with flags, width and precision' => [self::FORMAT_ORIGINAL, '%-+ 05.2lc %*c %.*1$c %*2$c', '%%-+ 05.2lc %%*c %%.*1$c %%*2$c'];
        yield 'char conversion with padding' => ['Mage_Page::Search', "%'x5c", '%’x5c'];
        yield 'char conversion from a reference' => [self::FORMAT_ORIGINAL, '&percnt;c', '%%c'];
        yield 'percent pairs and other conversions kept' => [self::FORMAT_ORIGINAL, '100%% %%c %5%c %s %2$d %05.1f %x', '100%% %%c %5%c %s %2$d %05.1f %x'];
        yield 'percent signs of a string without conversions kept' => ['Mage_Page::Search', '100% Baumwolle, 50%complete, %c', '100% Baumwolle, 50%complete, %c'];
        yield 'conversion with a space flag is a percent sign' => ['Mage_Catalog::100% off', '100% cotton', '100% cotton'];
        yield 'conversion only in the scope' => ['frontend/default/%s::Search', 'Suche %c', 'Suche %c'];
        yield 'conversion in a string with a separator' => ['Mage_Cron::Invalid callback: %s::%s does not exist', '%c::%s', '%%c::%s'];
        yield 'markup string, char conversions' => [self::MARKUP_ORIGINAL, '<a href="%s">%2$c</a> %c', '<a href="%s">%%2$c</a> %%c'];
        yield 'markup string, padding' => [self::MARKUP_ORIGINAL, "<a href=\"%s\">%'x5c %'%c %'%5s</a>", "<a href=\"%s\">%%'x5c %%'%%c %'%5s</a>"];
        yield 'markup string keeps backslashes' => [self::MARKUP_ORIGINAL, '<a href="%s">x</a>\\', '<a href="%s">x</a>\\'];
        yield 'invalid UTF-8' => ['Mage_Page::Search', "\xC3\x28\"x\"", '?(“x”'];
    }

    #[DataProvider('provideTranslations')]
    public function testSanitizeTranslation(string $original, string $translation, string $expected): void
    {
        self::assertSame($expected, $this->getSubject()->sanitizeTranslation($original, $translation));
    }

    /**
     * Rows that were sanitized when saved are sanitized again when loaded, and must come out the same
     */
    #[DataProvider('provideTranslations')]
    public function testSanitizeTranslationIsStable(string $original, string $translation): void
    {
        $subject = $this->getSubject();
        $once = $subject->sanitizeTranslation($original, $translation);

        self::assertSame($once, $subject->sanitizeTranslation($original, $once));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideAttributeBreakouts(): iterable
    {
        foreach (self::provideTranslations() as $name => [$original, $translation]) {
            if ($original !== self::MARKUP_ORIGINAL && !str_starts_with($original, '<')) {
                yield $name => [$translation];
            }
        }

        // Random strings made of the pieces of quotes, tags and character references
        $pieces = ['"', "'", '`', '<', '>', '<a ', '</a>', '&', '#', '#x', '39', '22', '27', '60', ';', 'quot', 'apos',
            'amp', 'lt', 'gt', 'grave', ' ', '=', 'x', 'onfocus', '/', '!--', '--'];
        mt_srand(4268);
        for ($i = 0; $i < 300; $i++) {
            $text = '';
            for ($length = mt_rand(1, 14); $length > 0; $length--) {
                $text .= $pieces[mt_rand(0, count($pieces) - 1)];
            }

            yield 'random ' . $i => [$text];
        }
    }

    /**
     * Printed inside a double- or single-quoted attribute, the translation stays inside it, and the attribute value
     * the browser decodes contains no quote that could end a JavaScript string in an event handler
     */
    #[DataProvider('provideAttributeBreakouts')]
    public function testTranslationStaysInsideTheAttribute(string $translation): void
    {
        $this->assertStaysInsideTheAttribute($this->getSubject()->sanitizeTranslation('Mage_Page::Account', $translation));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideFormattedBreakouts(): iterable
    {
        yield 'char conversion' => ['%c'];
        yield 'positional char conversion' => ['%1$cimg src=x onerror=alert(1) '];
        yield 'char conversion with flags' => ['%-+ 05.2lc%*c%.*1$c'];
        yield 'char conversion with padding' => ["%'x5c%'%c%'\"5c"];
        yield 'padding with quotes, "<", a backslash or "&"' => ["%'\"5s%''5s%'`5s%'<5s%'\\5s%-'&2d#39;"];
        yield 'trailing backslash' => ['x\\'];
        yield 'backslash before an argument' => ['x\\%s'];
        yield 'backslash before a padded argument' => ['x\\%5s'];

        // Random strings made of the pieces of conversions, quotes, backslashes, tags and character references
        $pieces = ['%', '%', 'c', '1$', '2$', "'", '\\', '"', '`', '<', '>', '&', '#', '39;', 'quot', '-', '+', '0', '5',
            '.', '*', 'l', 's', 'd', '%%', ' ', 'x', 'n'];
        mt_srand(1879);
        for ($i = 0; $i < 300; $i++) {
            $text = '';
            for ($length = mt_rand(1, 14); $length > 0; $length--) {
                $text .= $pieces[mt_rand(0, count($pieces) - 1)];
            }

            yield 'random ' . $i => [$text];
        }
    }

    /**
     * Formatted with numbers as arguments, as templates do with counts and quantities, the translation stays inside a
     * quoted attribute, adds no element to HTML content, and stays inside a quoted JavaScript string
     *
     * A translation of a string with conversions is safe even when its caller formats it with sprintf() itself. One of
     * a string without conversions is formatted only by Mage_Core_Model_Translate::translate(), which escapes "%c".
     */
    #[DataProvider('provideFormattedBreakouts')]
    public function testFormattedTranslationStaysInsideTheAttributeAndString(string $translation): void
    {
        $subject = $this->getSubject();
        $formats = [
            $subject->sanitizeTranslation(self::FORMAT_ORIGINAL, $translation),
            $subject->escapeCharConversions($subject->sanitizeTranslation('Mage_Page::Account', $translation)),
        ];

        // Quotes, "<", ">", "\\", "`" and "&", each also modulo 256
        foreach ([34, 39, 60, 62, 92, 96, 38, 316] as $number) {
            foreach ($formats as $format) {
                $this->assertFormattedStaysInside($this->format($format, array_fill(0, 9, $number)));
            }
        }
    }

    private function assertFormattedStaysInside(string $printed): void
    {
        $this->assertStaysInsideTheAttribute($printed);

        $paragraph = $this->loadHtml('<p>' . $printed . '</p>')->getElementsByTagName('p')->item(0);
        self::assertInstanceOf(DOMElement::class, $paragraph);
        foreach ($paragraph->childNodes as $child) {
            self::assertSame(XML_TEXT_NODE, $child->nodeType, $printed);
        }

        // Two translations in one call, as in onclick="f('A', 'B')"
        $literal = '(\'(?:[^\'\\\\]|\\\\.)*\')';
        self::assertMatchesRegularExpression('/^f\\(' . $literal . ', ' . $literal . '\\)$/s', "f('$printed', '$printed')");
        self::assertSame(1, preg_match('/^f\\(' . $literal . ', /s', "f('$printed', '$printed')", $match));
        self::assertSame("'" . $printed . "'", $match[1]);
    }

    /**
     * As Mage_Core_Model_Translate::translate() does: a translation that is not a valid format is printed unformatted
     *
     * @param list<int> $arguments
     */
    private function format(string $format, array $arguments): string
    {
        try {
            return vsprintf($format, $arguments);
        } catch (ValueError) {
            return $format;
        }
    }

    /**
     * Printed inside a double- or single-quoted attribute, the text stays inside it, and the attribute value the
     * browser decodes contains no quote that could end a JavaScript string in an event handler
     */
    private function assertStaysInsideTheAttribute(string $printed): void
    {
        $dom = $this->loadHtml('<div><a title="' . $printed . '" class="k">t</a><a title=\'' . $printed . "' class='k'>t</a></div>");

        $links = $dom->getElementsByTagName('a');
        self::assertSame(2, $links->length, $printed);
        foreach ($links as $link) {
            self::assertInstanceOf(DOMElement::class, $link);
            $names = [];
            foreach ($link->attributes as $attribute) {
                $names[] = $attribute->nodeName;
            }

            self::assertSame(['title', 'class'], $names, $printed);
            self::assertSame('k', $link->getAttribute('class'));
            self::assertSame(1, $link->childNodes->length, $printed);
            self::assertDoesNotMatchRegularExpression('/["\'`]/', $link->getAttribute('title'), $printed);
        }
    }

    private function loadHtml(string $html): DOMDocument
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom;
    }

    private function getSubject(): Subject
    {
        /** @var Subject $subject */
        $subject = Mage::helper('core/translate');
        return $subject;
    }
}
