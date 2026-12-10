<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Base;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Templates that print a product URL into an inline event handler escape it for both contexts
 *
 * A product URL comes from its URL rewrite request path, and so does an add-to-cart URL for a product
 * with required options. The browser decodes HTML character references in an event handler attribute
 * before the script runs, so such a URL must go through escapeUrlForEventHandler(), not be printed as
 * it is or with escapeUrl() or jsQuoteEscape() alone.
 */
final class EventHandlerProductUrlTest extends TestCase
{
    /**
     * Expressions that print a product URL or an add-to-cart URL ($_cartUrl holds one in the list templates)
     */
    private const PRODUCT_URL_PATTERN = '/->(?:getProductUrl|getAddToCartUrl|getAddToCartUrlCustom|getSubmitUrl|getSubmitUrlCustom)\s*\(|\$_cartUrl\b/';

    private const ESCAPED_PATTERN = '/^\$this->escapeUrlForEventHandler\(.*\)$/s';

    /**
     * Every template in app/design, of every area and theme
     *
     * @group Template
     */
    public function testProductUrlsInEventHandlersAreEscaped(): void
    {
        $root = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'design';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));

        $checked = 0;
        $unescaped = [];
        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if (!$file->isFile()) {
                continue;
            }

            if ($file->getExtension() !== 'phtml') {
                continue;
            }

            foreach ($this->findEventHandlerEchoes((string) file_get_contents($file->getPathname())) as [$line, $expression]) {
                if (preg_match(self::PRODUCT_URL_PATTERN, $expression) !== 1) {
                    continue;
                }

                $checked++;
                if (preg_match(self::ESCAPED_PATTERN, $expression) !== 1) {
                    $unescaped[] = sprintf('%s:%d: %s', substr($file->getPathname(), strlen($root) + 1), $line, $expression);
                }
            }
        }

        sort($unescaped);
        self::assertSame([], $unescaped);
        // The storefront themes print product and add-to-cart URLs into dozens of handlers; none found means the scan broke
        self::assertGreaterThan(20, $checked);
    }

    /**
     * The scanner finds echoes in single-line and multi-line handlers, and skips commented-out markup.
     *
     * @group Template
     */
    public function testFindEventHandlerEchoes(): void
    {
        $template = <<<'PHTML'
            <a href="<?php echo $this->getProductUrl($_product) ?>" onclick="setLocation('<?php echo $this->getProductUrl($_product) ?>')">x</a>
            <button title="<?php echo $this->__("Add") ?>" onclick="customFormSubmit(
                '<?php echo $_cartUrl ?>',
                '<?php echo $_params ?>', 'post')">x</button>
            <?php /* <button onclick="setLocation('<?php echo $this->getAddToCartUrl($_product) ?>')"> */ ?>
            PHTML;

        self::assertSame(
            [[1, '$this->getProductUrl($_product)'], [2, '$_cartUrl'], [2, '$_params']],
            $this->findEventHandlerEchoes($template),
        );
    }

    /**
     * The expressions echoed inside on*="..." attributes, with the line each attribute starts on
     *
     * PHP comments are removed first, so markup that is commented out is not reported.
     *
     * @return list<array{int, string}>
     */
    private function findEventHandlerEchoes(string $template): array
    {
        $source = '';
        foreach (token_get_all($template) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                // Keep the line numbers of the rest of the template
                $source .= str_repeat("\n", substr_count($token[1], "\n"));
                continue;
            }

            $source .= is_array($token) ? $token[1] : $token;
        }

        // An attribute value runs to the next double quote outside PHP code
        preg_match_all('/\son[a-z]+\s*=\s*"((?:<\?php.*?\?>|[^"])*)"/s', $source, $attributes, PREG_OFFSET_CAPTURE);

        $echoes = [];
        foreach ($attributes[1] as [$value, $offset]) {
            $line = substr_count(substr($source, 0, $offset), "\n") + 1;
            preg_match_all('/<\?php\s+echo\s+(.*?)\s*;?\s*\?>/s', $value, $expressions);
            foreach ($expressions[1] as $expression) {
                $echoes[] = [$line, $expression];
            }
        }

        return $echoes;
    }
}
