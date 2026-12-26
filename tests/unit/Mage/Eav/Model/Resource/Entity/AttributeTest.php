<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Model\Resource\Entity;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Iterator;
use Mage_Core_Exception;
use Mage_Eav_Model_Entity_Attribute;
use Mage_Eav_Model_Resource_Entity_Attribute as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Resource\Entity\AttributeTrait;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;
use ReflectionProperty;
use Varien_Db_Adapter_Interface;

/**
 * An attribute keeps its entity type and user-defined flag, a saved id must exist, and only the attribute's own
 * options are updated or deleted, whichever caller saves it
 */
final class AttributeTest extends OpenMageTest
{
    use AttributeTrait;

    private const PRODUCT_TYPE = 4;

    private const CUSTOMER_TYPE = 1;

    /**
     * Attribute 135 is a user-defined product attribute with options 10 and 11, attribute 12 a system customer
     * attribute and attribute 136 a product attribute installed with a code the model no longer accepts
     *
     * @var array<int, array{entity_type_id: string, attribute_code: string, is_user_defined: string}>
     */
    private const STORED = [
        135 => ['entity_type_id' => '4', 'attribute_code' => 'color', 'is_user_defined' => '1'],
        12 => ['entity_type_id' => '1', 'attribute_code' => 'password_hash', 'is_user_defined' => '0'],
        136 => ['entity_type_id' => '4', 'attribute_code' => 'legacy-code', 'is_user_defined' => '1'],
    ];

    /**
     * @var array<int, list<int>>
     */
    private const OPTIONS = [135 => [10, 11]];

    /**
     * @param array<string, mixed> $data
     */
    #[Group('Model')]
    #[DataProvider('provideRefusedAttribute')]
    public function testBeforeSaveRefusesAttribute(array $data): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->callBeforeSave(new Mage_Eav_Model_Entity_Attribute($data));
    }

    public static function provideRefusedAttribute(): Iterator
    {
        yield 'customer attribute moved to products' => [
            ['attribute_id' => 12, 'entity_type_id' => self::PRODUCT_TYPE, 'attribute_code' => 'password_hash'],
        ];
        yield 'product attribute moved to customers' => [
            ['attribute_id' => 135, 'entity_type_id' => self::CUSTOMER_TYPE],
        ];
        yield 'system attribute made user-defined' => [
            ['attribute_id' => 12, 'entity_type_id' => self::CUSTOMER_TYPE, 'is_user_defined' => 1],
        ];
        yield 'user-defined attribute made system' => [
            ['attribute_id' => 135, 'is_user_defined' => 0],
        ];
        yield 'id that does not exist' => [
            ['attribute_id' => 999, 'entity_type_id' => self::PRODUCT_TYPE, 'attribute_code' => 'new_code'],
        ];
        yield 'code of an unloaded attribute replaced by a non-identifier' => [
            ['attribute_id' => 135, 'attribute_code' => 'sku` = 1 OR 1=1 OR `sku'],
        ];
        yield 'option of another attribute updated' => [
            ['attribute_id' => 135, 'option' => ['value' => [10 => ['Red'], 77 => ['Other']]]],
        ];
        yield 'option of another attribute deleted' => [
            ['attribute_id' => 135, 'option' => ['value' => [77 => []], 'delete' => [77 => '1']]],
        ];
        yield 'option of another attribute reordered' => [
            ['attribute_id' => 135, 'option' => ['order' => [77 => 3]]],
        ];
        yield 'option of another attribute given a swatch' => [
            ['attribute_id' => 135, 'option' => ['swatch' => ['77abc' => '#fff']]],
        ];
        yield 'swatch that ends the form field' => [
            ['attribute_id' => 135, 'option' => ['value' => [10 => ['Red']], 'swatch' => [10 => '"><img src=x onerror=alert(1)>']]],
        ];
        yield 'swatch that is a color name' => [
            ['attribute_id' => 135, 'option' => ['swatch' => [10 => 'red']]],
        ];
        yield 'swatch with five digits' => [
            ['attribute_id' => 135, 'option' => ['swatch' => [10 => '#ff000']]],
        ];
        yield 'swatch with seven digits' => [
            ['attribute_id' => 135, 'option' => ['swatch' => [10 => '#ff00000']]],
        ];
        yield 'swatch without the hash' => [
            ['attribute_id' => 135, 'option' => ['swatch' => [10 => 'ff0000']]],
        ];
        yield 'swatch followed by a newline' => [
            ['attribute_id' => 135, 'option' => ['swatch' => [10 => "#ff0000\n"]]],
        ];
        yield 'swatch posted as an array' => [
            ['attribute_id' => 135, 'option' => ['swatch' => [10 => ['#ff0000']]]],
        ];
        yield 'swatch of a new option that is not a color' => [
            ['entity_type_id' => self::PRODUCT_TYPE, 'option' => ['value' => ['option_0' => ['Red']], 'swatch' => ['option_0' => 'url(x)']]],
        ];
        yield 'swatches posted as a string' => [
            ['attribute_id' => 135, 'option' => ['swatch' => '#ff0000']],
        ];
        yield 'existing option posted for a new attribute' => [
            ['entity_type_id' => self::PRODUCT_TYPE, 'option' => ['value' => [10 => ['Red']]]],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[Group('Model')]
    #[DataProvider('provideAcceptedAttribute')]
    public function testBeforeSaveAcceptsAttribute(array $data): void
    {
        $attribute = new Mage_Eav_Model_Entity_Attribute($data);
        $this->callBeforeSave($attribute);

        self::assertSame($data['attribute_id'] ?? null, $attribute->getId());
    }

    public static function provideAcceptedAttribute(): Iterator
    {
        yield 'new attribute with new options' => [
            ['entity_type_id' => self::PRODUCT_TYPE, 'option' => ['value' => ['option_0' => ['Red']], 'order' => ['option_0' => 1]]],
        ];
        yield 'loaded attribute saved unchanged' => [
            ['attribute_id' => 135, 'entity_type_id' => '4', 'attribute_code' => 'color', 'is_user_defined' => '1'],
        ];
        yield 'attribute set assignment without entity type data' => [
            ['attribute_id' => 135, 'attribute_set_id' => 9, 'attribute_group_id' => 10, 'sort_order' => 3],
        ];
        yield 'stored legacy code kept' => [
            ['attribute_id' => 136, 'attribute_code' => 'legacy-code', 'is_user_defined' => 1],
        ];
        yield 'code renamed to an identifier' => [
            ['attribute_id' => 135, 'attribute_code' => 'colour'],
        ];
        yield 'own options updated, deleted and added' => [
            ['attribute_id' => 135, 'option' => [
                'value' => [10 => ['Red'], 11 => [], 'option_0' => ['Blue']],
                'order' => [10 => 2, 'option_0' => 1],
                'delete' => [11 => '1', 'option_0' => ''],
                'swatch' => [10 => '#f00'],
            ]],
        ];
    }

    /**
     * Swatches are stored as lower-case #rrggbb, the format the fallback swatch image reads, and an empty value
     * still removes a swatch
     */
    #[Group('Model')]
    #[DataProvider('provideSwatchColor')]
    public function testBeforeSaveNormalizesSwatchColors(mixed $posted, mixed $saved): void
    {
        $attribute = new Mage_Eav_Model_Entity_Attribute(['attribute_id' => 135, 'option' => [
            'value' => [10 => ['Red']],
            'swatch' => [10 => $posted],
        ]]);
        $this->callBeforeSave($attribute);

        self::assertSame($saved, $attribute->getOption()['swatch'][10]);
    }

    public static function provideSwatchColor(): Iterator
    {
        yield 'color picker value' => ['#1a2b3c', '#1a2b3c'];
        yield 'upper case' => ['#FF00AA', '#ff00aa'];
        yield 'short form' => ['#F0a', '#ff00aa'];
        yield 'removed swatch' => ['', ''];
        yield 'removed swatch as zero' => ['0', '0'];
        yield 'removed swatch as null' => [null, null];
    }

    /**
     * Option rows are updated and deleted only together with the attribute id
     */
    #[Group('Model')]
    public function testSaveOptionConfinesWritesToTheAttribute(): void
    {
        $where = [];
        $adapter = $this->createMock(Varien_Db_Adapter_Interface::class);
        $adapter->method('delete')->willReturnCallback(static function (string $table, array $condition) use (&$where): int {
            $where[] = ['delete', $table, $condition];
            return 1;
        });
        $adapter->method('update')->willReturnCallback(static function (string $table, array $bind, array $condition) use (&$where): int {
            $where[] = ['update', $table, $condition];
            return 1;
        });

        $subject = $this->createPartialMock(Subject::class, ['_getWriteAdapter']);
        $subject->method('_getWriteAdapter')->willReturn($adapter);
        (new ReflectionProperty(Subject::class, '_mainTable'))->setValue($subject, 'eav/attribute');
        (new ReflectionProperty(Subject::class, '_tables'))->setValue($subject, [
            'eav/attribute' => 'eav_attribute',
            'eav/attribute_option' => 'eav_attribute_option',
            'eav/attribute_option_value' => 'eav_attribute_option_value',
            'eav/attribute_option_swatch' => 'eav_attribute_option_swatch',
        ]);

        $attribute = new Mage_Eav_Model_Entity_Attribute(['attribute_id' => 135, 'frontend_input' => 'select', 'option' => [
            'value' => [10 => ['Red'], 11 => []],
            'order' => [10 => 2],
            'delete' => [11 => '1'],
        ]]);
        (new ReflectionMethod(Subject::class, '_saveOption'))->invoke($subject, $attribute);

        $optionTable = 'eav_attribute_option';
        $optionWrites = array_values(array_filter($where, static fn(array $write): bool => $write[1] === $optionTable));
        self::assertSame([
            ['update', $optionTable, ['option_id =?' => 10, 'attribute_id =?' => 135]],
            ['delete', $optionTable, ['option_id = ?' => 11, 'attribute_id = ?' => 135]],
        ], $optionWrites);
    }

    private function callBeforeSave(Mage_Eav_Model_Entity_Attribute $attribute): void
    {
        (new ReflectionMethod(Subject::class, '_beforeSave'))->invoke($this->createSubject(), $attribute);
    }

    private function createSubject(): MockObject&Subject
    {
        $subject = $this->createPartialMock(Subject::class, ['_getStoredAttributeData', '_getAttributeOptionIds']);
        $subject->method('_getStoredAttributeData')->willReturnCallback(
            static fn(int|string $id): ?array => self::STORED[(int) $id] ?? null,
        );
        $subject->method('_getAttributeOptionIds')->willReturnCallback(
            static fn(int|string $id): array => self::OPTIONS[(int) $id] ?? [],
        );

        return $subject;
    }
}
