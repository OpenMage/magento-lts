<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Varien\Data\Form\Filter;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use PHPUnit\Framework\TestCase;
use Varien_Data_Form_Filter_Datetime;

final class DatetimeTest extends TestCase
{
    public Varien_Data_Form_Filter_Datetime $subject;

    protected function setUp(): void
    {
        $this->subject = new Varien_Data_Form_Filter_Datetime(null, 'en_US');
    }

    #[Group('Varien_Data')]
    #[DataProvider('provideFilterDatetimeData')]
    public function testInputFilter(?string $expectedResult, ?string $value): void
    {
        if (is_string($expectedResult) && str_starts_with($expectedResult, 'bcsub():')) {
            // PHP7: bcsub(): bcmath function argument is not well-formed
            // PHP8: bcsub(): Argument #1 ($num1) is not well-formed
            self::expectExceptionMessage($expectedResult);
        }

        self::assertSame($expectedResult, $this->subject->inputFilter($value));
    }

    public static function provideFilterDatetimeData(): Generator
    {
        yield 'bcsub() exception' => [
            'bcsub():',
            '1990-18-18',
        ];
        yield 'null' => [
            null,
            null,
        ];
        yield 'empty' => [
            '',
            '',
        ];
        yield 'YYYYMMDD' => [
            '1990-05-18 00:00:00',
            '1990-05-18',
        ];
        yield 'YYMMDD' => [
            '0090-05-18 00:00:00',
            '90-05-18',
        ];
        yield 'YYYYMD' => [
            '1990-05-08 00:00:00',
            '1990-5-8',
        ];
    }
}
