<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

/**
 * Core data helper
 *
 * @package    Mage_Core
 */
class Mage_Core_Helper_Translate extends Mage_Core_Helper_Abstract
{
    /**
     * Passes of decoding references and removing tags after which a translation is treated as nested on purpose
     */
    private const MAX_DECODE_PASSES = 10;

    /**
     * A "%%" or a sprintf() conversion: argument number, flags (a "'" takes the next byte as padding), width,
     * precision, an ignored "l" and the type, which is captured
     */
    private const CONVERSION_PATTERN = '/%(?:%|(?:\d*\$)?(?:[-+ 0]|\'[\s\S])*(?:\*(?:\d*\$)?|\d+)?(?:\.(?:\*(?:\d*\$)?|\d*))?l?([\s\S]?))/';

    protected $_moduleName = 'Mage_Core';

    /**
     * Save translation data to database for the area of the current request
     *
     * The area decides which inline translation switch allows the write ("Enabled for Admin" or "Enabled for
     * Frontend"), so it is never taken from the caller: admin requests write admin translations and every other
     * request writes storefront translations.
     *
     * @param  array       $translate
     * @param  null|string $area       Ignored: the area follows the current store
     * @param  string      $returnType
     * @return bool|string
     * @phpstan-return ($returnType is 'json' ? string : bool)
     */
    public function apply($translate, $area, $returnType = 'json')
    {
        try {
            Mage::getDesign()->setArea($this->getAreaForCurrentStore());

            Mage::getModel('core/translate_inline')->processAjaxPost($translate);
            return $returnType == 'json' ? Mage::helper('core')->jsonEncode(['success' => true]) : true;
        } catch (Mage_Core_Exception $exception) {
            $message = $exception->getMessage();
        } catch (Exception $exception) {
            Mage::logException($exception);
            $message = $this->__('The translation could not be saved.');
        }

        return $returnType == 'json'
            ? Mage::helper('core')->jsonEncode(['error' => true, 'message' => $message])
            : false;
    }

    /**
     * Reduce a database translation to text that cannot end the HTML attribute or JavaScript string it is printed in
     *
     * Templates print translations without escaping, and many print them inside attributes (title, alt, placeholder,
     * value or event handlers) or JavaScript strings. Translations of strings that contain markup are printed as HTML
     * content and keep their markup.
     *
     * For any other string the translation is reduced to plain text:
     * - character references are decoded, so none can turn into a quote when the browser parses an attribute;
     * - tags are removed;
     * - straight quotes and backticks become typographic quotes and apostrophes (“ ” ‘ ’), which display the same
     *   in HTML, in JavaScript strings and in plain text such as PDFs;
     * - a backslash that does not start one of the escapes \\, \n, \r or \t becomes a fullwidth reverse solidus (＼),
     *   so it cannot escape the quote that ends a JavaScript string;
     * - the remaining "<" and ">" become "&lt;" and "&gt;".
     *
     * When the source string has conversions such as "%s" or "%d", its callers format the translation with arguments.
     * Then each "%c" conversion of the translation ("%c", "%1$c", also with flags, padding, width or precision), with
     * or without markup, is printed literally: its "%" is doubled (escapeCharConversions()). "%c" prints the character
     * whose code is the argument, so a number could put back any character removed above. "%%" and the other
     * conversions are kept. A translation of a string without conversions is printed as it is, without formatting, so
     * its "%" signs stay single; Mage_Core_Model_Translate::translate() escapes "%c" again if it formats one anyway.
     *
     * The result is stable: sanitizing it again returns it unchanged.
     *
     * @param string $original Source string, with or without its module prefix ("Mage_Page::Account")
     */
    public function sanitizeTranslation(string $original, string $translation): string
    {
        if (!$this->isMarkupString($original) && strpbrk($translation, '<>"\'`&\\') !== false) {
            $translation = $this->reduceToPlainText($translation);
        }

        return $this->isFormatString($original) ? $this->escapeCharConversions($translation) : $translation;
    }

    /**
     * Whether a source string has sprintf() conversions, so that its translation is formatted with arguments
     *
     * Like isMarkupString(), only the text after the last scope separator decides. A conversion with a space flag
     * does not count: in source strings, "% " is a percent sign followed by a word ("100% off", "% of Price").
     */
    protected function isFormatString(string $original): bool
    {
        $parts = explode(Mage_Core_Model_Translate::SCOPE_SEPARATOR, $original);
        $source = end($parts);
        if (!str_contains($source, '%')) {
            return false;
        }

        preg_match_all(self::CONVERSION_PATTERN, $source, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $type = $match[1] ?? '';
            if ($type !== '' && str_contains('bcdeEfFgGosuxX', $type) && !str_contains($match[0], ' ')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a source string contains markup, so that its translation is printed as HTML content
     *
     * A request can choose the scope of some keys ("frontend/default/<theme>::Account"), and the string itself may
     * contain the separator too. Only the text after the last separator is part of the string whatever the scope is,
     * so it alone decides.
     */
    protected function isMarkupString(string $original): bool
    {
        $parts = explode(Mage_Core_Model_Translate::SCOPE_SEPARATOR, $original);

        return preg_match('#<[a-z/!]#i', end($parts)) === 1;
    }

    /**
     * Reduce a translation to plain text that cannot end an HTML attribute or a JavaScript string
     */
    protected function reduceToPlainText(string $translation): string
    {
        $text = mb_scrub($translation, 'UTF-8');

        // Decode references and remove tags until neither is left. Every pass that changes the string makes it
        // shorter. Text nested deeper than any real translation loses every "&", "<" and ">" instead, which keeps
        // the work bounded and leaves nothing that could still be a reference or a tag.
        $passes = 0;
        do {
            $previous = $text;
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = (string) preg_replace('#<!--.*?-->|</?[a-z][^<>]*>#is', '', $text);
        } while ($text !== $previous && ++$passes < self::MAX_DECODE_PASSES);

        if ($text !== $previous) {
            $text = str_replace(['&', '<', '>'], '', $text);
        }

        // Browsers also decode numeric references and "&quot" without the semicolon, which PHP leaves alone
        $text = (string) preg_replace('/&(?=#|quot)/i', '&amp;', $text);

        // A quote at the start or after a space, an opening bracket or an opening quote opens, any other closes
        $opening = '(?<=^|[\s(\[{«‹„“‘])';
        $text = (string) preg_replace(
            ['/' . $opening . '"/u', '/"/', '/' . $opening . "['`]/u", "/['`]/"],
            ['“', '”', '‘', '’'],
            $text,
        );

        // Pairs and the line break and tab escapes stay, for translations printed in JavaScript strings
        $text = (string) preg_replace_callback(
            '/\\\\[\\\\nrt]?/',
            static fn(array $match): string => $match[0] === '\\' ? '＼' : $match[0],
            $text,
        );

        return str_replace(['<', '>'], ['&lt;', '&gt;'], $text);
    }

    /**
     * Double the "%" of every "%c" conversion, so that it prints literally
     *
     * The pattern follows the conversion syntax of sprintf(): an argument number, flags (a "'" takes the next byte
     * as padding), a width and a precision (each a number, or "*" with an optional argument number), an ignored
     * "l" and the type. A "%" used as padding is doubled as well.
     */
    public function escapeCharConversions(string $translation): string
    {
        if (!str_contains($translation, '%')) {
            return $translation;
        }

        return (string) preg_replace_callback(
            self::CONVERSION_PATTERN,
            static fn(array $match): string => ($match[1] ?? '') === 'c' ? str_replace('%', '%%', $match[0]) : $match[0],
            $translation,
        );
    }

    /**
     * Design area whose inline translation switch applies to the current store
     */
    protected function getAreaForCurrentStore(): string
    {
        return Mage::app()->getStore()->isAdmin()
            ? Mage_Core_Model_App_Area::AREA_ADMINHTML
            : Mage_Core_Model_App_Area::AREA_FRONTEND;
    }
}
