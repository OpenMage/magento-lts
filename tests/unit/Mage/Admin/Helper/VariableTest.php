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
use Mage_Admin_Helper_Variable as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class VariableTest extends OpenMageTest
{
    public static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('admin/variable');
    }

    #[Group('Helper')]
    public function testIsPathAllowed(): void
    {
        self::assertIsBool(self::$subject->isPathAllowed(''));
    }
}
