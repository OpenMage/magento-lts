<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Helper\Dashboard;

use Generator;
use Override;
use Mage;
use Mage_Adminhtml_Helper_Dashboard_Data as Subject;
use Mage_Core_Model_Resource_Store_Collection;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class DataTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('adminhtml/dashboard_data');
    }

    /**
     * @covers Mage_Adminhtml_Helper_Dashboard_Data::getStores()
     * @group Helper
     */
    public function testGetStores(): void
    {
        self::assertInstanceOf(Mage_Core_Model_Resource_Store_Collection::class, self::$subject->getStores());
    }

    /**
     * @covers Mage_Adminhtml_Helper_Dashboard_Data::countStores()
     * @group Helper
     */
    public function testCountStores(): void
    {
        self::assertIsInt(self::$subject->countStores());
    }

    /**
     * @covers Mage_Adminhtml_Helper_Dashboard_Data::getDatePeriods()
     * @group Helper
     */
    public function testGetDatePeriods(): void
    {
        $expectedResult = [
            '24h' => self::$subject->__('Last 24 Hours'),
            '7d'  => self::$subject->__('Last 7 Days'),
            '1m'  => self::$subject->__('Current Month'),
            '3m'  => self::$subject->__('Last 3 Months'),
            '6m'  => self::$subject->__('Last 6 Months'),
            '1y'  => self::$subject->__('YTD'),
            '2y'  => self::$subject->__('2YTD'),
        ];
        self::assertSame($expectedResult, self::$subject->getDatePeriods());
    }

    /**
     * The chart type is printed into the dashboard script: only the chart type options are used
     *
     * @dataProvider provideChartType
     * @covers Mage_Adminhtml_Helper_Dashboard_Data::getChartType()
     * @group Helper
     */
    public function testGetChartType(?string $configValue, string $expected): void
    {
        $store = Mage::app()->getStore();
        $previous = $store->getConfig(Subject::XML_PATH_CHART_TYPE);
        $store->setConfig(Subject::XML_PATH_CHART_TYPE, $configValue);

        try {
            self::assertSame($expected, self::$subject->getChartType());
        } finally {
            $store->setConfig(Subject::XML_PATH_CHART_TYPE, $previous);
        }
    }

    public static function provideChartType(): Generator
    {
        yield 'bar' => ['bar', 'bar'];
        yield 'line' => ['line', 'line'];
        yield 'not set' => [null, 'bar'];
        yield 'empty' => ['', 'bar'];
        yield 'unknown type' => ['pie', 'bar'];
        yield 'quote' => ['bar",x:alert(1),y:"', 'bar'];
        yield 'script end tag' => ['bar</script><script>alert(1)</script>', 'bar'];
    }

    /**
     * @covers Mage_Adminhtml_Helper_Dashboard_Data::getChartDataHash()
     * @group Helper
     */
    #[IgnoreDeprecations]
    public function testGetChartDataHash(): void
    {
        self::assertIsString(self::$subject->getChartDataHash(''));
    }
}
