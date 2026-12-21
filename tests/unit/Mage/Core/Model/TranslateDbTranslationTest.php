<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Mage;
use Mage_Adminhtml_Block_Page_Header;
use Mage_Core_Block_Template;
use Mage_Core_Model_App;
use Mage_Core_Model_Resource_Translate;
use Mage_Core_Model_Translate;
use Mage_Core_Model_Translate_Expr;
use Mage_Page_Block_Html_Header;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\SeparateProcessErrorHandlerTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionProperty;
use Varien_Object;

/**
 * Translations loaded from the database (core_translate), including rows saved before they were sanitized on save,
 * cannot end the HTML attribute a template prints them in
 */
final class TranslateDbTranslationTest extends OpenMageTest
{
    use SeparateProcessErrorHandlerTrait;

    private const PAYLOAD = 'Account <a title="autofocus tabindex=1 onfocusin=alert(document.domain) x=">.</a>';

    private const MARKUP_ORIGINAL = 'There is <a href="%s">1 item</a> in your cart.';

    public function testDatabaseTranslationsAreSanitizedWhenLoaded(): void
    {
        $translator = $this->createTranslator([
            'Mage_Page::Account' => self::PAYLOAD,
            "Mage_Customer::Don't have an account?" => "Vous n'avez pas de compte ?",
            'Mage_Checkout::' . self::MARKUP_ORIGINAL => 'Il y a <a href="%s">1 article</a> dans votre panier.',
            'Mage_Page::Search' => null,
        ]);

        self::assertSame('Account .', $translator->translate([new Mage_Core_Model_Translate_Expr('Account', 'Mage_Page')]));
        self::assertSame(
            'Vous n’avez pas de compte ?',
            $translator->translate([new Mage_Core_Model_Translate_Expr("Don't have an account?", 'Mage_Customer')]),
        );
        self::assertSame(
            'Il y a <a href="/cart">1 article</a> dans votre panier.',
            $translator->translate([new Mage_Core_Model_Translate_Expr(self::MARKUP_ORIGINAL, 'Mage_Checkout'), '/cart']),
        );
        self::assertSame('', $translator->translate([new Mage_Core_Model_Translate_Expr('Search', 'Mage_Page')]));
    }

    /**
     * A row saved before translations were sanitized, for all store views (store 0), is loaded by the admin
     * translator too. Formatted with a number, "%c" could print any character, such as "<" for 60 (316 is 60 modulo
     * 256), so it is printed literally.
     *
     * @return iterable<string, array{string, string, list<float|int|string>, string}>
     */
    public static function provideFormattedRows(): iterable
    {
        // string, row, arguments, printed
        yield 'positional, admin grid total' => [
            'Total %d records found',
            'Total %1$cimg src=x onerror=alert(1) x= records',
            [316],
            'Total %1$cimg src=x onerror=alert(1) x= records',
        ];
        yield 'plain, admin grid total' => ['Total %d records found', 'Total %cb%c %d', [60, 62, 3], 'Total %cb%c 60'];
        // In a translation of a plain-text string, "'" becomes "’", so a padding flag makes the format invalid and
        // the translation is printed unformatted
        yield 'flags and padding' => ['Total %d records found', "%'x-3.1c%+05c", [34, 39], '%’x-3.1c%%+05c'];
        yield 'markup string' => [
            self::MARKUP_ORIGINAL,
            'Il y a <a href="%s">%2$cb%2$c</a>',
            ['/cart', 60],
            'Il y a <a href="/cart">%2$cb%2$c</a>',
        ];
        yield 'markup string, flags and padding' => [
            self::MARKUP_ORIGINAL,
            "<a href=\"%s\">%'x-3.1c %+05c</a>",
            ['/cart', 34],
            "<a href=\"/cart\">%'x-3.1c %+05c</a>",
        ];
        yield 'markup string, padding character "%"' => [self::MARKUP_ORIGINAL, "<a href=\"%s\">%'%c</a>", ['/cart', 60], "<a href=\"/cart\">%'%c</a>"];
        yield 'other conversions are kept' => ['Total %d records found', '%%: %2$s/%1$05.1f %3$x', [1.5, 'a', 255], '%: a/001.5 ff'];
    }

    /**
     * @param list<float|int|string> $arguments
     */
    #[DataProvider('provideFormattedRows')]
    public function testCharConversionsInStoredRowsArePrintedLiterally(
        string $string,
        string $row,
        array $arguments,
        string $printed,
    ): void {
        $translator = $this->createTranslator(['Mage_Adminhtml::' . $string => $row]);
        $translator->setConfig([Mage_Core_Model_Translate::CONFIG_KEY_AREA => 'adminhtml']);

        self::assertSame(
            $printed,
            $translator->translate([new Mage_Core_Model_Translate_Expr($string, 'Mage_Adminhtml'), ...$arguments]),
        );
    }

    /**
     * A translation that is not formatted keeps its percent signs, also one that reads like "%c": only formatting
     * turns it into a character
     */
    public function testPercentSignsOfUnformattedTranslationsArePrintedAsTheyAre(): void
    {
        $translator = $this->createTranslator(['Mage_Catalog::Material' => '100% Baumwolle, %c']);

        self::assertSame('100% Baumwolle, %c', $translator->translate([new Mage_Core_Model_Translate_Expr('Material', 'Mage_Catalog')]));
    }

    /**
     * A caller may format the translation of a string without conversions anyway: "%c" is printed literally then too
     */
    public function testCharConversionsAreEscapedWheneverTheTranslationIsFormatted(): void
    {
        $translator = $this->createTranslator(['Mage_Catalog::Material' => 'Material %cb%c']);

        self::assertSame('Material %cb%c', $translator->translate([new Mage_Core_Model_Translate_Expr('Material', 'Mage_Catalog'), 60, 62]));
    }

    /**
     * Translation data cached by a version that did not sanitize database translations is not used
     */
    public function testCacheIdDiffersFromVersionsWithoutSanitizing(): void
    {
        $translator = new Mage_Core_Model_Translate();
        $translator->setConfig([Mage_Core_Model_Translate::CONFIG_KEY_AREA => 'frontend']);

        self::assertStringStartsWith('translate_s1_', $translator->getCacheId());
    }

    /**
     * The admin header prints "User Menu" in a title attribute on every admin page. It escapes the translation, which
     * may also come from a CSV file that is not sanitized.
     */
    #[RunInSeparateProcess]
    public function testAdminHeaderKeepsTheTranslationInsideTheTitle(): void
    {
        $this->useUnsanitizedTranslations(['Mage_Adminhtml::User Menu' => self::PAYLOAD]);
        Mage::app()->getStore()->setConfig('admin/global_search/enable', '0');

        $block = new class extends Mage_Adminhtml_Block_Page_Header {
            /**
             * @return Varien_Object
             */
            public function getUser()
            {
                return new Varien_Object(['username' => 'admin']);
            }
        };

        $link = $this->findLink($this->render($block, 'adminhtml/openmage/default/template/page/header.phtml'), 'onclick');

        self::assertSame(['href', 'onclick', 'title'], $this->getAttributeNames($link));
        self::assertSame(self::PAYLOAD, $link->getAttribute('title'));
    }

    /**
     * The rwd storefront header prints "Account" in a title attribute on every storefront page. It escapes the
     * translation, which may also come from a CSV file that is not sanitized.
     */
    #[RunInSeparateProcess]
    public function testStorefrontHeaderKeepsTheTranslationInsideTheTitle(): void
    {
        $this->useUnsanitizedTranslations(['Mage_Page::Account' => self::PAYLOAD, 'Mage_Page::Search' => 'Suche "alles"']);

        $html = $this->render(new Mage_Page_Block_Html_Header(), 'frontend/rwd/default/template/page/html/header.phtml');

        $account = $this->findLink($html, 'data-target-element');
        self::assertSame(['href', 'data-target-element', 'class', 'title'], $this->getAttributeNames($account));
        self::assertSame(self::PAYLOAD, $account->getAttribute('title'));

        $search = $this->findLink($html, 'title', '#header-search');
        self::assertSame(['href', 'class', 'title'], $this->getAttributeNames($search));
        self::assertSame('Suche "alles"', $search->getAttribute('title'));
    }

    /**
     * @param array<string, null|string> $rows
     */
    private function createTranslator(array $rows): Mage_Core_Model_Translate
    {
        $resource = new class extends Mage_Core_Model_Resource_Translate {
            /** @var array<string, null|string> */
            public array $rows = [];

            /**
             * @return array<string, null|string>
             */
            public function getTranslationArray($storeId = null, $locale = null)
            {
                return $this->rows;
            }
        };
        $resource->rows = $rows;

        $translator = new class extends Mage_Core_Model_Translate {
            public Mage_Core_Model_Resource_Translate $resource;

            public function getResource()
            {
                return $this->resource;
            }

            public function loadDbTranslation(): void
            {
                $this->_loadDbTranslation();
            }
        };
        $translator->resource = $resource;
        $translator->loadDbTranslation();

        return $translator;
    }

    /**
     * Use translations as a theme's translate.csv adds them (with no scope), without sanitizing
     *
     * @param array<string, string> $translations
     */
    private function useUnsanitizedTranslations(array $translations): void
    {
        $translator = new class extends Mage_Core_Model_Translate {
            /**
             * @param array<string, string> $translations
             */
            public function addTranslations(array $translations): void
            {
                $this->_addData($translations, '');
            }
        };
        $translator->addTranslations($translations);

        (new ReflectionProperty(Mage_Core_Model_App::class, '_translator'))->setValue(Mage::app(), $translator);
    }

    private function render(Mage_Core_Block_Template $block, string $template): string
    {
        $block->setScriptPath(Mage::getBaseDir('design'));
        return $block->fetchView($template);
    }

    private function findLink(string $html, string $attribute, ?string $href = null): DOMElement
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $query = '//a[@' . $attribute . ($href === null ? '' : ' and @href="' . $href . '"') . ']';
        $links = (new DOMXPath($dom))->query($query);
        self::assertNotFalse($links);
        self::assertSame(1, $links->length, $html);
        $link = $links->item(0);
        self::assertInstanceOf(DOMElement::class, $link);

        return $link;
    }

    /**
     * @return list<string>
     */
    private function getAttributeNames(DOMElement $element): array
    {
        $names = [];
        foreach ($element->attributes as $attribute) {
            $names[] = $attribute->nodeName;
        }

        return $names;
    }
}
