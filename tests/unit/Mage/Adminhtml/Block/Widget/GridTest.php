<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Widget;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage_Adminhtml_Block_Widget_Grid as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Widget\GridTrait;

final class GridTest extends OpenMageTest
{
    use GridTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = new Subject();
    }

    #[Group('Block')]
    #[DataProvider('provideAddColumnDefaultData')]
    public function testAddColumnDefaultData(array $expectedResult, array $column): void
    {
        self::assertSame($expectedResult, self::$subject->addColumnDefaultData($column));
    }

    /**
     * widget/grid.phtml and report/grid.phtml call getGridUrl() for every grid that does not override it
     */
    #[Group('Block')]
    public function testGetGridUrlRaisesNoDeprecation(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $url = self::$subject->getGridUrl();
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame(self::$subject->getAbsoluteGridUrl(), $url);
    }
}
