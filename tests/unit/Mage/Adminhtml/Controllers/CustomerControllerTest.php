<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Controllers;

use Generator;
use Mage;
use Mage_Adminhtml_CustomerController as Subject;
use Mage_Core_Controller_Request_Http;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * viewfile reads customer attribute files from media/customer and customer address attribute files from
 * media/customer_address, which the web server does not serve
 */
final class CustomerControllerTest extends OpenMageTest
{
    /**
     * @covers Mage_Adminhtml_CustomerController::getViewFileDirectory()
     * @group Controller
     */
    #[DataProvider('provideViewFileDirectory')]
    public function testGetViewFileDirectory(mixed $entity, ?string $expectedDirectory): void
    {
        $subject = (new ReflectionClass(Subject::class))->newInstanceWithoutConstructor();
        $request = new Mage_Core_Controller_Request_Http();
        if ($entity !== null) {
            $request->setParam('entity', $entity);
        }

        (new ReflectionProperty($subject, '_request'))->setValue($subject, $request);

        self::assertSame(
            $expectedDirectory === null ? null : Mage::getBaseDir('media') . DS . $expectedDirectory,
            (new ReflectionMethod($subject, 'getViewFileDirectory'))->invoke($subject),
        );
    }

    public static function provideViewFileDirectory(): Generator
    {
        yield 'no entity' => [null, 'customer'];
        yield 'customer' => ['customer', 'customer'];
        yield 'customer address' => ['customer_address', 'customer_address'];
        yield 'other entity type' => ['catalog_product', null];
        yield 'other directory' => ['downloadable', null];
        yield 'path' => ['customer/../import', null];
        yield 'array' => [['customer'], null];
    }
}
