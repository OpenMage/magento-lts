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
use Mage_Adminhtml_Model_System_Config_Backend_Catalog_Customoptions_Yearrange as Subject;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;

/**
 * The year range is saved only as two four-digit years, either of which may be empty
 */
final class YearrangeTest extends OpenMageTest
{
    #[Group('Model')]
    #[DataProvider('provideValidValue')]
    public function testBeforeSaveAcceptsYears(mixed $value, ?string $expected): void
    {
        $subject = new Subject();
        $subject->setValue($value);

        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);

        self::assertSame($expected, $subject->getValue());
    }

    public static function provideValidValue(): Generator
    {
        yield 'form fields' => [['1900', '2030'], '1900,2030'];
        yield 'string' => ['1900,2030', '1900,2030'];
        yield 'spaces' => [[' 1900', '2030 '], '1900,2030'];
        yield 'same year' => [['2026', '2026'], '2026,2026'];
        yield 'start only' => [['1900', ''], '1900,'];
        yield 'end only' => [['', '2030'], ',2030'];
        yield 'both empty' => [['', ''], ','];
        yield 'not posted' => [null, null];
    }

    #[Group('Model')]
    #[DataProvider('provideInvalidValue')]
    public function testBeforeSaveRefusesOtherValues(mixed $value, string $message): void
    {
        $subject = new Subject();
        $subject->setValue($value);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage($message);

        (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
    }

    public static function provideInvalidValue(): Generator
    {
        $format = 'Year Range must use four-digit years.';
        yield 'letters' => [['a', 'b'], $format];
        yield 'two digits' => [['99', '2030'], $format];
        yield 'five digits' => [['1900', '20300'], $format];
        yield 'negative' => [['-1', '2030'], $format];
        yield 'script' => [['1900]);alert(1);//', '2030'], $format];
        yield 'three years' => [['1900', '2000', '2030'], $format];
        yield 'nested array' => [[['1900'], '2030'], $format];
        yield 'start after end' => [['2030', '1900'], 'The start of the Year Range must not be after its end.'];
    }
}
