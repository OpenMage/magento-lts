<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\System\Config\Backend\Catalog\Customoptions;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Adminhtml_Model_System_Config_Backend_Catalog_Customoptions_Datefieldsorder as Subject;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;

/**
 * The date fields order is saved only as an order of day, month and year
 */
final class DatefieldsorderTest extends OpenMageTest
{
    #[Group('Model')]
    #[DataProvider('provideValidValue')]
    public function testBeforeSaveAcceptsOrder(mixed $value, ?string $expected): void
    {
        $subject = new Subject();
        $subject->setValue($value);

        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);

        self::assertSame($expected, $subject->getValue());
    }

    public static function provideValidValue(): Generator
    {
        yield 'form fields' => [['d', 'm', 'y'], 'd,m,y'];
        yield 'string' => ['m,d,y', 'm,d,y'];
        yield 'spaces' => [[' y', 'm ', 'd'], 'y,m,d'];
        yield 'not posted' => [null, null];
    }

    #[Group('Model')]
    #[DataProvider('provideInvalidValue')]
    public function testBeforeSaveRefusesOtherValues(mixed $value): void
    {
        $subject = new Subject();
        $subject->setValue($value);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Date Fields Order must contain the day, the month and the year once each.');

        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
    }

    public static function provideInvalidValue(): Generator
    {
        yield 'empty' => [''];
        yield 'repeated field' => [['d', 'd', 'y']];
        yield 'two fields' => [['d', 'm']];
        yield 'extra field' => [['d', 'm', 'y', 'y']];
        yield 'markup' => [['d', 'm', 'y<img src=x onerror=alert(1)>']];
        yield 'markup string' => ['m,d,y<x>'];
        yield 'nested array' => [['d', 'm', ['y']]];
    }
}
