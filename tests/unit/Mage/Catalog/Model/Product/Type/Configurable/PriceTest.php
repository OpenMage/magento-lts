<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Type\Configurable;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Type_Configurable;
use Mage_Catalog_Model_Product_Type_Configurable_Price as Subject;
use Mage_CatalogRule_Model_Observer;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\Type\Configurable\PriceTrait;
use Varien_Object;

/**
 * The variant surcharge must follow the child product in the cart. A cart item stored before option ids
 * were validated can hold '4x', which selected the child with option 4 in SQL but matched no price in PHP.
 */
final class PriceTest extends OpenMageTest
{
    use PriceTrait;

    private const SIZE_ATTRIBUTE_ID = 134;

    private const CATALOGRULE_OBSERVER_KEY = '_singleton/catalogrule/observer';

    protected function setUp(): void
    {
        parent::setUp();
        // The catalog rule observer of the surcharge event needs a configured website
        Mage::unregister(self::CATALOGRULE_OBSERVER_KEY);
        Mage::register(self::CATALOGRULE_OBSERVER_KEY, self::createStub(Mage_CatalogRule_Model_Observer::class));
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::CATALOGRULE_OBSERVER_KEY);
        parent::tearDown();
    }

    #[Group('Model')]
    #[DataProvider('provideStoredSelections')]
    public function testSurchargeFollowsChildInCart(mixed $storedValue, float $expected): void
    {
        $product = $this->createCartProduct($storedValue);

        self::assertSame($expected, (float) (new Subject())->getTotalConfigurableItemsPrice($product, 20.0));
    }

    public static function provideStoredSelections(): iterable
    {
        yield 'plain id' => ['4', 5.0];
        yield 'integer id' => [4, 5.0];
        yield 'option without surcharge' => ['3', 0.0];
        yield 'legacy trailing characters' => ['4x', 5.0];
        yield 'legacy trailing space' => ['4 ', 5.0];
        yield 'legacy condition array' => [['notnull' => 1], 5.0];
    }

    private function createCartProduct(mixed $storedValue): Mage_Catalog_Model_Product
    {
        // The child that the SQL lookup selected: size option 4 (XL)
        $child = Mage::getModel('catalog/product')->setIdFieldName('entity_id')->setId(11)->setData('size', '4');

        $type = $this->getMockBuilder(Mage_Catalog_Model_Product_Type_Configurable::class)
            ->onlyMethods(['getConfigurableAttributes', 'setStoreFilter'])
            ->getMock();
        $type->method('setStoreFilter')->willReturnSelf();
        $type->method('getConfigurableAttributes')->willReturn([
            new Varien_Object([
                'attribute_id' => self::SIZE_ATTRIBUTE_ID,
                'product_attribute' => new Varien_Object(['id' => self::SIZE_ATTRIBUTE_ID, 'attribute_code' => 'size']),
                'prices' => [
                    ['value_index' => '3', 'pricing_value' => '0.0000', 'is_percent' => '0'],
                    ['value_index' => '4', 'pricing_value' => '5.0000', 'is_percent' => '0'],
                ],
            ]),
        ]);

        $product = $this->getMockBuilder(Mage_Catalog_Model_Product::class)
            ->onlyMethods(['getStore'])
            ->getMock();
        $product->method('getStore')->willReturn(new Varien_Object());
        $product->setIdFieldName('entity_id')->setId(10)->setTypeInstance($type, true);
        $product->addCustomOption('attributes', serialize([self::SIZE_ATTRIBUTE_ID => $storedValue]));
        $product->addCustomOption('simple_product', 11, $child);

        return $product;
    }
}
