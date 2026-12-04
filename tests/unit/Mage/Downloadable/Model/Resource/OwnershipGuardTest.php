<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Model\Resource;

use Generator;
use Mage_Bundle_Model_Option;
use Mage_Bundle_Model_Resource_Option;
use Mage_Bundle_Model_Resource_Selection;
use Mage_Bundle_Model_Selection;
use Mage_Core_Exception;
use Mage_Core_Model_Abstract;
use Mage_Core_Model_Resource_Db_Abstract;
use Mage_Downloadable_Model_Link;
use Mage_Downloadable_Model_Resource_Link;
use Mage_Downloadable_Model_Resource_Sample;
use Mage_Downloadable_Model_Sample;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 * Saving a downloadable link or sample, or a bundle option or selection, that has an id updates that row, so
 * saving it under another product moved another product's row. The resources refuse that in _beforeSave(),
 * whichever code saves the model.
 */
final class OwnershipGuardTest extends OpenMageTest
{
    private const PRODUCT_ID = 5;

    private const ROW_ID = 11;

    /**
     * @param class-string<Mage_Core_Model_Resource_Db_Abstract> $resourceClass
     * @param non-empty-string                                   $lookup
     * @param class-string<Mage_Core_Model_Abstract>             $modelClass
     */
    #[DataProvider('provideResources')]
    public function testSaveUnderAnotherProductIsRefused(
        string $resourceClass,
        string $lookup,
        string $modelClass,
        string $idKey,
        string $parentKey,
        string $message,
    ): void {
        $resource = $this->mockResource($resourceClass, $lookup, [self::ROW_ID => self::PRODUCT_ID + 1]);
        $model = (new $modelClass())->setData([$idKey => (string) self::ROW_ID, $parentKey => self::PRODUCT_ID]);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage(sprintf($message, self::ROW_ID));
        $this->callBeforeSave($resource, $model);
    }

    /**
     * @param class-string<Mage_Core_Model_Resource_Db_Abstract> $resourceClass
     * @param non-empty-string                                   $lookup
     * @param class-string<Mage_Core_Model_Abstract>             $modelClass
     */
    #[DataProvider('provideResources')]
    public function testSaveUnderOwnProductOrOfNewRowIsAllowed(
        string $resourceClass,
        string $lookup,
        string $modelClass,
        string $idKey,
        string $parentKey,
    ): void {
        $resource = $this->mockResource($resourceClass, $lookup, [self::ROW_ID => self::PRODUCT_ID]);
        $own = (new $modelClass())->setData([$idKey => (string) self::ROW_ID, $parentKey => (string) self::PRODUCT_ID]);
        $new = (new $modelClass())->setData([$parentKey => self::PRODUCT_ID + 1]);

        self::assertSame($resource, $this->callBeforeSave($resource, $own));
        self::assertSame($resource, $this->callBeforeSave($resource, $new));
    }

    public static function provideResources(): Generator
    {
        yield 'downloadable link' => [
            Mage_Downloadable_Model_Resource_Link::class,
            'getProductIdsByLinkIds',
            Mage_Downloadable_Model_Link::class,
            'link_id',
            'product_id',
            'The downloadable link with ID "%s" belongs to another product.',
        ];
        yield 'downloadable sample' => [
            Mage_Downloadable_Model_Resource_Sample::class,
            'getProductIdsBySampleIds',
            Mage_Downloadable_Model_Sample::class,
            'sample_id',
            'product_id',
            'The downloadable sample with ID "%s" belongs to another product.',
        ];
        yield 'bundle option' => [
            Mage_Bundle_Model_Resource_Option::class,
            'getParentIdsByOptionIds',
            Mage_Bundle_Model_Option::class,
            'option_id',
            'parent_id',
            'The bundle option with ID "%s" belongs to another product.',
        ];
        yield 'bundle selection' => [
            Mage_Bundle_Model_Resource_Selection::class,
            'getParentProductIdsBySelectionIds',
            Mage_Bundle_Model_Selection::class,
            'selection_id',
            'parent_product_id',
            'The bundle selection with ID "%s" belongs to another product.',
        ];
    }

    /**
     * @param class-string<Mage_Core_Model_Resource_Db_Abstract> $resourceClass
     * @param non-empty-string                                   $lookup
     * @param array<int, int>                                    $owners
     */
    private function mockResource(string $resourceClass, string $lookup, array $owners): Mage_Core_Model_Resource_Db_Abstract
    {
        $resource = $this->getMockBuilder($resourceClass)
            ->disableOriginalConstructor()
            ->onlyMethods([$lookup])
            ->getMock();
        $resource->method($lookup)->willReturnCallback(
            static fn(array $ids): array => array_intersect_key($owners, array_flip(array_map(intval(...), $ids))),
        );

        return $resource;
    }

    private function callBeforeSave(Mage_Core_Model_Resource_Db_Abstract $resource, Mage_Core_Model_Abstract $model): mixed
    {
        return (new ReflectionMethod($resource, '_beforeSave'))->invoke($resource, $model);
    }
}
