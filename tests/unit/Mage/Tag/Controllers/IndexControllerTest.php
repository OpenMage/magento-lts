<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Tag\Controllers;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Model_Session;
use Mage_Catalog_Model_Session;
use Mage_Customer_Model_Session;
use Mage_Tag_IndexController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tagging a product requires the customer's form key
 */
final class IndexControllerTest extends OpenMageTest
{
    private const FORM_KEY = 'TestFormKey123';

    private const REGISTRY_KEYS = ['_singleton/core/session', '_singleton/customer/session', '_singleton/catalog/session'];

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

    #[DataProvider('provideInvalidFormKey')]
    #[Group('Controller')]
    public function testSaveWithoutValidFormKeySavesNoTag(?string $formKey): void
    {
        $this->registerLoggedInCustomer();
        $catalogSession = $this->createPartialMock(Mage_Catalog_Model_Session::class, ['addError', 'addSuccess', 'addNotice']);
        $catalogSession->expects(self::once())->method('addError')->with('Unable to save tag(s).')->willReturnSelf();
        $catalogSession->expects(self::never())->method('addSuccess');
        $catalogSession->expects(self::never())->method('addNotice');
        $this->registerSingleton('catalog/session', $catalogSession);

        $controller = $this->createController(['_redirectReferer', '_fillMessageBox'], $formKey, ['product' => '42'], 'tag');
        $controller->expects(self::never())->method('_fillMessageBox');
        $controller->expects(self::once())->method('_redirectReferer')->willReturnSelf();

        $controller->saveAction();
    }

    /**
     * Without a tag the action only returns to the product; with the form key it gets that far without an error
     */
    #[Group('Controller')]
    public function testSaveWithFormKeyProceeds(): void
    {
        $this->registerLoggedInCustomer();
        $catalogSession = $this->createPartialMock(Mage_Catalog_Model_Session::class, ['addError']);
        $catalogSession->expects(self::never())->method('addError');
        $this->registerSingleton('catalog/session', $catalogSession);

        $controller = $this->createController(['_redirectReferer'], self::FORM_KEY, ['product' => '42'], '');
        $controller->expects(self::once())->method('_redirectReferer')->willReturnSelf();

        $controller->saveAction();
    }

    private function registerLoggedInCustomer(): void
    {
        $customerSession = $this->createPartialMock(Mage_Customer_Model_Session::class, ['authenticate', 'getCustomerId']);
        $customerSession->method('authenticate')->willReturn(true);
        $customerSession->method('getCustomerId')->willReturn(7);
        $this->registerSingleton('customer/session', $customerSession);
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
    private function createController(array $methods, ?string $formKey, array $params = [], string $tagName = ''): Subject
    {
        $request = new Mage_Core_Controller_Request_Http('http://localhost/tag/index/save/');
        $request->setParams($params);
        $request->setQuery('productTagName', $tagName);
        if ($formKey !== null) {
            $request->setParam('form_key', $formKey);
        }

        return $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods($methods)
            ->getMock();
    }
}
