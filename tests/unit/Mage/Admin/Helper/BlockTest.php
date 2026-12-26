<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Admin\Helper;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Admin_Helper_Block as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class BlockTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('admin/block');
    }

    #[Group('Helper')]
    public function testIsTypeAllowed(): void
    {
        self::assertFalse(self::$subject->isTypeAllowed('some-type'));
    }

    #[Group('Helper')]
    public function testGetDisallowedBlockNames(): void
    {
        self::assertIsArray(self::$subject->getDisallowedBlockNames());
        self::assertSame(['install/end'], self::$subject->getDisallowedBlockNames());
    }
}
