<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Weee\Block\Renderer\Weee;

use PHPUnit\Framework\Attributes\Group;
use Mage_Weee_Block_Renderer_Weee_Tax as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Weee\Block\Renderer\Weee\TaxTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Varien_Data_Form_Element_Text;

final class TaxTest extends OpenMageTest
{
    use TaxTrait;

    public static function provideItems(): iterable
    {
        yield 'stored row' => [
            ['website_id' => '1', 'country' => 'US', 'state' => '12', 'value' => '5'],
            "'fpt', '1', 'US', '12', '5.00'",
        ];
        yield 'all regions' => [
            ['website_id' => '0', 'country' => 'DE', 'state' => '*', 'value' => '0.5'],
            "'fpt', '0', 'DE', '*', '0.50'",
        ];
        yield 'quote in state' => [
            ['website_id' => '0', 'country' => 'US', 'state' => "'-alert(document.domain)-'", 'value' => '5'],
            "'fpt', '0', 'US', '\\'-alert(document.domain)-\\'', '5.00'",
        ];
        yield 'script end tag in state' => [
            ['website_id' => '0', 'country' => 'US', 'state' => '</script><script>alert(1)</script>', 'value' => '5'],
            "'fpt', '0', 'US', '<\\/script><script>alert(1)<\\/script>', '5.00'",
        ];
        yield 'quote in country and website id' => [
            ['website_id' => "0'-alert(1)-'", 'country' => "U'S", 'state' => '*', 'value' => '5'],
            "'fpt', '0', 'U\\'S', '*', '5.00'",
        ];
        yield 'missing values' => [
            [],
            "'fpt', '0', '', '', '0.00'",
        ];
    }

    /**
     * @param array<string, mixed> $item
     */
    #[DataProvider('provideItems')]
    #[Group('Block')]
    public function testGetAddItemArguments(array $item, string $expected): void
    {
        $subject = new Subject();
        $element = $this->createPartialMock(Varien_Data_Form_Element_Text::class, ['getHtmlId']);
        $element->method('getHtmlId')->willReturn('fpt');
        $subject->setElement($element);

        self::assertSame($expected, $subject->getAddItemArguments($item));
    }
}
