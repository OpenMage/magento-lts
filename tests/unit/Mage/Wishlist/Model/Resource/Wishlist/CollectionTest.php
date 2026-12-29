<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Model\Resource\Wishlist;

use Mage;
use Mage_Wishlist_Model_Resource_Wishlist_Collection as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Wishlist\Model\Resource\Wishlist\CollectionTrait;

final class CollectionTest extends OpenMageTest
{
    use CollectionTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('wishlist/resource_wishlist_collection');
    }

    /**
     * @group Model
     */
    public function testFilterByCustomer(): void
    {
        $customer = Mage::getModel('customer/customer');
        self::assertInstanceOf(Subject::class, self::$subject->filterByCustomer($customer));
    }

    /**
     * @group Model
     */
    public function testFilterByCustomerId(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->filterByCustomerId(1));
    }

    /**
     * @group Model
     */
    public function testFilterByCustomerIds(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->filterByCustomerIds([1]));
    }
}
