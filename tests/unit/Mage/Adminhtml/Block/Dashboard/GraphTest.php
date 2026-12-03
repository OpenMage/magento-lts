<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Dashboard;

use Mage_Adminhtml_Block_Dashboard_Graph as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Dashboard\GraphTrait;

final class GraphTest extends OpenMageTest
{
    use GraphTrait;

    /**
     * The chart type is printed into the chart script as a JSON string
     *
     * @group Block
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testTemplateEncodesChartType(): void
    {
        $subject = $this->createPartialMock(
            Subject::class,
            ['getCount', 'generateChart', 'getChartType', 'getChartLabels', 'getChartData', 'getChartId'],
        );
        $subject->method('getCount')->willReturn(1);
        $subject->method('getChartType')->willReturn('bar",x:alert(1),y:"</script>');
        $subject->method('getChartLabels')->willReturn('[]');
        $subject->method('getChartData')->willReturn('[]');
        $subject->method('getChartId')->willReturn('orders');
        $subject->setArea('adminhtml')->setTemplate('dashboard/graph.phtml');

        $html = $subject->toHtml();

        self::assertStringContainsString('type: "bar\",x:alert(1),y:\"<\/script>",', (string) $html);
        self::assertSame(1, substr_count($html, '</script>'));
    }
}
