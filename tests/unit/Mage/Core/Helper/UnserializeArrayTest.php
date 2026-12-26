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
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Exception;
use Mage;
use Mage_Core_Helper_UnserializeArray as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Helper\UnserializeArray as UnserializeArrayDataProvider;

final class UnserializeArrayTest extends OpenMageTest
{
    use UnserializeArrayDataProvider;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('core/unserializeArray');
    }

    #[Group('Helper')]
    #[DataProvider('provideUnserialize')]
    public function testUnserialize(array|string $expectedTesult, ?string $string): void
    {
        try {
            self::assertSame($expectedTesult, self::$subject->unserialize($string));
        } catch (Exception $exception) {
            self::assertSame($expectedTesult, $exception->getMessage());
        }
    }
}
