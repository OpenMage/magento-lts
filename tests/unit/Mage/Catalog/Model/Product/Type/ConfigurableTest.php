<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Type;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Type_Abstract;
use Mage_Catalog_Model_Product_Type_Configurable as Subject;
use Mage_Catalog_Model_Resource_Product_Type_Configurable_Product_Collection;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\Type\ConfigurableTrait;
use PHPUnit\Framework\MockObject\MockObject;
use Varien_Object;

/**
 * super_attribute values select the child product in SQL, where MySQL reads '4x' as 4, while the
 * surcharge is looked up in PHP from the stored value. Only plain option ids of the product's own
 * configurable attributes may be used, and the stored values must be those of the child that is added.
 */
final class ConfigurableTest extends OpenMageTest
{
    use ConfigurableTrait;

    private const SIZE_ATTRIBUTE_ID = 134;

    private const SIZE_XL = 4;

    /**
     * Filters the child product collection received, as [attribute id, value] pairs
     *
     * @var array<int, array{0: mixed, 1: mixed}>
     */
    private array $filters = [];

    private MockObject&Subject $subject;

    #[Group('Model')]
    #[DataProvider('provideMalformedValues')]
    public function testGetProductByAttributesRefusesMalformedValue(mixed $value): void
    {
        $product = $this->createConfigurableProduct();

        self::assertNull($this->subject->getProductByAttributes([self::SIZE_ATTRIBUTE_ID => $value], $product));
        self::assertSame([], $this->filters, 'A malformed value must not reach the SQL filter');
    }

    #[Group('Model')]
    #[DataProvider('providePlainValues')]
    public function testGetProductByAttributesFiltersByInteger(int|string $value): void
    {
        $product = $this->createConfigurableProduct();
        $child = $this->subject->getProductByAttributes([self::SIZE_ATTRIBUTE_ID => $value], $product);

        self::assertInstanceOf(Mage_Catalog_Model_Product::class, $child);
        self::assertSame([[self::SIZE_ATTRIBUTE_ID, self::SIZE_XL]], $this->filters);
    }

    #[Group('Model')]
    #[DataProvider('provideMalformedValues')]
    public function testPrepareForCartRefusesMalformedValue(mixed $value): void
    {
        $product = $this->createConfigurableProduct();
        $result = $this->subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'super_attribute' => [self::SIZE_ATTRIBUTE_ID => $value]]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame("Please specify the product's option(s).", $result);
    }

    #[Group('Model')]
    public function testPrepareForCartStoresValuesOfAddedChild(): void
    {
        $product = $this->createConfigurableProduct();
        $result = $this->subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'super_attribute' => [self::SIZE_ATTRIBUTE_ID => '04', 999 => 'other']]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertIsArray($result);
        self::assertCount(2, $result);
        self::assertSame(
            [self::SIZE_ATTRIBUTE_ID => (string) self::SIZE_XL],
            unserialize((string) $product->getCustomOption('attributes')?->getValue()),
        );
        self::assertSame([self::SIZE_ATTRIBUTE_ID => self::SIZE_XL], $this->subject->getSelectedAttributeValues($product));
    }

    /**
     * Lite mode (wishlist) treats a malformed value as not selected, like an empty one.
     */
    #[Group('Model')]
    public function testPrepareForWishlistIgnoresMalformedValue(): void
    {
        $product = $this->createConfigurableProduct();
        $result = $this->subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'super_attribute' => [self::SIZE_ATTRIBUTE_ID => '4x']]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_LITE,
        );

        self::assertIsArray($result);
        self::assertCount(1, $result);
        self::assertNull($product->getCustomOption('attributes'));
        self::assertSame([], $this->filters);
    }

    public static function provideMalformedValues(): iterable
    {
        yield 'trailing characters' => ['4x'];
        yield 'trailing space' => ['4 '];
        yield 'leading plus' => ['+4'];
        yield 'decimal' => ['4.0'];
        yield 'list' => ['4,5'];
        yield 'negative' => ['-4'];
        yield 'condition array' => [['notnull' => 1]];
        yield 'value array' => [['4']];
    }

    public static function providePlainValues(): iterable
    {
        yield 'string' => ['4'];
        yield 'integer' => [4];
        yield 'leading zero' => ['04'];
    }

    private function createConfigurableProduct(): Mage_Catalog_Model_Product
    {
        $this->filters = [];

        $child = $this->newProduct()
            ->setId(11)
            ->setTypeId('simple')
            ->setData('size', (string) self::SIZE_XL);

        $collection = $this->createMock(Mage_Catalog_Model_Resource_Product_Type_Configurable_Product_Collection::class);
        $collection->method('addAttributeToSelect')->willReturnSelf();
        $collection->method('addAttributeToFilter')->willReturnCallback(
            function (mixed $attribute, mixed $condition) use ($collection) {
                $this->filters[] = [$attribute, $condition];
                return $collection;
            },
        );
        // MySQL compares the value with the integer column after casting it, the way (int) does
        $collection->method('getFirstItem')->willReturnCallback(function () use ($child) {
            foreach ($this->filters as [, $condition]) {
                if (!is_array($condition) && (int) $condition !== self::SIZE_XL) {
                    return $this->newProduct();
                }
            }

            return $child;
        });

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['getConfigurableAttributes', 'getUsedProductCollection'])
            ->getMock();
        $subject->method('getConfigurableAttributes')->willReturn([
            new Varien_Object([
                'attribute_id' => self::SIZE_ATTRIBUTE_ID,
                'product_attribute' => new Varien_Object(['id' => self::SIZE_ATTRIBUTE_ID, 'attribute_code' => 'size']),
            ]),
        ]);
        $subject->method('getUsedProductCollection')->willReturn($collection);

        $product = $this->newProduct()
            ->setId(10)
            ->setTypeId(Subject::TYPE_CODE)
            ->setStoreId(1);
        $product->setTypeInstance($subject, true);

        $this->subject = $subject;

        return $product;
    }

    /**
     * A product whose id can be set without loading the EAV entity type from the database
     */
    private function newProduct(): Mage_Catalog_Model_Product
    {
        return Mage::getModel('catalog/product')->setIdFieldName('entity_id');
    }
}
