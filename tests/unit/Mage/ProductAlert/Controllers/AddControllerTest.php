<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ProductAlert\Controllers;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Session;
use Mage_Catalog_Model_Session;
use Mage_ProductAlert_AddController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Signing up for a price or stock alert requires the customer's form key
 */
final class AddControllerTest extends OpenMageTest
{
    private const FORM_KEY = 'TestFormKey123';

    private const REGISTRY_KEYS = ['_singleton/core/session', '_singleton/catalog/session'];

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
     * @param 'price'|'stock' $action
     */
    #[DataProvider('provideActionWithoutValidFormKey')]
    #[Group('Controller')]
    public function testAddWithoutValidFormKeySavesNoAlert(string $action, ?string $formKey): void
    {
        $catalogSession = $this->createPartialMock(Mage_Catalog_Model_Session::class, ['addError', 'addSuccess']);
        $catalogSession->expects(self::once())->method('addError')
            ->with('Unable to update the alert subscription.')
            ->willReturnSelf();
        $catalogSession->expects(self::never())->method('addSuccess');
        $this->registerSingleton('catalog/session', $catalogSession);

        $controller = $this->createController(['_redirectReferer', '_redirect', '_redirectUrl'], $formKey, [
            'product_id' => '42',
            'uenc' => Mage::helper('core')->urlEncode('http://localhost/product.html'),
        ]);
        $controller->expects(self::once())->method('_redirectReferer')->willReturnSelf();
        $controller->expects(self::never())->method('_redirect');
        $controller->expects(self::never())->method('_redirectUrl');

        $this->dispatch($controller, $action);
    }

    /**
     * Without a product the action returns to the home page; with the form key it gets that far without an error
     *
     * @param 'price'|'stock' $action
     */
    #[DataProvider('provideAction')]
    #[Group('Controller')]
    public function testAddWithFormKeyProceeds(string $action): void
    {
        $catalogSession = $this->createPartialMock(Mage_Catalog_Model_Session::class, ['addError']);
        $catalogSession->expects(self::never())->method('addError');
        $this->registerSingleton('catalog/session', $catalogSession);

        $controller = $this->createController(['_redirectReferer', '_redirect'], self::FORM_KEY);
        $controller->expects(self::once())->method('_redirect')->with('/')->willReturnSelf();
        $controller->expects(self::never())->method('_redirectReferer');

        $this->dispatch($controller, $action);
    }

    /**
     * @return iterable<string, array{'price'|'stock', ?string}>
     */
    public static function provideActionWithoutValidFormKey(): iterable
    {
        foreach (self::provideAction() as $name => [$action]) {
            foreach (self::provideInvalidFormKey() as $keyName => [$formKey]) {
                yield "$name, $keyName" => [$action, $formKey];
            }
        }
    }

    /**
     * @return iterable<string, array{'price'|'stock'}>
     */
    public static function provideAction(): iterable
    {
        yield 'price' => ['price'];
        yield 'stock' => ['stock'];
    }

    /**
     * @param 'price'|'stock' $action
     */
    private function dispatch(Subject $controller, string $action): void
    {
        match ($action) {
            'price' => $controller->priceAction(),
            'stock' => $controller->stockAction(),
        };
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
        $request = new Mage_Core_Controller_Request_Http('http://localhost/productalert/add/');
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
