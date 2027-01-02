<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Category;

use Generator;
use Mage_Catalog_Model_Category;
use Mage_Catalog_Model_Category_Api as Subject;
use Mage_Catalog_Model_Category_Api_V2 as SubjectV2;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;

/**
 * catalog_category.create and update copied every category attribute from the input, including the static
 * path, level and children_count. A path chose the ancestors whose children_count create() increments and
 * where the category sits in the tree, and update() could move a category without the move permission.
 */
final class ApiTreeAttributesTest extends OpenMageTest
{
    private const STORED = ['path' => '1/2/5', 'level' => 2, 'children_count' => 0, 'parent_id' => 2];

    private const INPUT = [
        'name' => 'Renamed',
        'position' => 3,
        'path' => '1/2/99/5',
        'level' => 9,
        'children_count' => 40,
        'parent_id' => 99,
    ];

    public function testUpdateKeepsTheCategoryInPlace(): void
    {
        $category = $this->mockCategory();
        $subject = $this->mockSubject(Subject::class, $category);

        self::assertTrue($subject->update(5, self::INPUT));
        $this->assertOnlyContentChanged($category);
    }

    public function testUpdateV2KeepsTheCategoryInPlace(): void
    {
        $category = $this->mockCategory();
        $subject = $this->mockSubject(SubjectV2::class, $category);

        self::assertTrue($subject->update(5, $this->toObject(self::INPUT)));
        $this->assertOnlyContentChanged($category);
    }

    /**
     * create() and update() share this check, so create() cannot take a path either.
     */
    #[DataProvider('provideAttributeCodes')]
    public function testIsAllowedAttributeForWrite(string $code, bool $expected): void
    {
        $method = new ReflectionMethod(Subject::class, '_isAllowedAttributeForWrite');
        self::assertSame($expected, $method->invoke(new Subject(), $this->createAttribute($code)));
    }

    public static function provideAttributeCodes(): Generator
    {
        yield 'path' => ['path', false];
        yield 'level' => ['level', false];
        yield 'children_count' => ['children_count', false];
        yield 'parent_id' => ['parent_id', false];
        yield 'entity_id stays ignored' => ['entity_id', false];
        yield 'name' => ['name', true];
        yield 'position' => ['position', true];
        yield 'is_active' => ['is_active', true];
    }

    private function assertOnlyContentChanged(Mage_Catalog_Model_Category $category): void
    {
        self::assertSame('Renamed', $category->getDataByKey('name'));
        self::assertSame(3, $category->getDataByKey('position'));
        foreach (self::STORED as $code => $value) {
            self::assertSame($value, $category->getDataByKey($code), $code);
        }
    }

    /**
     * @template T of Subject
     * @param  class-string<T> $class
     * @return MockObject&T
     */
    private function mockSubject(string $class, Mage_Catalog_Model_Category $category): MockObject
    {
        $subject = $this->createPartialMock($class, ['_initCategory']);
        $subject->method('_initCategory')->willReturn($category);

        return $subject;
    }

    /**
     * @return Mage_Catalog_Model_Category&MockObject
     */
    private function mockCategory(): MockObject
    {
        $attributes = array_map(
            $this->createAttribute(...),
            ['name', 'position', 'path', 'level', 'children_count', 'parent_id'],
        );

        $category = $this->createPartialMock(Mage_Catalog_Model_Category::class, ['getAttributes', 'validate', 'save']);
        $category->method('getAttributes')->willReturn($attributes);
        $category->method('validate')->willReturn(true);
        $category->expects(self::once())->method('save')->willReturnSelf();
        $category->setData(['entity_id' => 5, 'name' => 'Shoes', 'position' => 1] + self::STORED);

        return $category;
    }

    /**
     * SOAP v2 passes the category data as an object
     *
     * @param array<string, mixed> $data
     */
    private function toObject(array $data): mixed
    {
        return (object) $data;
    }

    private function createAttribute(string $code): Mage_Catalog_Model_Resource_Eav_Attribute
    {
        $attribute = $this->createPartialMock(Mage_Catalog_Model_Resource_Eav_Attribute::class, []);
        $attribute->setData(['attribute_code' => $code, 'backend_type' => 'static']);

        return $attribute;
    }
}
