<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage;
use Mage_Core_Model_Locale as Subject;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\LocaleTrait;
use OpenMage\Tests\Unit\OpenMageTest;

final class LocaleTest extends OpenMageTest
{
    use LocaleTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('core/locale');
    }

    /**
     * @param float|int|string $value
     */
    #[Group('Model')]
    #[DataProvider('provideGetNumberData')]
    public function testGetNumber(?float $expectedResult, $value): void
    {
        self::assertSame($expectedResult, self::$subject->getNumber($value));
    }
}
