<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use DOMDocument;
use Mage;
use Mage_Core_Block_Template;
use Mage_Core_Helper_Data as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Helper\EscapeUrlForEventHandlerTrait;

final class EscapeUrlForEventHandlerTest extends OpenMageTest
{
    use EscapeUrlForEventHandlerTrait;

    private static Subject $subject;

    protected function setUp(): void
    {
        self::$subject = Mage::helper('core');
    }

    /**
     * The URL is encoded once for each context: what the script receives, after the browser decodes the
     * attribute, is the URL with "&amp;" separators turned back into "&", inside one string literal.
     */
    #[Group('Helper')]
    #[DataProvider('provideEscapeUrlForEventHandlerData')]
    public function testEscapeUrlForEventHandler(string $expected, ?string $url, string $received): void
    {
        $escaped = self::$subject->escapeUrlForEventHandler($url);

        self::assertSame($expected, $escaped);
        self::assertSame($received, $this->readStringLiteralInAttribute($escaped));
        self::assertSame($expected, (new Mage_Core_Block_Template())->escapeUrlForEventHandler($url));
    }

    /**
     * Whatever the text, the browser hands the script the jsQuoteEscape()d text inside one string literal, with
     * the attribute delimited by either quote character. Character references already in the text are not decoded
     * into quotes.
     */
    #[Group('Helper')]
    #[DataProvider('provideEscapeJsStringForEventHandlerData')]
    public function testEscapeJsStringForEventHandler(?string $text): void
    {
        self::assertSame(
            "confirm('" . self::$subject->jsQuoteEscape((string) $text) . "')",
            $this->getDecodedOnclick(
                '<button onclick="confirm(\'' . self::$subject->escapeJsStringForEventHandler($text) . '\')"></button>',
            ),
        );
        self::assertSame(
            'confirm("' . self::$subject->jsQuoteEscape((string) $text, '"') . '")',
            $this->getDecodedOnclick(
                "<button onclick='confirm(\"" . self::$subject->escapeJsStringForEventHandler($text, '"') . "\")'></button>",
            ),
        );
    }

    /**
     * Parse the HTML as a browser does and return the onclick attribute of its only button, with character
     * references decoded
     */
    private function getDecodedOnclick(string $html): string
    {
        $document = new DOMDocument();
        self::assertTrue($document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        ));

        $buttons = $document->getElementsByTagName('button');
        self::assertCount(1, $buttons);
        self::assertSame(0, $document->getElementsByTagName('img')->length);
        self::assertSame(0, $document->getElementsByTagName('script')->length);

        return (string) $buttons->item(0)?->getAttribute('onclick');
    }

    /**
     * What a script receives from '<attribute text>' inside an event handler attribute
     *
     * Fails if the decoded attribute value would end the single-quoted string literal early.
     */
    private function readStringLiteralInAttribute(string $attribute): string
    {
        self::assertStringNotContainsString('"', $attribute, 'The attribute value is not closed early');
        $script = html_entity_decode($attribute, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $value = '';
        $length = strlen($script);
        for ($i = 0; $i < $length; $i++) {
            $character = $script[$i];
            self::assertNotSame("'", $character, 'The string literal is not ended early: ' . $script);
            if ($character !== '\\') {
                $value .= $character;
                continue;
            }

            $next = $script[++$i] ?? '';
            if ($next === 'u') {
                $value .= mb_chr((int) hexdec(substr($script, $i + 1, 4)), 'UTF-8');
                $i += 4;
                continue;
            }

            $value .= match ($next) {
                'n'     => "\n",
                'r'     => "\r",
                default => $next,
            };
        }

        return $value;
    }
}
