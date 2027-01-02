<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Catalog\Product\Edit\Tab\Options;

use Mage_Adminhtml_Block_Catalog_Product_Edit_Tab_Options_Option as Subject;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Option;
use Mage_Catalog_Model_Product_Option_Value;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Object;

/**
 * The Custom Options tab inserts these values into a Prototype template, which does not escape. Strings stored
 * before option types were validated on save must reach it escaped, and ids as integers.
 */
final class OptionValuesEscapingTest extends OpenMageTest
{
    private const PAYLOAD = 'x"><img src=x onerror=alert(1)>';

    public function testOptionTypeAndFieldsAreEscaped(): void
    {
        $option = (new Mage_Catalog_Model_Product_Option())->setData([
            'option_id' => '7',
            'title' => 'Engraving',
            'type' => self::PAYLOAD,
            'is_require' => '1',
            'sort_order' => '2',
            'price' => '1.5',
            'price_type' => self::PAYLOAD,
            'sku' => 'sku',
            'max_characters' => self::PAYLOAD,
            'image_size_x' => self::PAYLOAD,
            'image_size_y' => self::PAYLOAD,
        ]);

        $value = $this->getOptionValues([$option])[0];

        self::assertSame(7, $value->getDataByKey('id'));
        self::assertSame(7, $value->getDataByKey('option_id'));
        self::assertSame(1, $value->getDataByKey('is_require'));
        self::assertSame(2, $value->getDataByKey('sort_order'));
        foreach (['type', 'price_type', 'max_characters', 'image_size_x', 'image_size_y'] as $key) {
            self::assertSame('x&quot;&gt;&lt;img src=x onerror=alert(1)&gt;', $value->getData($key), $key);
        }
    }

    public function testSelectOptionValuesAreEscaped(): void
    {
        $option = (new Mage_Catalog_Model_Product_Option())->setData([
            'option_id' => '3',
            'title' => 'Color',
            'type' => 'drop_down',
        ]);
        $option->addValue((new Mage_Catalog_Model_Product_Option_Value())->setData([
            'option_type_id' => '11',
            'option_id' => '3',
            'title' => 'Red',
            'price' => '0',
            'price_type' => self::PAYLOAD,
            'sku' => 'red',
            'sort_order' => '4',
        ]));

        $row = $this->getOptionValues([$option])[0]->getDataByKey('optionValues')[0];

        self::assertSame(11, $row['option_type_id']);
        self::assertSame(3, $row['option_id']);
        self::assertSame(4, $row['sort_order']);
        self::assertSame('x&quot;&gt;&lt;img src=x onerror=alert(1)&gt;', $row['price_type']);
    }

    /**
     * @param  list<Mage_Catalog_Model_Product_Option> $options
     * @return list<Varien_Object>
     */
    private function getOptionValues(array $options): array
    {
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getOptions', 'getStoreId']);
        $product->method('getOptions')->willReturn($options);
        $product->method('getStoreId')->willReturn(0);

        return (new Subject())->setProduct($product)->getOptionValues();
    }
}
