<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Uploader\Helper;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Uploader_Helper_Data as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class DataTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('uploader/data');
    }

    #[Group('Helper')]
    public function testIsModuleEnabled(): void
    {
        self::assertIsBool(self::$subject->isModuleEnabled());
    }
}
