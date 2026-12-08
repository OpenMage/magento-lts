<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Option;

use Generator;
use Mage_Catalog_Model_Product_Option as Subject;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 * The product save stored any custom option type, and the product editor printed it back into its option
 * template. A saved option must have one of the configured option types.
 */
final class TypeValidationTest extends OpenMageTest
{
    public function testConfiguredTypesAreTheConfiguredOptionTypes(): void
    {
        $types = (new Subject())->getConfiguredTypes();
        sort($types);

        self::assertSame(
            ['area', 'checkbox', 'date', 'date_time', 'drop_down', 'field', 'file', 'multiple', 'radio', 'time'],
            $types,
        );
    }

    #[DataProvider('provideTypes')]
    public function testIsConfiguredType(mixed $type, bool $expected): void
    {
        self::assertSame($expected, (new Subject())->isConfiguredType($type));
    }

    #[DataProvider('provideTypes')]
    public function testBeforeSaveRefusesUnknownType(mixed $type, bool $allowed): void
    {
        $option = (new Subject())->setData('type', $type);

        if (!$allowed) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('The custom option type is not valid.');
        }

        self::assertSame($option, (new ReflectionMethod($option, '_beforeSave'))->invoke($option));
    }

    public static function provideTypes(): Generator
    {
        yield 'field' => ['field', true];
        yield 'drop-down' => ['drop_down', true];
        yield 'date and time' => ['date_time', true];
        yield 'file' => ['file', true];
        yield 'markup' => ['field"><img src=x onerror=alert(1)>', false];
        yield 'attribute break-out' => ['x" onfocus="alert(1)', false];
        yield 'unknown code' => ['color_picker', false];
        yield 'uppercase' => ['FIELD', false];
        yield 'empty' => ['', false];
        yield 'missing' => [null, false];
        yield 'array' => [['field'], false];
    }
}
