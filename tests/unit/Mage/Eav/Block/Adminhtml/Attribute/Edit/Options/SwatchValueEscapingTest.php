<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Block\Adminhtml\Attribute\Edit\Options;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use ArrayIterator;
use Iterator;
use Mage_Adminhtml_Block_Catalog_Product_Attribute_Edit_Tab_Options as Subject;
use Mage_Eav_Model_Entity_Attribute;
use Mage_Eav_Model_Entity_Attribute_Option;
use Mage_Eav_Model_Resource_Entity_Attribute_Option_Collection;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * The attribute options tab inserts each option row into a Prototype template, which does not escape. A swatch
 * stored before swatch colors were validated on save must reach it escaped, like the option labels.
 */
final class SwatchValueEscapingTest extends OpenMageTest
{
    #[Group('Block')]
    #[DataProvider('provideStoredSwatch')]
    public function testStoredSwatchIsEscaped(false|string $stored, string $expected): void
    {
        $option = $this->createPartialMock(Mage_Eav_Model_Entity_Attribute_Option::class, ['getSwatchValue']);
        $option->setIdFieldName('option_id')->setData(['option_id' => '10', 'sort_order' => '1']);
        $option->method('getSwatchValue')->willReturn($stored);

        $options = $this->createMock(Mage_Eav_Model_Resource_Entity_Attribute_Option_Collection::class);
        $options->method('getIterator')->willReturn(new ArrayIterator([$option]));

        $subject = $this->createPartialMock(Subject::class, [
            'getOptionCollection',
            'getAttributeObject',
            'getStores',
            'isConfigurableSwatchesEnabled',
        ]);
        $subject->method('getOptionCollection')->willReturn($options);
        $subject->method('getAttributeObject')->willReturn(
            new Mage_Eav_Model_Entity_Attribute(['attribute_id' => 135, 'frontend_input' => 'select']),
        );
        $subject->method('getStores')->willReturn([]);
        $subject->method('isConfigurableSwatchesEnabled')->willReturn(true);

        $values = $subject->getOptionValues();

        self::assertCount(1, $values);
        self::assertSame($expected, $values[0]->getData('swatch'));
    }

    public static function provideStoredSwatch(): Iterator
    {
        yield 'markup that ends the form field' => [
            '"><img src=x onerror=alert(1)>',
            '&quot;&gt;&lt;img src=x onerror=alert(1)&gt;',
        ];
        yield 'color' => ['#ff0000', '#ff0000'];
        yield 'no swatch' => [false, ''];
    }
}
