<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Type\Configurable;

use PHPUnit\Framework\Attributes\DataProvider;
use ArrayIterator;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Type_Configurable;
use Mage_Catalog_Model_Product_Type_Configurable_AttributeEditor as Subject;
use Mage_Catalog_Model_Resource_Product_Type_Configurable_Product_Collection;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use Varien_Object;

final class AttributeEditorTest extends OpenMageTest
{
    private Subject $editor;

    private Mage_Catalog_Model_Product $product;

    private mixed $originalFlag;

    private string $version;

    /** @var int[] */
    private array $linkedIds;

    #[Override]
    protected function setUp(): void
    {
        $this->originalFlag = Mage::getStoreConfig(Subject::XML_PATH_ALLOW_ATTRIBUTE_CHANGES);
        Mage::app()->getStore()->setConfig(Subject::XML_PATH_ALLOW_ATTRIBUTE_CHANGES, '1');
        $this->editor = Mage::getModel('catalog/product_type_configurable_attributeEditor');

        $attributes = [];
        foreach ([11 => 'size', 12 => 'colour', 13 => 'finish'] as $id => $code) {
            $attributes[$id] = Mage::getModel('catalog/resource_eav_attribute')->setData([
                'attribute_id' => $id, 'attribute_code' => $code, 'frontend_label' => $code, 'store_label' => $code,
                'is_global' => 1, 'is_visible' => 1, 'is_configurable' => 1, 'is_user_defined' => 1,
                'frontend_input' => 'select', 'source_model' => 'catalog/product_visibility',
            ]);
        }

        $children = [
            21 => new Varien_Object(['sku' => 'A', 'size' => 1, 'colour' => 1, 'finish' => 1]),
            22 => new Varien_Object(['sku' => 'B', 'size' => 2, 'colour' => 1, 'finish' => null]),
        ];
        $collection = $this->createMock(Mage_Catalog_Model_Resource_Product_Type_Configurable_Product_Collection::class);
        $collection->method('getAllIds')->willReturn(array_keys($children));
        $collection->method('addIdFilter')->willReturnSelf();
        $collection->method('addFieldToFilter')->willReturnSelf();
        $collection->method('addFilterByRequiredOptions')->willReturnSelf();
        $collection->method('getItems')->willReturn($children);
        $collection->method('getIterator')->willReturn(new ArrayIterator($children));

        $type = $this->createPartialMock(Mage_Catalog_Model_Product_Type_Configurable::class, [
            'getSetAttributes', 'getUsedProductCollection', 'getUsedProductIds', 'getConfigurableAttributes',
        ]);
        $type->method('getSetAttributes')->willReturn($attributes);
        $type->method('getUsedProductCollection')->willReturn($collection);
        $this->linkedIds = array_keys($children);
        $type->method('getUsedProductIds')->willReturnCallback(fn() => $this->linkedIds);
        $rows = [];
        $saved = [];
        foreach ([11, 12] as $position => $id) {
            $rows[] = ['attribute_id' => $id, 'id' => 100 + $id, 'position' => $position, 'label' => 'Custom', 'values' => [['pricing_value' => 7]]];
            $saved[] = Mage::getModel('catalog/product_type_configurable_attribute')
                ->setId(100 + $id)->setAttributeId($id)->setProductAttribute($attributes[$id]);
        }

        $type->method('getConfigurableAttributes')->willReturn($saved);
        $this->product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getCollection']);
        $this->product->method('getCollection')->willReturn($collection);
        $this->product->setIdFieldName('entity_id')->setId(10)->setStoreId(0)->setTypeId('configurable')
            ->setTypeInstance($type)->setCanSaveConfigurableAttributes(true)
            ->setConfigurableAttributesData($rows)->setConfigurableProductsData([]);
        $type->setProduct($this->product);
        $form = $this->editor->getFormData($this->product);
        self::assertArrayHasKey('version', $form);
        $this->version = $form['version'];
    }

    #[Override]
    protected function tearDown(): void
    {
        Mage::app()->getStore()->setConfig(Subject::XML_PATH_ALLOW_ATTRIBUTE_CHANGES, $this->originalFlag);
    }

    public function testReplaceOnEmptyProductRetainsPriceLabelAndIdentity(): void
    {
        $original = $this->product->getConfigurableAttributesData();
        $this->editor->prepare($this->product, [12 => 'remove', 13 => 'add'], $this->version);
        $rows = $this->product->getConfigurableAttributesData();
        self::assertSame($original[0], $rows[0]);
        self::assertSame(13, $rows[1]['attribute_id']);
        self::assertSame(1, $rows[1]['use_default']);
        self::assertSame([], $rows[1]['values']);
        self::assertTrue($this->product->getIsRelationsChanged());
    }

    /**
     * @param array<int|string, string> $changes
     */
    #[DataProvider('provideInvalidChanges')]
    public function testInvalidSelectionLeavesProductUnchanged(array $changes, string $message): void
    {
        $this->product->setConfigurableProductsData([21 => [], 22 => []]);
        $original = $this->product->getConfigurableAttributesData();
        try {
            $this->editor->prepare($this->product, $changes, $this->version);
            self::fail('Invalid change accepted');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertStringContainsString($message, $mageCoreException->getMessage());
            self::assertSame($original, $this->product->getConfigurableAttributesData());
        }
    }

    public static function provideInvalidChanges(): iterable
    {
        yield 'last attribute' => [[11 => 'remove', 12 => 'remove'], 'one or more attributes'];
        yield 'unknown attribute' => [[14 => 'add'], 'invalid'];
        yield 'already present' => [[11 => 'add'], 'invalid'];
        yield 'invalid operation' => [[13 => 'replace'], 'invalid'];
        yield 'malformed id' => [['11x' => 'remove'], 'invalid'];
        yield 'duplicate combination' => [[11 => 'remove'], '"A" and "B"'];
        yield 'missing option' => [[13 => 'add'], '"finish" on SKU "B"'];
    }

    public function testRemovingAnAttributeKeepsBothLinksAndMarksOnlyTheRemovedRow(): void
    {
        $links = [21 => [], 22 => []];
        $this->product->setConfigurableProductsData($links);
        $this->editor->prepare($this->product, [12 => 'remove'], $this->version);
        /** @var Mage_Catalog_Model_Product_Type_Configurable $type */
        $type = $this->product->getTypeInstance();
        $saved = $type->getConfigurableAttributes();
        self::assertFalse($saved[0]->isDeleted());
        self::assertTrue($saved[1]->isDeleted());
        self::assertSame($links, $this->product->getConfigurableProductsData());
        self::assertSame([11], array_column($this->product->getConfigurableAttributesData(), 'attribute_id'));
    }

    public function testDisabledSettingAlsoBlocksDirectSubmission(): void
    {
        Mage::app()->getStore()->setConfig(Subject::XML_PATH_ALLOW_ATTRIBUTE_CHANGES, '0');
        self::assertSame([], $this->editor->getFormData($this->product));
        $this->expectException(Mage_Core_Exception::class);
        $this->editor->prepare($this->product, [12 => 'remove'], $this->version);
    }

    public function testStoreViewAndReadOnlyProductHideChoices(): void
    {
        $this->product->setStoreId(1);
        self::assertSame([], $this->editor->getFormData($this->product));
        $this->product->setStoreId(0)->setCompositeReadonly(true);
        self::assertSame([], $this->editor->getFormData($this->product));
    }

    public function testInitialSelectionStillUsesTheCreationForm(): void
    {
        /** @var Mage_Catalog_Model_Product_Type_Configurable $type */
        $type = $this->product->getTypeInstance();
        foreach ($type->getConfigurableAttributes() as $attribute) {
            $attribute->setId(null);
        }

        $rows = $type->getConfigurableAttributesAsArray();
        $this->product->setConfigurableAttributesData($rows);
        self::assertSame([], $this->editor->getFormData($this->product));
        $this->editor->prepare($this->product, null);
        self::assertSame($rows, $this->product->getConfigurableAttributesData());
    }

    public function testAStaleGridCannotUndoNewAssociations(): void
    {
        $this->linkedIds[] = 23;
        $this->expectExceptionMessage('associated products have changed');
        $this->editor->prepare($this->product, [12 => 'remove'], $this->version);
    }

    public function testAStaleGridCannotOverwriteLabels(): void
    {
        /** @var Mage_Catalog_Model_Product_Type_Configurable $type */
        $type = $this->product->getTypeInstance();
        $type->getConfigurableAttributes()[0]->setLabel('Updated');

        $this->expectExceptionMessage('Reload the product');
        $this->editor->prepare($this->product, [12 => 'remove'], $this->version);
    }

    public function testStaleFormCannotOverwriteExistingAttributes(): void
    {
        $rows = $this->product->getConfigurableAttributesData();
        $rows[0]['id'] = 999;
        $this->product->setConfigurableAttributesData($rows);
        $this->expectException(Mage_Core_Exception::class);
        $this->editor->prepare($this->product, null);
    }
}
