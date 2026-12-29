<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Model\Resource;

use Mage;
use Mage_Wishlist_Model_Resource_Wishlist as Subject;
use Mage_Wishlist_Model_Wishlist;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Wishlist\Model\Resource\WishlistTrait;

final class WishlistTest extends OpenMageTest
{
    use WishlistTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('wishlist/resource_wishlist');
    }

    /**
     * @group Model
     */
    public function testGetCustomerIdFieldName(): void
    {
        self::assertIsString(self::$subject->getCustomerIdFieldName());
    }

    /**
     * @group Model
     */
    public function testSetCustomerIdFieldName(): void
    {
        self::assertInstanceOf(
            Subject::class,
            self::$subject->setCustomerIdFieldName(self::$subject->getCustomerIdFieldName()),
        );
    }

    /**
     * @group Model
     */
    public function testFetchItemsCount(): void
    {
        /** @phpstan-ignore-next-line */
        self::assertIsInt(self::$subject->fetchItemsCount(new Mage_Wishlist_Model_Wishlist()));
    }
}
