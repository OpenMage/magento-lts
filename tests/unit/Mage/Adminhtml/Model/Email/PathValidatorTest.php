<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\Email;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Adminhtml_Model_Email_PathValidator as Subject;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\Email\PathValidatorTrait;

final class PathValidatorTest extends OpenMageTest
{
    use PathValidatorTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('adminhtml/email_pathValidator');
    }

    #[DataProvider('provideEncryptedConfigPaths')]
    #[Group('Model')]
    public function testEncryptedConfigPathsAreBlocked(string $path): void
    {
        self::assertTrue(self::$subject->isValid([$path]));
    }

    #[DataProvider('provideUnencryptedConfigPaths')]
    #[Group('Model')]
    public function testUnencryptedConfigPathsAreAllowed(string $path): void
    {
        self::assertFalse(self::$subject->isValid([$path]));
    }
}
