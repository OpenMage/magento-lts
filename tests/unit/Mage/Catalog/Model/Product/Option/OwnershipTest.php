<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Option;

use Generator;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Option as Option;
use Mage_Catalog_Model_Product_Option_Value as Value;
use Mage_Catalog_Model_Resource_Product_Option as OptionResource;
use Mage_Catalog_Model_Resource_Product_Option_Value as ValueResource;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;

/**
 * The option and option value models took a posted option_id or option_type_id as the row to update or
 * delete, whichever product it belonged to. Every caller (API, admin product save) had to remove foreign ids
 * itself, and the API add call missed ids nested in additional_fields. The models and resources now refuse an
 * id that belongs to another product or option.
 */
final class OwnershipTest extends OpenMageTest
{
    private const PRODUCT_ID = 5;

    private const OPTION_ID = 9;

    /**
     * @param array<string, mixed> $row
     */
    #[DataProvider('provideForeignOptionRows')]
    public function testSaveOptionsRefusesOptionOfAnotherProduct(array $row): void
    {
        $subject = $this->mockOption([self::OPTION_ID => self::PRODUCT_ID + 1]);
        $subject->expects(self::never())->method('save');
        $subject->expects(self::never())->method('delete');
        $subject->expects(self::never())->method('deletePrices');
        $subject->expects(self::never())->method('getValueInstance');

        $subject->setOptions([['option_id' => 0, 'type' => 'field', 'title' => 'New'], $row]);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('belongs to another product');
        $subject->saveOptions();
    }

    public static function provideForeignOptionRows(): Generator
    {
        yield 'update' => [['option_id' => (string) self::OPTION_ID, 'type' => 'field', 'title' => 'Moved']];
        yield 'delete' => [['option_id' => (string) self::OPTION_ID, 'is_delete' => '1']];
        yield 'id with trailing text, as MySQL reads it' => [['option_id' => self::OPTION_ID . 'x', 'type' => 'field']];
    }

    public function testSaveOptionsRefusesNonScalarOptionId(): void
    {
        $subject = $this->mockOption([]);
        $subject->expects(self::never())->method('save');
        $subject->setOptions([['option_id' => [self::OPTION_ID], 'type' => 'field']]);

        $this->expectException(Mage_Core_Exception::class);
        $subject->saveOptions();
    }

    public function testSaveOptionsSavesOwnAndNewOptions(): void
    {
        $subject = $this->mockOption([self::OPTION_ID => self::PRODUCT_ID]);
        $subject->expects(self::exactly(2))->method('save')->willReturnSelf();
        $subject->setOptions([
            ['option_id' => (string) self::OPTION_ID, 'type' => 'field', 'title' => 'Own'],
            ['option_id' => '0', 'type' => 'field', 'title' => 'New'],
        ]);

        self::assertSame($subject, $subject->saveOptions());
    }

    /**
     * The option instance is shared by every product in the request, so a second product save must not
     * see the rows of the first one, whether that save succeeded or was refused.
     */
    public function testSaveOptionsClearsRowsAfterSave(): void
    {
        $subject = $this->mockOption([self::OPTION_ID => self::PRODUCT_ID]);
        $subject->expects(self::once())->method('save')->willReturnSelf();
        $subject->setOptions([['option_id' => (string) self::OPTION_ID, 'type' => 'field', 'title' => 'Own']]);

        $subject->saveOptions();

        self::assertSame([], $subject->getOptions());
        $subject->saveOptions();
    }

    public function testSaveOptionsClearsRowsWhenRefused(): void
    {
        $subject = $this->mockOption([self::OPTION_ID => self::PRODUCT_ID + 1]);
        $subject->expects(self::never())->method('save');
        $subject->setOptions([['option_id' => (string) self::OPTION_ID, 'type' => 'field', 'title' => 'Moved']]);

        $refusal = null;
        try {
            $subject->saveOptions();
        } catch (Mage_Core_Exception $mageCoreException) {
            $refusal = $mageCoreException->getMessage();
        }

        self::assertStringContainsString('belongs to another product', (string) $refusal);
        self::assertSame([], $subject->getOptions());
        $subject->saveOptions();
    }

    #[DataProvider('provideTypesWithoutValues')]
    public function testAfterSaveIgnoresValuesOfTypesWithoutValues(string $type): void
    {
        $valueInstance = $this->createPartialMock(Value::class, ['saveValues']);
        $valueInstance->expects(self::never())->method('saveValues');

        $subject = $this->createPartialMock(Option::class, ['getValueInstance']);
        $subject->method('getValueInstance')->willReturn($valueInstance);
        $subject->setData([
            'type' => $type,
            'values' => [['option_type_id' => '11', 'is_delete' => '1'], ['option_type_id' => '12', 'title' => 'Moved']],
        ]);

        (new ReflectionMethod($subject, '_afterSave'))->invoke($subject);
        self::assertSame([], $valueInstance->getValues());
    }

    public static function provideTypesWithoutValues(): Generator
    {
        foreach (['field', 'area', 'file', 'date', 'date_time', 'time'] as $type) {
            yield $type => [$type];
        }
    }

    public function testAfterSaveSavesValuesOfSelectTypes(): void
    {
        $valueInstance = $this->createPartialMock(Value::class, ['saveValues']);
        $valueInstance->expects(self::once())->method('saveValues')->willReturnSelf();

        $subject = $this->createPartialMock(Option::class, ['getValueInstance']);
        $subject->method('getValueInstance')->willReturn($valueInstance);
        $subject->setData(['type' => 'drop_down', 'values' => [['option_type_id' => '-1', 'title' => 'Red']]]);

        (new ReflectionMethod($subject, '_afterSave'))->invoke($subject);
        self::assertCount(1, $valueInstance->getValues());
    }

    /**
     * @param array<string, mixed> $row
     */
    #[DataProvider('provideForeignValueRows')]
    public function testSaveValuesRefusesValueOfAnotherOption(array $row): void
    {
        $subject = $this->mockValue([11 => self::OPTION_ID + 1]);
        $subject->expects(self::never())->method('save');
        $subject->expects(self::never())->method('delete');
        $subject->expects(self::never())->method('deleteValues');

        $subject->setValues([['option_type_id' => '-1', 'title' => 'New'], $row]);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('belongs to another option');
        $subject->saveValues();
    }

    public static function provideForeignValueRows(): Generator
    {
        yield 'update' => [['option_type_id' => '11', 'title' => 'Moved']];
        yield 'delete' => [['option_type_id' => '11', 'is_delete' => '1']];
    }

    public function testSaveValuesSavesOwnAndNewValues(): void
    {
        $subject = $this->mockValue([11 => self::OPTION_ID]);
        $subject->expects(self::exactly(2))->method('save')->willReturnSelf();
        $subject->setValues([
            ['option_type_id' => '11', 'title' => 'Own'],
            ['option_type_id' => '-1', 'title' => 'New'],
        ]);

        self::assertSame($subject, $subject->saveValues());
    }

    /**
     * A direct save() of an option model with an id must not move the option to another product.
     */
    public function testOptionResourceRefusesToMoveOption(): void
    {
        $resource = $this->createPartialMock(OptionResource::class, ['getProductIdsByOptionIds']);
        $resource->method('getProductIdsByOptionIds')->willReturn([self::OPTION_ID => self::PRODUCT_ID + 1]);
        $option = $this->createPartialMock(Option::class, ['getId']);
        $option->method('getId')->willReturn(self::OPTION_ID);
        $option->setData('product_id', self::PRODUCT_ID);

        $this->expectException(Mage_Core_Exception::class);
        (new ReflectionMethod($resource, '_beforeSave'))->invoke($resource, $option);
    }

    public function testOptionResourceSavesOwnOption(): void
    {
        $resource = $this->createPartialMock(OptionResource::class, ['getProductIdsByOptionIds']);
        $resource->method('getProductIdsByOptionIds')->willReturn([self::OPTION_ID => self::PRODUCT_ID]);
        $option = $this->createPartialMock(Option::class, ['getId']);
        $option->method('getId')->willReturn(self::OPTION_ID);
        $option->setData('product_id', (string) self::PRODUCT_ID);

        self::assertSame($resource, (new ReflectionMethod($resource, '_beforeSave'))->invoke($resource, $option));
    }

    /**
     * A direct save() of a value model with an id must not move the value to another option.
     */
    public function testValueResourceRefusesToMoveValue(): void
    {
        $resource = $this->createPartialMock(ValueResource::class, ['getOptionIdsByValueIds']);
        $resource->method('getOptionIdsByValueIds')->willReturn([11 => self::OPTION_ID]);
        $value = $this->createPartialMock(Value::class, ['getId']);
        $value->method('getId')->willReturn(11);
        $value->setData('option_id', self::OPTION_ID + 1);

        $this->expectException(Mage_Core_Exception::class);
        (new ReflectionMethod($resource, '_beforeSave'))->invoke($resource, $value);
    }

    public function testValueResourceSavesOwnValue(): void
    {
        $resource = $this->createPartialMock(ValueResource::class, ['getOptionIdsByValueIds']);
        $resource->method('getOptionIdsByValueIds')->willReturn([11 => self::OPTION_ID]);
        $value = $this->createPartialMock(Value::class, ['getId']);
        $value->method('getId')->willReturn(11);
        $value->setData('option_id', (string) self::OPTION_ID);

        self::assertSame($resource, (new ReflectionMethod($resource, '_beforeSave'))->invoke($resource, $value));
    }

    /**
     * @param  array<int, int>   $owners product id by option id, as the resource returns them
     * @return MockObject&Option
     */
    private function mockOption(array $owners): MockObject
    {
        $resource = $this->createMock(OptionResource::class);
        $resource->method('getProductIdsByOptionIds')->willReturn($owners);

        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId', 'getStoreId']);
        $product->method('getId')->willReturn(self::PRODUCT_ID);
        $product->method('getStoreId')->willReturn(0);

        $subject = $this->createPartialMock(
            Option::class,
            ['getResource', 'save', 'delete', 'deletePrices', 'deleteTitles', 'getValueInstance', 'setId', 'getId'],
        );
        $subject->method('getResource')->willReturn($resource);
        $subject->method('setId')->willReturnCallback(static fn($id) => $subject->setData('option_id', $id));
        $subject->method('getId')->willReturnCallback(static fn() => $subject->getData('option_id'));
        $subject->setProduct($product);

        return $subject;
    }

    /**
     * @param  array<int, int>  $owners option id by option value id, as the resource returns them
     * @return MockObject&Value
     */
    private function mockValue(array $owners): MockObject
    {
        $resource = $this->createMock(ValueResource::class);
        $resource->method('getOptionIdsByValueIds')->willReturn($owners);

        $option = $this->createPartialMock(Option::class, ['getId']);
        $option->method('getId')->willReturn(self::OPTION_ID);
        $option->setData('store_id', 0);

        $subject = $this->createPartialMock(Value::class, ['getResource', 'save', 'delete', 'deleteValues', 'setId', 'getId']);
        $subject->method('getResource')->willReturn($resource);
        $subject->method('setId')->willReturnCallback(static fn($id) => $subject->setData('option_type_id', $id));
        $subject->method('getId')->willReturnCallback(static fn() => $subject->getData('option_type_id'));
        $subject->setOption($option);

        return $subject;
    }
}
