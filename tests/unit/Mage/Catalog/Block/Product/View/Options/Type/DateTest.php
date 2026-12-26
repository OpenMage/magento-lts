<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Block\Product\View\Options\Type;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Catalog_Block_Product_View_Options_Type_Date as Subject;
use Mage_Catalog_Model_Product_Option_Type_Date;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Block\Product\View\Options\Type\DateTrait;

/**
 * The date drop-downs are joined in the configured order; the configured text itself never reaches the page
 */
final class DateTest extends OpenMageTest
{
    use DateTrait;

    private const SINGLETON_KEY = '_singleton/catalog/product_option_type_date';

    protected function tearDown(): void
    {
        Mage::unregister(self::SINGLETON_KEY);
        parent::tearDown();
    }

    #[Group('Block')]
    #[DataProvider('provideDateFieldsOrder')]
    public function testGetDropDownsDateHtml(string $fieldsOrder, string $expected): void
    {
        $dateType = $this->createPartialMock(Mage_Catalog_Model_Product_Option_Type_Date::class, ['getConfigData']);
        $dateType->method('getConfigData')->willReturnCallback(static fn(string $field): ?string => [
            'date_fields_order' => $fieldsOrder,
            'year_range' => '1900,2030<b>',
        ][$field] ?? null);
        Mage::unregister(self::SINGLETON_KEY);
        Mage::register(self::SINGLETON_KEY, $dateType);

        $subject = $this->createPartialMock(Subject::class, ['_getSelectFromToHtml']);
        $subject->method('_getSelectFromToHtml')->willReturnCallback(
            static fn(string $name, int $start, int $end): string => "[$name $start-$end]",
        );

        $currentYear = (int) Mage::helper('core/clock')->format('Y');
        self::assertSame(
            str_replace('{year}', "[year 1900-$currentYear]", $expected),
            $subject->getDropDownsDateHtml(),
        );
    }

    public static function provideDateFieldsOrder(): Generator
    {
        yield 'month first' => ['m,d,y', '[month 1-12]&nbsp;[day 1-31]&nbsp;{year}'];
        yield 'day first' => ['d,m,y', '[day 1-31]&nbsp;[month 1-12]&nbsp;{year}'];
        yield 'markup' => ['d,m,y<img src=x onerror=alert(1)>', '[month 1-12]&nbsp;[day 1-31]&nbsp;{year}'];
    }
}
