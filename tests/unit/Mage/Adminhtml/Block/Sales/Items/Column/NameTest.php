<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Sales\Items\Column;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage_Adminhtml_Block_Sales_Items_Column_Name as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Sales\Items\Column\NameTrait;

final class NameTest extends OpenMageTest
{
    use NameTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = new Subject();
    }

    /**
     * @param array<string, string> $expectedResult
     */
    #[Group('Block')]
    #[DataProvider('provideGetFormattedOptionData')]
    public function testGetFormattedOption(array $expectedResult, string $value): void
    {
        self::assertSame($expectedResult, self::$subject->getFormattedOption($value));
    }
}
