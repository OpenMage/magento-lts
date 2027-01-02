<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Core_Helper_Hint as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class HintTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('core/hint');
    }

    #[Group('Helper')]
    public function testGetAvailableHints(): void
    {
        self::assertSame([], self::$subject->getAvailableHints());
    }

    #[Group('Helper')]
    public function testGetHintByCode(): void
    {
        self::assertNull(self::$subject->getHintByCode('test'));
    }
}
