<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Block;

use PHPUnit\Framework\Attributes\Group;
use Mage_Wishlist_Block_Links as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class LinksTest extends OpenMageTest
{
    private static Subject $subject;

    protected function setUp(): void
    {
        parent::setUpBeforeClass();
        self::$subject = new Subject();
    }

    #[Group('Block')]
    public function testInitLinkProperties(): void
    {
        self::$subject->initLinkProperties();
        $this->expectNotToPerformAssertions();
    }

    #[IgnoreDeprecations]
    #[Group('Block')]
    public function testAddWishlistLink(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->addWishlistLink());
    }

    #[Group('Block')]
    public function testGetCacheTags(): void
    {
        self::assertEquals([0 => 'block_html'], self::$subject->getCacheTags());
    }
}
