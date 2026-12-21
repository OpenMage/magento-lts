<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Order;

use Generator;
use Mage_Core_Exception;
use Mage_Sales_Model_Order_Status as Subject;
use Mage_Sales_Model_Resource_Order_Status as Resource;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 * The order status code was only format-checked in the browser, and the edit form's save created any code that
 * did not exist yet. The code is printed in admin pages, so a new code must have the format of the form's
 * validate-code rule. Existing codes are left as they are.
 */
final class StatusCodeTest extends OpenMageTest
{
    #[DataProvider('provideStatusCodes')]
    public function testIsValidStatusCode(mixed $code, bool $expected): void
    {
        self::assertSame($expected, (new Subject())->isValidStatusCode($code));
    }

    public static function provideStatusCodes(): Generator
    {
        yield 'core code' => ['pending_payment', true];
        yield 'letters and digits' => ['status2', true];
        yield 'two characters' => ['ab', true];
        yield '32 characters' => [str_repeat('a', 32), true];
        yield 'one character' => ['a', false];
        yield '33 characters' => [str_repeat('a', 33), false];
        yield 'starts with a digit' => ['2status', false];
        yield 'starts with an underscore' => ['_status', false];
        yield 'uppercase' => ['Pending', false];
        yield 'dash' => ['on-hold', false];
        yield 'space' => ['on hold', false];
        yield 'trailing newline' => ["pending\n", false];
        yield 'markup' => ['x"><script>alert(1)</script>', false];
        yield 'attribute break-out' => ['x" onmouseover="alert(1)', false];
        yield 'empty' => ['', false];
        yield 'null' => [null, false];
        yield 'array' => [['pending'], false];
        yield 'integer' => [12, false];
    }

    #[DataProvider('provideNewCodes')]
    public function testResourceRefusesToCreateInvalidCode(mixed $code, bool $allowed): void
    {
        $resource = $this->mockResource(false);
        $status = (new Subject())->setData('status', $code);

        if (!$allowed) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('The status code must be 2 to 32 characters long');
        }

        self::assertSame($resource, $this->callBeforeSave($resource, $status));
    }

    public static function provideNewCodes(): Generator
    {
        yield 'valid code' => ['custom_status', true];
        yield 'markup' => ['x"><img src=x onerror=alert(1)>', false];
        yield 'uppercase' => ['Custom', false];
        yield 'empty' => ['', false];
    }

    public function testResourceKeepsExistingCodeWhateverItsFormat(): void
    {
        $resource = $this->mockResource(true);
        $status = (new Subject())->setData('status', 'Legacy-Status');

        self::assertSame($resource, $this->callBeforeSave($resource, $status));
    }

    private function mockResource(bool $exists): Resource
    {
        $resource = $this->getMockBuilder(Resource::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['_statusExists'])
            ->getMock();
        $resource->method('_statusExists')->willReturn($exists);

        return $resource;
    }

    private function callBeforeSave(Resource $resource, Subject $status): mixed
    {
        return (new ReflectionMethod($resource, '_beforeSave'))->invoke($resource, $status);
    }
}
