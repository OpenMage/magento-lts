<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Controllers\Tax\TaxClass;

use Generator;
use Mage;
use Mage_Adminhtml_Model_Session;
use Mage_Adminhtml_Tax_Class_CustomerController as Subject;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Exception;
use Mage_Tax_Model_Class;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;

/**
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class CustomerControllerTest extends OpenMageTest
{
    private const SESSION_KEY = '_singleton/adminhtml/session';

    private mixed $previousSession = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousSession = Mage::registry(self::SESSION_KEY);
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::SESSION_KEY);
        if ($this->previousSession !== null) {
            Mage::register(self::SESSION_KEY, $this->previousSession);
        }

        parent::tearDown();
    }

    /**
     * Delete acts only on the class a plain integer id names, and leaves the in-use checks to
     * the tax class resource, which refuses by throwing.
     *
     * @dataProvider provideDeleteData
     * @group Controller
     */
    public function testDelete(string $id, ?string $classType, ?string $deleteError, bool $expectDelete, string $expectedError): void
    {
        $class = $this->createPartialMock(Mage_Tax_Model_Class::class, ['load', 'delete']);
        $class->setIdFieldName('class_id');
        $class->method('load')->willReturnCallback(static function ($loadId) use ($class, $classType): Mage_Tax_Model_Class {
            if ($classType !== null) {
                $class->setData(['class_id' => (string) (int) $loadId, 'class_type' => $classType]);
            }

            return $class;
        });
        $deleteMock = $class->expects($expectDelete ? self::once() : self::never())->method('delete');
        if ($deleteError !== null) {
            $deleteMock->willThrowException(new Mage_Core_Exception($deleteError));
        } else {
            $deleteMock->willReturnSelf();
        }

        $session = $this->createPartialMock(Mage_Adminhtml_Model_Session::class, ['addError', 'addSuccess']);
        $session->expects($expectedError === '' ? self::never() : self::once())->method('addError')->with($expectedError);
        $session->expects($expectDelete && $deleteError === null ? self::once() : self::never())->method('addSuccess');
        Mage::unregister(self::SESSION_KEY);
        Mage::register(self::SESSION_KEY, $session);

        $request = new Mage_Core_Controller_Request_Http();
        $request->setActionName('delete')->setParams(['id' => $id]);

        $subject = $this->createPartialMock(Subject::class, ['_getClassModel', '_redirect', 'getUrl']);
        $subject->method('_getClassModel')->willReturn($class);
        $subject->method('_redirect')->willReturnSelf();
        $subject->method('getUrl')->willReturn('http://example.com/');
        (new ReflectionProperty($subject, '_request'))->setValue($subject, $request);
        (new ReflectionProperty($subject, '_response'))->setValue($subject, new Mage_Core_Controller_Response_Http());

        $subject->deleteAction();
    }

    /**
     * @return Generator<string, array<mixed>>
     */
    public static function provideDeleteData(): Generator
    {
        $self = Mage_Tax_Model_Class::TAX_CLASS_TYPE_CUSTOMER;
        $other = Mage_Tax_Model_Class::TAX_CLASS_TYPE_PRODUCT;
        $missing = 'This class no longer exists';
        $inUse = 'You cannot delete this tax class as it is used in Tax Rules. You have to delete the rules it is used in first.';

        yield 'unused class deleted' => ['2', $self, null, true, ''];
        yield 'class in use refused by the resource' => ['2', $self, $inUse, true, $inUse];
        yield 'decimal id refused' => ['2.9', $self, null, false, $missing];
        yield 'id with suffix refused' => ['2abc', $self, null, false, $missing];
        yield 'negative id refused' => ['-2', $self, null, false, $missing];
        yield 'zero id refused' => ['0', $self, null, false, $missing];
        yield 'class of the other type refused' => ['2', $other, null, false, $missing];
        yield 'unknown class refused' => ['2', null, null, false, $missing];
    }
}
