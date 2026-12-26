<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Option\Type;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Catalog_Model_Product_Option_Type_Date as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * The date fields order and the year range are configuration values that the date option block puts into HTML and
 * into a script: only a permutation of d, m and y and whole years are used, anything else falls back to the default
 */
final class DateTest extends OpenMageTest
{
    /**
     * @param string[] $expected
     */
    #[Group('Model')]
    #[DataProvider('provideDateFieldsOrder')]
    public function testGetDateFieldsOrder(?string $configValue, array $expected): void
    {
        self::assertSame($expected, $this->createSubject(['date_fields_order' => $configValue])->getDateFieldsOrder());
    }

    public static function provideDateFieldsOrder(): Generator
    {
        yield 'default' => ['m,d,y', ['m', 'd', 'y']];
        yield 'day first' => ['d,m,y', ['d', 'm', 'y']];
        yield 'year first with spaces' => ['y, m, d', ['y', 'm', 'd']];
        yield 'not set' => [null, ['m', 'd', 'y']];
        yield 'empty' => ['', ['m', 'd', 'y']];
        yield 'two fields' => ['d,m', ['m', 'd', 'y']];
        yield 'repeated field' => ['d,d,y', ['m', 'd', 'y']];
        yield 'extra field' => ['d,m,y,y', ['m', 'd', 'y']];
        yield 'upper case' => ['D,M,Y', ['m', 'd', 'y']];
        yield 'markup' => ['m,d,y<img src=x onerror=alert(1)>', ['m', 'd', 'y']];
        yield 'markup as a field' => ['<img src=x onerror=alert(1)>,d,y', ['m', 'd', 'y']];
    }

    #[Group('Model')]
    #[DataProvider('provideYearRange')]
    public function testGetYearStartAndEnd(?string $configValue, ?int $expectedStart, ?int $expectedEnd): void
    {
        $currentYear = (int) Mage::helper('core/clock')->format('Y');
        $subject = $this->createSubject(['year_range' => $configValue]);

        self::assertSame($expectedStart ?? $currentYear, $subject->getYearStart());
        self::assertSame($expectedEnd ?? $currentYear, $subject->getYearEnd());
    }

    public static function provideYearRange(): Generator
    {
        yield 'range' => ['1900,2030', 1900, 2030];
        yield 'spaces' => [' 1950 , 2040 ', 1950, 2040];
        yield 'start only' => ['1900,', 1900, null];
        yield 'end only' => [',2030', null, 2030];
        yield 'not set' => [null, null, null];
        yield 'empty' => ['', null, null];
        yield 'zero' => ['0,0', null, null];
        yield 'letters' => ['a,b', null, null];
        yield 'five digits' => ['12345,2030', null, 2030];
        yield 'negative' => ['-1,2030', null, 2030];
        yield 'script' => ['1900]);alert(1);//,2030', null, 2030];
        yield 'markup' => ['1900,2030<img src=x onerror=alert(1)>', 1900, null];
    }

    /**
     * @param  array<string, null|string> $config
     * @return MockObject&Subject
     */
    private function createSubject(array $config): MockObject
    {
        $subject = $this->createPartialMock(Subject::class, ['getConfigData']);
        $subject->method('getConfigData')->willReturnCallback(static fn(string $field): ?string => $config[$field] ?? null);

        return $subject;
    }
}
