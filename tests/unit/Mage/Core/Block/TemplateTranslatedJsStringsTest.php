<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Block;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Translations are data: inline translation and locale packs can put quotes, backslashes and markup in them.
 * A core template that prints a translated string into a script block or an event-handler attribute must
 * escape it for that context:
 * - in a script block: jsQuoteEscape() (or JSON encoding)
 * - in an on* attribute: quoteEscape($text, true), or jsQuoteEscape() combined with HTML escaping
 */
final class TemplateTranslatedJsStringsTest extends TestCase
{
    private const DESIGN_DIRS = ['app/design/adminhtml', 'app/design/frontend'];

    private const SCRIPT_SAFE = '/jsQuoteEscape|escapeJs|json_?encode|Zend_Json::encode|quoteEscape\([^;]*,\s*true\)/i';

    public function testTranslatedStringsAreEscapedForJavaScript(): void
    {
        $root = dirname(__DIR__, 5);
        $unsafe = [];
        foreach (self::DESIGN_DIRS as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir));
            /** @var SplFileInfo $file */
            foreach ($files as $file) {
                if ($file->isFile() && $file->getExtension() === 'phtml') {
                    $path = $file->getPathname();
                    foreach ($this->findUnsafeEchoes((string) file_get_contents($path)) as $line => $code) {
                        $unsafe[] = substr($path, strlen($root) + 1) . ':' . $line . ': ' . $code;
                    }
                }
            }
        }

        self::assertSame([], $unsafe, 'Translated strings printed into JavaScript without escaping');
    }

    /**
     * @return array<int, string> line => PHP code
     */
    private function findUnsafeEchoes(string $template): array
    {
        $contexts = $this->findJsContexts($template);
        if ($contexts === []) {
            return [];
        }

        // Variables assigned a translation, such as $label = $this->__('...')
        preg_match_all('/(\$\w+)\s*=\s*[^;\n]*__\(/', $template, $matches);
        $translatedVars = array_values(array_unique($matches[1]));

        $unsafe = [];
        preg_match_all('/<\?(?:php\b|=)(.*?)\?>/s', $template, $blocks, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        foreach ($blocks as $block) {
            [$tag, $offset] = $block[0];
            $code = $block[1][0];
            if (!str_starts_with($tag, '<?=') && preg_match('/\becho\b/', $code) !== 1) {
                continue;
            }

            if (!str_contains($code, '__(') && !$this->usesAnyVariable($code, $translatedVars)) {
                continue;
            }

            $context = null;
            foreach ($contexts as [$start, $end, $type]) {
                if ($offset >= $start && $offset < $end) {
                    $context = $type;
                    break;
                }
            }

            if ($context !== null && !$this->isEscaped($code, $context)) {
                $unsafe[substr_count($template, "\n", 0, $offset) + 1] = trim($code);
            }
        }

        return $unsafe;
    }

    /**
     * @param list<string> $variables
     */
    private function usesAnyVariable(string $code, array $variables): bool
    {
        foreach ($variables as $variable) {
            if (preg_match('/' . preg_quote($variable, '/') . '\b/', $code) === 1) {
                return true;
            }
        }

        return false;
    }

    private function isEscaped(string $code, string $context): bool
    {
        if ($context === 'script') {
            return preg_match(self::SCRIPT_SAFE, $code) === 1;
        }

        // An attribute value is HTML-decoded before it runs as JavaScript, so it needs both escapes
        if (preg_match('/quoteEscape\([^;]*,\s*true\)/', $code) === 1) {
            return true;
        }

        return str_contains($code, 'jsQuoteEscape')
            && preg_match('/escapeHtml|(?<!js)quoteEscape\(/i', $code) === 1;
    }

    /**
     * Byte ranges of script blocks and on* attribute values
     *
     * @return list<array{int, int, string}>
     */
    private function findJsContexts(string $template): array
    {
        $contexts = [];
        preg_match_all('#<script\b[^>]*>(.*?)</script>#si', $template, $scripts, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        foreach ($scripts as $script) {
            $contexts[] = [$script[1][1], $script[1][1] + strlen($script[1][0]), 'script'];
        }

        preg_match_all('/\son[a-z]+\s*=\s*(["\'])/i', $template, $attributes, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        $length = strlen($template);
        foreach ($attributes as $attribute) {
            $quote = $attribute[1][0];
            $start = $attribute[0][1] + strlen($attribute[0][0]);
            $position = $start;
            while ($position < $length) {
                if (substr_compare($template, '<?', $position, 2) === 0) {
                    $close = strpos($template, '?>', $position);
                    if ($close === false) {
                        break;
                    }

                    $position = $close + 2;
                    continue;
                }

                if ($template[$position] === $quote) {
                    break;
                }

                $position++;
            }

            $contexts[] = [$start, $position, 'attribute'];
        }

        return $contexts;
    }
}
