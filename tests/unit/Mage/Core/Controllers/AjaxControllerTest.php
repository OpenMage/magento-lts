<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Controllers;

use Mage;
use Mage_Core_AjaxController as Subject;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_App;
use Mage_Core_Model_Config;
use Mage_Core_Model_Resource_Translate;
use Mage_Core_Model_Store;
use Mage_Core_Model_Translate;
use Mage_Core_Model_Translate_Expr;
use Mage_Core_Model_Translate_Inline;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;

/**
 * Inline translation writes: the switch that allows a write ("Enabled for Frontend" or "Enabled for Admin") follows
 * the store of the request, never a posted area, and the storefront endpoint needs the session's form key.
 *
 * @group Controller
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class AjaxControllerTest extends OpenMageTest
{
    private const FRONTEND_STORE_ID = 1;

    private const ADMIN_STORE_ID = 0;

    private const ORIGINAL = 'Mage_Adminhtml::Duplicate Product';

    /** @var array<string, array<string, array<string, string>>> */
    private array $classNameCache;

    private mixed $previousStore;

    private mixed $previousCurrentStore;

    private string $previousArea;

    /** @var array<string, mixed> */
    private array $previousPost;

    private mixed $previousRequestMethod;

    protected function setUp(): void
    {
        parent::setUp();
        $config = Mage::getConfig();
        $this->classNameCache = $this->getClassNameCacheProperty()->getValue($config);
        $cache = $this->classNameCache;
        $cache['global/models']['core_resource']['translate_string'] = TranslateStringResourceSpy::class;
        $this->getClassNameCacheProperty()->setValue($config, $cache);
        TranslateStringResourceSpy::$saved = [];
        TranslateStringResourceSpy::$deleted = [];

        $app = Mage::app();
        $this->previousStore = $this->getAppProperty('_store')->getValue($app);
        $this->previousCurrentStore = $this->getAppProperty('_currentStore')->getValue($app);
        $this->previousArea = (string) Mage::getDesign()->getArea();
        $this->previousPost = $_POST;
        $this->previousRequestMethod = $_SERVER['REQUEST_METHOD'] ?? null;
    }

    protected function tearDown(): void
    {
        $this->getClassNameCacheProperty()->setValue(Mage::getConfig(), $this->classNameCache);
        $app = Mage::app();
        $this->getAppProperty('_store')->setValue($app, $this->previousStore);
        $this->getAppProperty('_currentStore')->setValue($app, $this->previousCurrentStore);
        Mage::getDesign()->setArea($this->previousArea);
        $_POST = $this->previousPost;
        if ($this->previousRequestMethod === null) {
            unset($_SERVER['REQUEST_METHOD']);
        } else {
            $_SERVER['REQUEST_METHOD'] = $this->previousRequestMethod;
        }

        TranslateStringResourceSpy::$saved = [];
        TranslateStringResourceSpy::$deleted = [];
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{bool, bool, string, bool}>
     */
    public static function provideStorefrontSwitches(): iterable
    {
        // frontend switch, admin switch, posted area, written
        yield 'admin switch only, posted area adminhtml' => [false, true, 'adminhtml', false];
        yield 'admin switch only, no posted area' => [false, true, '', false];
        yield 'both switches off' => [false, false, 'adminhtml', false];
        yield 'frontend switch' => [true, false, 'frontend', true];
        yield 'frontend switch, posted area adminhtml' => [true, false, 'adminhtml', true];
    }

    /**
     * A storefront request is governed by "Enabled for Frontend" whatever area it posts
     * @dataProvider provideStorefrontSwitches
     */
    public function testStorefrontWriteFollowsTheFrontendSwitch(
        bool $frontendActive,
        bool $adminActive,
        string $postedArea,
        bool $expectWritten,
    ): void {
        $this->useStore(self::FRONTEND_STORE_ID, $frontendActive, $adminActive);

        $result = $this->dispatch([
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
            'area' => $postedArea,
            'translate' => [['original' => self::ORIGINAL, 'custom' => 'Copy product', 'perstore' => '0']],
        ]);

        self::assertSame(
            $expectWritten ? [[self::ORIGINAL, 'Copy product', 0]] : [],
            TranslateStringResourceSpy::$saved,
        );
        self::assertSame($expectWritten ? [[self::ORIGINAL, null, false]] : [], TranslateStringResourceSpy::$deleted);
        self::assertSame(['success' => true], $this->decode($result));
    }

    /**
     * @return iterable<string, array{string, null|array<array-key, mixed>|string}>
     */
    public static function provideInvalidFormKeys(): iterable
    {
        yield 'missing' => ['POST', null];
        yield 'wrong' => ['POST', 'not-the-form-key'];
        yield 'array' => ['POST', ['x']];
        yield 'GET request' => ['GET', 'valid'];
    }

    /**
     * Without the session's form key, a page on another site cannot make a visitor's browser write translations
     *
     * @param null|array<array-key, mixed>|string $formKey
     * @dataProvider provideInvalidFormKeys
     */
    public function testStorefrontWriteNeedsTheFormKey(string $method, null|array|string $formKey): void
    {
        $this->useStore(self::FRONTEND_STORE_ID, true, true);

        $post = ['translate' => [['original' => self::ORIGINAL, 'custom' => 'Copy product']]];
        if ($formKey !== null) {
            $post['form_key'] = $formKey === 'valid' ? Mage::getSingleton('core/session')->getFormKey() : $formKey;
        }

        $result = $this->dispatch($post, $method);

        self::assertSame([], TranslateStringResourceSpy::$saved);
        self::assertSame(
            ['error' => true, 'message' => 'Invalid form key. Please refresh the page.'],
            $this->decode($result),
        );
    }

    public function testStorefrontSkipsMalformedRows(): void
    {
        $this->useStore(self::FRONTEND_STORE_ID, true, false);

        $result = $this->dispatch([
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
            'translate' => [
                'not a row',
                ['original' => ['x'], 'custom' => 'Copy product'],
                ['original' => self::ORIGINAL],
                ['original' => self::ORIGINAL, 'custom' => 'Copy product'],
            ],
        ]);

        self::assertSame([[self::ORIGINAL, 'Copy product', 0]], TranslateStringResourceSpy::$saved);
        self::assertSame(['success' => true], $this->decode($result));
    }

    /**
     * @return iterable<string, array{int, bool, bool, string, list<array{string, string, int}>}>
     */
    public static function provideHelperAreas(): iterable
    {
        $written = [[self::ORIGINAL, 'Copy product', 0]];
        // store, frontend switch, admin switch, area passed by the caller, written
        yield 'storefront, admin switch, caller says adminhtml' => [self::FRONTEND_STORE_ID, false, true, 'adminhtml', []];
        yield 'storefront, frontend switch' => [self::FRONTEND_STORE_ID, true, false, 'frontend', $written];
        yield 'admin, admin switch' => [self::ADMIN_STORE_ID, false, true, 'adminhtml', $written];
        yield 'admin, admin switch, caller says frontend' => [self::ADMIN_STORE_ID, false, true, 'frontend', $written];
        yield 'admin, frontend switch only' => [self::ADMIN_STORE_ID, true, false, 'frontend', []];
    }

    /**
     * Third-party callers of the helper cannot choose the switch either
     *
     * @param list<array{string, string, int}> $expectedSaved
     * @dataProvider provideHelperAreas
     */
    public function testHelperTakesTheAreaFromTheStore(
        int $storeId,
        bool $frontendActive,
        bool $adminActive,
        string $callerArea,
        array $expectedSaved,
    ): void {
        $this->useStore($storeId, $frontendActive, $adminActive);

        $result = Mage::helper('core/translate')->apply(
            [['original' => self::ORIGINAL, 'custom' => 'Copy product']],
            $callerArea,
        );

        self::assertSame($expectedSaved, TranslateStringResourceSpy::$saved);
        self::assertSame('{"success":true}', $result);
    }

    /**
     * The model refuses an admin-area write outside the admin store, for code that sets the area itself
     */
    public function testModelRefusesAdminAreaOnTheStorefront(): void
    {
        $this->useStore(self::FRONTEND_STORE_ID, false, true);
        Mage::getDesign()->setArea('adminhtml');

        $model = new Mage_Core_Model_Translate_Inline();
        $model->processAjaxPost([['original' => self::ORIGINAL, 'custom' => 'Copy product']]);

        self::assertSame([], TranslateStringResourceSpy::$saved);
    }

    /**
     * A translation of a plain-text string is saved as plain text that cannot end an HTML attribute; a translation of
     * a string with markup keeps the markup the input filter allows
     */
    public function testStorefrontWriteSanitizesTheTranslation(): void
    {
        $this->useStore(self::FRONTEND_STORE_ID, true, false);
        $markupOriginal = 'Mage_Captcha::<strong>Attention</strong>: Captcha is case sensitive.';

        $result = $this->dispatch([
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
            'translate' => [
                [
                    'original' => 'Mage_Page::Account',
                    'custom' => 'Account <a title="autofocus tabindex=1 onfocusin=alert(document.domain) x=">.</a>',
                ],
                ['original' => "Mage_Customer::Don't have an account?", 'custom' => "Vous n'avez pas de \"compte\" ?"],
                ['original' => $markupOriginal, 'custom' => '<strong>Achtung</strong>: Groß-/Kleinschreibung "beachten"'],
            ],
        ]);

        self::assertSame(['success' => true], $this->decode($result));
        self::assertSame(
            [
                ['Mage_Page::Account', 'Account .', 0],
                ["Mage_Customer::Don't have an account?", 'Vous n’avez pas de “compte” ?', 0],
                [$markupOriginal, '<strong>Achtung</strong>: Groß-/Kleinschreibung "beachten"', 0],
            ],
            TranslateStringResourceSpy::$saved,
        );
    }

    /**
     * The admin endpoint, Mage_Adminhtml_AjaxController::translateAction(), passes its posts to this helper, which
     * saves through the same model. The controller itself ends the request with exit(), so it is not dispatched here.
     */
    public function testAdminHelperWriteSanitizesTheTranslation(): void
    {
        $this->useStore(self::ADMIN_STORE_ID, false, true);

        Mage::helper('core/translate')->apply(
            [['original' => 'Mage_Adminhtml::User Menu', 'custom' => 'Menu <a title="x onfocus=alert(1) y=">.</a>']],
            'adminhtml',
        );

        self::assertSame([['Mage_Adminhtml::User Menu', 'Menu .', 0]], TranslateStringResourceSpy::$saved);
    }

    /**
     * A translation saved from the storefront for all store views (store 0) is loaded by the admin translator too,
     * where an admin grid formats "Total %d records found" with the number of records. A "%c" conversion in it would
     * print the character for that number (316 records: "<"), so it is saved to print literally.
     */
    public function testStorefrontWriteCannotFormatMarkupIntoAdminPages(): void
    {
        $this->useStore(self::FRONTEND_STORE_ID, true, false);
        $original = 'Mage_Adminhtml::Total %d records found';

        $this->dispatch([
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
            'translate' => [['original' => $original, 'custom' => 'Total %1$cimg src=x onerror=alert(1) x= records']],
        ]);

        self::assertSame([[$original, 'Total %%1$cimg src=x onerror=alert(1) x= records', 0]], TranslateStringResourceSpy::$saved);

        $rows = [];
        foreach (TranslateStringResourceSpy::$saved as [$string, $translation]) {
            $rows[$string] = $translation;
        }

        $resource = new class extends Mage_Core_Model_Resource_Translate {
            /** @var array<string, string> */
            public array $rows = [];

            /**
             * @return array<string, string>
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
        $translator->setConfig([Mage_Core_Model_Translate::CONFIG_KEY_AREA => 'adminhtml']);
        $translator->loadDbTranslation();

        self::assertSame(
            'Total %1$cimg src=x onerror=alert(1) x= records',
            $translator->translate([new Mage_Core_Model_Translate_Expr('Total %d records found', 'Mage_Adminhtml'), 316]),
        );
    }

    /**
     * The table holds 255 characters: a longer string could never be found again and is not saved, and a longer
     * translation is cut before it is sanitized
     */
    public function testStorefrontWriteIsLimitedToTheColumnLength(): void
    {
        $this->useStore(self::FRONTEND_STORE_ID, true, false);
        $long = 'Mage_Page::' . str_repeat('ä', 244);

        $this->dispatch([
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
            'translate' => [
                ['original' => $long . 'x', 'custom' => 'Konto'],
                ['original' => $long, 'custom' => str_repeat('ö', 250) . '"abcde"'],
            ],
        ]);

        self::assertSame([[$long, str_repeat('ö', 250) . '”abcd', 0]], TranslateStringResourceSpy::$saved);
    }

    /**
     * @param array<string, mixed> $post
     */
    private function dispatch(array $post, string $method = 'POST'): string
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_POST = $post;

        $request = new Mage_Core_Controller_Request_Http('http://localhost/core/ajax/translate');
        $request->setActionName('translate');

        $response = new Mage_Core_Controller_Response_Http();

        (new Subject($request, $response))->translateAction();

        $body = $response->getBody();
        self::assertIsString($body);

        return $body;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $body): array
    {
        $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * Make a store with the given inline translation switches the current one, with no developer IP restriction
     */
    private function useStore(int $storeId, bool $frontendActive, bool $adminActive): void
    {
        $store = new Mage_Core_Model_Store();
        $store->setId($storeId)->setCode($storeId === self::ADMIN_STORE_ID ? 'admin' : 'default');
        $store->setConfigCache([
            'dev/translate_inline/active' => $frontendActive ? '1' : '0',
            'dev/translate_inline/active_admin' => $adminActive ? '1' : '0',
            'dev/restrict/allow_ips' => '',
        ]);

        // An installed store resolves the current store, an uninstalled one the default store
        $app = Mage::app();
        $this->getAppProperty('_store')->setValue($app, $store);
        $this->getAppProperty('_currentStore')->setValue($app, $store);
        self::assertSame($store, $app->getStore());

        Mage::getDesign()->setArea('frontend');
    }

    private function getClassNameCacheProperty(): ReflectionProperty
    {
        return new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
    }

    private function getAppProperty(string $name): ReflectionProperty
    {
        return new ReflectionProperty(Mage_Core_Model_App::class, $name);
    }
}
