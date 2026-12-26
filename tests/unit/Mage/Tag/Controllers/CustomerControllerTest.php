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
use Mage_Customer_Model_Session;
use Mage_Tag_CustomerController as Subject;
use Mage_Tag_Model_Session;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Removing one of the customer's tags requires the customer's form key
 */
final class CustomerControllerTest extends OpenMageTest
{
    private const FORM_KEY = 'TestFormKey123';

    private const REGISTRY_KEYS = ['_singleton/core/session', '_singleton/customer/session', '_singleton/tag/session'];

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
    public function testRemoveWithoutValidFormKeyRemovesNothing(?string $formKey): void
    {
        $this->registerLoggedInCustomer();
        $tagSession = $this->createPartialMock(Mage_Tag_Model_Session::class, ['addError', 'addSuccess']);
        $tagSession->expects(self::once())->method('addError')
            ->with('Unable to remove tag. Please, try again later.')
            ->willReturnSelf();
        $tagSession->expects(self::never())->method('addSuccess');
        $this->registerSingleton('tag/session', $tagSession);

        $controller = $this->createController(['_getTagId', '_redirect'], $formKey, ['tagId' => '5']);
        $controller->expects(self::never())->method('_getTagId');
        $controller->expects(self::once())->method('_redirect')->with('*/*/')->willReturnSelf();

        $controller->removeAction();
    }

    #[Group('Controller')]
    public function testRemoveWithFormKeyProceeds(): void
    {
        $this->registerLoggedInCustomer();

        $controller = $this->createController(['_getTagId', '_forward', '_redirect'], self::FORM_KEY, ['tagId' => '5']);
        $controller->expects(self::once())->method('_getTagId')->willReturn(false);
        $controller->expects(self::once())->method('_forward')->with('noRoute')->willReturnSelf();
        $controller->expects(self::never())->method('_redirect');

        $controller->removeAction();
    }

    private function registerLoggedInCustomer(): void
    {
        $customerSession = $this->createPartialMock(Mage_Customer_Model_Session::class, ['isLoggedIn']);
        $customerSession->method('isLoggedIn')->willReturn(true);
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
    private function createController(array $methods, ?string $formKey, array $params = []): Subject
    {
        $request = new Mage_Core_Controller_Request_Http('http://localhost/tag/customer/remove/');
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
