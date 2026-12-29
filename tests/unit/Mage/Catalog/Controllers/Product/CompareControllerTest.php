<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Controllers\Product;

use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Session;
use Mage_Catalog_Model_Product_Compare_List;
use Mage_Catalog_Model_Session;
use Mage_Catalog_Product_CompareController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Changing the comparison list requires the visitor's form key
 */
final class CompareControllerTest extends OpenMageTest
{
    private const FORM_KEY = 'TestFormKey123';

    private const REGISTRY_KEYS = ['_singleton/core/session', '_singleton/catalog/session', '_singleton/catalog/product_compare_list'];

    protected function setUp(): void
    {
        parent::setUp();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);
        $this->registerSingleton('core/session', $coreSession);
    }

    protected function tearDown(): void
    {
        foreach (self::REGISTRY_KEYS as $key) {
            Mage::unregister($key);
        }

        parent::tearDown();
    }

    /**
     * @group Controller
     */
    #[DataProvider('provideInvalidFormKeyAndAjax')]
    public function testRemoveWithoutValidFormKeyRemovesNothing(?string $formKey, bool $isAjax): void
    {
        $this->registerCatalogSession('Invalid form key. Please refresh the page.');

        $controller = $this->createController(['isProductAvailable', '_redirectReferer'], $formKey, ['product' => '42'] + ($isAjax ? ['isAjax' => '1'] : []));
        $controller->expects(self::never())->method('isProductAvailable');
        $controller->expects($isAjax ? self::never() : self::once())->method('_redirectReferer')->willReturnSelf();

        $controller->removeAction();
    }

    /**
     * @group Controller
     */
    public function testRemoveWithFormKeyProceeds(): void
    {
        $this->registerCatalogSession(null);

        $controller = $this->createController(['isProductAvailable', '_redirectReferer'], self::FORM_KEY, ['product' => '42']);
        $controller->expects(self::once())->method('isProductAvailable')->with(42)->willReturn(false);
        $controller->expects(self::once())->method('_redirectReferer')->willReturnSelf();

        $controller->removeAction();
    }

    /**
     * @group Controller
     */
    #[DataProvider('provideInvalidFormKey')]
    public function testClearWithoutValidFormKeyClearsNothing(?string $formKey): void
    {
        $this->registerCatalogSession('An error occurred while clearing comparison list.');

        $controller = $this->createController(['_redirectReferer'], $formKey);
        $controller->expects(self::once())->method('_redirectReferer')->willReturnSelf();

        $controller->clearAction();
    }

    /**
     * The comparison list URL lists the compared products; they are added to the list only with the form key
     *
     * @group Controller
     */
    #[DataProvider('provideFormKeyForList')]
    public function testIndexAddsListedProductsOnlyWithFormKey(?string $formKey, bool $added): void
    {
        $list = $this->createPartialMock(Mage_Catalog_Model_Product_Compare_List::class, ['addProducts']);
        $list->expects($added ? self::once() : self::never())->method('addProducts')->with(['3', '4'])->willReturnSelf();
        $this->registerSingleton('catalog/product_compare_list', $list);

        $controller = $this->createController(['_redirect', 'loadLayout', 'renderLayout'], $formKey, ['items' => '3,4']);
        $controller->expects(self::once())->method('_redirect')->with('*/*/*')->willReturnSelf();
        $controller->expects(self::never())->method('renderLayout');

        $controller->indexAction();
    }

    /**
     * @return iterable<string, array{?string, bool}>
     */
    public static function provideInvalidFormKeyAndAjax(): iterable
    {
        foreach (self::provideInvalidFormKey() as $keyName => [$formKey]) {
            yield "$keyName" => [$formKey, false];
            yield "$keyName, Ajax" => [$formKey, true];
        }
    }

    /**
     * @return iterable<string, array{?string, bool}>
     */
    public static function provideFormKeyForList(): iterable
    {
        yield 'form key' => [self::FORM_KEY, true];
        foreach (self::provideInvalidFormKey() as $keyName => [$formKey]) {
            yield $keyName => [$formKey, false];
        }
    }

    /**
     * @param null|string $error the error the action reports, none if null
     */
    private function registerCatalogSession(?string $error): void
    {
        $session = $this->createPartialMock(Mage_Catalog_Model_Session::class, ['addError', 'addSuccess']);
        if ($error === null) {
            $session->expects(self::never())->method('addError');
        } else {
            $session->expects(self::once())->method('addError')->with($error)->willReturnSelf();
        }

        $session->expects(self::never())->method('addSuccess');
        $this->registerSingleton('catalog/session', $session);
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function provideInvalidFormKey(): iterable
    {
        yield 'no form key' => [null];
        yield 'another form key' => ['OtherFormKey456'];
    }

    private function registerSingleton(string $alias, object $instance): void
    {
        Mage::unregister('_singleton/' . $alias);
        Mage::register('_singleton/' . $alias, $instance);
    }

    /**
     * @param  list<non-empty-string> $methods
     * @param  null|string            $formKey the form key the request carries, none if null
     * @param  array<string, string>  $params
     * @return MockObject&Subject
     */
    private function createController(array $methods, ?string $formKey, array $params = []): Subject
    {
        $request = new Mage_Core_Controller_Request_Http('http://localhost/catalog/product_compare/');
        $request->setParams($params);
        if ($formKey !== null) {
            $request->setParam('form_key', $formKey);
        }

        return $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods($methods)
            ->getMock();
    }
}
