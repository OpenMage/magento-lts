<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Resource;

use Mage;
use Mage_Catalog_Model_Resource_Url as Subject;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Resource\UrlTrait;
use Override;
use Throwable;
use Varien_Db_Adapter_Pdo_Mysql;

/**
 * Cleanup of the rewrites a store has for categories outside its category tree, against the database
 *
 * Each test runs in a transaction that is rolled back. Without a database connection the tests are skipped.
 */
final class UrlTest extends OpenMageTest
{
    use UrlTrait;

    private static Varien_Db_Adapter_Pdo_Mysql $adapter;

    private Subject $subject;

    private Mage_Core_Model_Store $store;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        try {
            $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
            if (!$adapter instanceof Varien_Db_Adapter_Pdo_Mysql) {
                self::markTestSkipped('Needs a MySQL database connection.');
            }

            $adapter->fetchOne('SELECT 1');
        } catch (Throwable $throwable) {
            self::markTestSkipped('Needs a database connection: ' . $throwable->getMessage());
        }

        self::$adapter = $adapter;
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::$adapter->beginTransaction();
        $this->subject = Mage::getResourceModel('catalog/url');
        $store = $this->subject->getStores((int) Mage::app()->getDefaultStoreView()->getId());
        if (!$store instanceof Mage_Core_Model_Store) {
            self::markTestSkipped('Needs a store view with a root category.');
        }

        $this->store = $store;
    }

    protected function tearDown(): void
    {
        self::$adapter->rollBack();
        parent::tearDown();
    }

    /**
     * @group Model
     */
    public function testFindsAndDeletesRewritesOfCategoriesOutsideTheStoreTree(): void
    {
        $storeId = (int) $this->store->getId();
        $rootId = (int) $this->store->getRootCategoryId();
        $before = $this->getInvalidCategoryIds($storeId);
        $insideId = $this->createCategory($rootId, $this->store->getRootCategoryPath());
        $outsideRootId = $this->createCategory(1, '1');
        $outsideId = $this->createCategory($outsideRootId, '1/' . $outsideRootId);

        $kept = [
            $this->createRewrite($storeId, $rootId),
            $this->createRewrite($storeId, $insideId),
            $this->createRewrite($storeId, null),
            // Only the store's own rewrites are deleted
            $this->createRewrite(0, $outsideId),
        ];
        $deleted = [
            $this->createRewrite($storeId, $outsideRootId),
            $this->createRewrite($storeId, $outsideId),
            // Custom rewrites and redirects too
            $this->createRewrite($storeId, $outsideId, false),
        ];

        self::assertSame(
            [$outsideRootId, $outsideId],
            array_values(array_diff($this->getInvalidCategoryIds($storeId), $before)),
        );

        $this->subject->clearStoreCategoriesInvalidRewrites($storeId);

        self::assertSame($kept, $this->getRewriteIds([...$kept, ...$deleted]));
    }

    /**
     * @group Model
     */
    public function testKeepsEverythingWhenAllCategoriesAreInTheStoreTree(): void
    {
        $storeId = (int) $this->store->getId();
        $rootId = (int) $this->store->getRootCategoryId();
        $before = $this->getInvalidCategoryIds($storeId);
        $insideId = $this->createCategory($rootId, $this->store->getRootCategoryPath());
        // A category outside the tree with rewrites only in another store is not reported
        $outsideId = $this->createCategory(1, '1');

        $kept = [
            $this->createRewrite($storeId, $rootId),
            $this->createRewrite($storeId, $insideId),
            $this->createRewrite(0, $outsideId),
        ];

        self::assertSame($before, $this->getInvalidCategoryIds($storeId));

        $this->subject->clearStoreCategoriesInvalidRewrites($storeId);

        self::assertSame($kept, $this->getRewriteIds($kept));
    }

    /**
     * @group Model
     */
    public function testFindsAndDeletesRewritesOfCategoriesThatNoLongerExist(): void
    {
        $storeId = (int) $this->store->getId();
        $before = $this->getOrphanedCategoryIds();
        $insideId = $this->createCategory((int) $this->store->getRootCategoryId(), $this->store->getRootCategoryPath());
        $categoryTable = $this->subject->getTable('catalog/category');
        $missingId = (int) self::$adapter->fetchOne('SELECT MAX(entity_id) FROM ' . $categoryTable) + 1000;

        $kept = [
            $this->createRewrite($storeId, $insideId),
            $this->createRewrite($storeId, null),
        ];
        // Only an import with foreign key checks off can leave these
        self::$adapter->query('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $deleted = [
                $this->createRewrite($storeId, $missingId),
                $this->createRewrite(0, $missingId, false),
            ];
        } finally {
            self::$adapter->query('SET FOREIGN_KEY_CHECKS = 1');
        }

        self::assertSame([$missingId], array_values(array_diff($this->getOrphanedCategoryIds(), $before)));

        $this->subject->clearOrphanedCategoryRewrites();

        self::assertSame([], $this->subject->getOrphanedRewriteCategoryIds());
        self::assertSame($kept, $this->getRewriteIds([...$kept, ...$deleted]));
    }

    /**
     * @group Model
     */
    public function testUnknownStoreIsNotCleaned(): void
    {
        self::assertNull($this->subject->getStoreInvalidRewriteCategoryIds(999999));
        self::assertSame($this->subject, $this->subject->clearStoreCategoriesInvalidRewrites(999999));
    }

    private function createCategory(int $parentId, string $parentPath): int
    {
        $resource = Mage::getResourceSingleton('catalog/category');
        $table = $this->subject->getTable('catalog/category');
        self::$adapter->insert($table, [
            'entity_type_id'   => (int) $resource->getTypeId(),
            'attribute_set_id' => (int) $resource->getEntityType()->getDefaultAttributeSetId(),
            'parent_id'        => $parentId,
            'path'             => '',
            'level'            => substr_count($parentPath, '/') + 1,
            'position'         => 1,
            'children_count'   => 0,
        ]);
        $categoryId = (int) self::$adapter->lastInsertId($table);
        self::$adapter->update($table, ['path' => $parentPath . '/' . $categoryId], ['entity_id = ?' => $categoryId]);

        return $categoryId;
    }

    /**
     * The invalid categories of the store, in ascending order, including any the database had before the test
     *
     * @return int[]
     */
    private function getInvalidCategoryIds(int $storeId): array
    {
        $invalid = $this->subject->getStoreInvalidRewriteCategoryIds($storeId);
        self::assertIsArray($invalid);
        sort($invalid);

        return $invalid;
    }

    /**
     * @return int[] in ascending order, including any the database had before the test
     */
    private function getOrphanedCategoryIds(): array
    {
        $orphaned = $this->subject->getOrphanedRewriteCategoryIds();
        sort($orphaned);

        return $orphaned;
    }

    private function createRewrite(int $storeId, ?int $categoryId, bool $isSystem = true): int
    {
        $table = $this->subject->getMainTable();
        $path = uniqid('url-test-', true);
        self::$adapter->insert($table, [
            'store_id'     => $storeId,
            'category_id'  => $categoryId,
            'id_path'      => $path,
            'request_path' => $path . '.html',
            'target_path'  => 'catalog/category/view/id/' . (int) $categoryId,
            'is_system'    => (int) $isSystem,
        ]);

        return (int) self::$adapter->lastInsertId($table);
    }

    /**
     * @param  int[] $rewriteIds
     * @return int[] the ones that still exist, in ascending order
     */
    private function getRewriteIds(array $rewriteIds): array
    {
        $select = self::$adapter->select()
            ->from($this->subject->getMainTable(), ['url_rewrite_id'])
            ->where('url_rewrite_id IN (?)', $rewriteIds)
            ->order('url_rewrite_id');

        return array_map(intval(...), self::$adapter->fetchCol($select));
    }
}
