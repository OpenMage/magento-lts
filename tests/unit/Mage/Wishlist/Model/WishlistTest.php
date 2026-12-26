<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Model;

use Mage;
use Mage_Wishlist_Model_Wishlist as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Wishlist\Model\WishlistTrait;

final class WishlistTest extends OpenMageTest
{
    use WishlistTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('wishlist/wishlist');
    }

    /**
     * @group Model
     */
    public function testGetName(): void
    {
        self::assertIsString(self::$subject->getName());
    }

    /**
     * @group Model
     */
    public function testGenerateSharingCode(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->generateSharingCode());
    }

    /**
     * @group Model
     */
    public function testLoadByCode(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->loadByCode('xxx'));
    }
}
