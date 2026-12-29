<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Model\Resource\Item;

use Mage;
use Mage_Wishlist_Model_Resource_Item_Collection as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Wishlist\Model\Resource\Item\CollectionTrait;

final class CollectionTest extends OpenMageTest
{
    use CollectionTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('wishlist/resource_item_collection');
    }

    /**
     * @group Model
     */
    public function testAddWishlistFilter(): void
    {
        $object = Mage::getModel('wishlist/wishlist');
        self::assertInstanceOf(Subject::class, self::$subject->addWishlistFilter($object));
    }

    /**
     * @group Model
     */
    public function testAddCustomerIdFilter(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addCustomerIdFilter(1));
    }

    /**
     * @group Model
     */
    public function testAddStoreFilter(): void
    {
        /** @phpstan-ignore-next-line */
        self::assertInstanceOf(Subject::class, self::$subject->addStoreFilter(1));
        self::assertInstanceOf(Subject::class, self::$subject->addStoreFilter([1]));
    }

    /**
     * @group Model
     */
    public function testAddStoreData(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addStoreData());
    }

    /**
     * @group Model
     */
    public function testAddWishListSortOrder(): void
    {
        /** @phpstan-ignore-next-line */
        self::assertInstanceOf(Subject::class, self::$subject->addWishListSortOrder());
    }

    /**
     * @group Model
     */
    public function testResetSortOrder(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->resetSortOrder());
    }

    /**
     * @group Model
     */
    public function testSetVisibilityFilter(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setVisibilityFilter());
    }

    /**
     * @group Model
     */
    public function testSetSalableFilter(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setSalableFilter());
    }

    /**
     * @group Model
     */
    public function testSetInStockFilter(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setInStockFilter());
    }

    /**
     * @group Model
     */
    public function testAddDaysInWishlist(): void
    {
        /** @phpstan-ignore-next-line */
        self::assertInstanceOf(Subject::class, self::$subject->addDaysInWishlist());
    }

    /**
     * @group Model
     */
    public function testAddDaysFilter(): void
    {
        /** @phpstan-ignore-next-line */
        self::assertInstanceOf(Subject::class, self::$subject->addDaysFilter(null));
        self::assertInstanceOf(Subject::class, self::$subject->addDaysFilter(['from' => 1, 'to' => 3]));
    }

    /**
     * @group Model
     */
    public function testAddProductNameFilter(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addProductNameFilter('test'));
    }

    /**
     * @group Model
     */
    public function testSetOrderByProductName(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setOrderByProductName('asc'));
    }

    /**
     * @group Model
     */
    public function testGetItemsQty(): void
    {
        self::assertIsInt(self::$subject->getItemsQty());
    }

    /**
     * @group Model
     */
    public function testSetWebsiteId(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setWebsiteId(1));
    }

    /**
     * @group Model
     */
    public function testSetCustomerGroupId(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setCustomerGroupId(1));
    }
}
