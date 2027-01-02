<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Customer\Edit\Tab\Wishlist\Grid\Renderer;

use PHPUnit\Framework\Attributes\Group;
use Carbon\Carbon;
use Mage;
use Mage_Adminhtml_Block_Widget_Grid_Column;
use Mage_Adminhtml_Block_Customer_Edit_Tab_Wishlist_Grid_Renderer_Days as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Customer\Edit\Tab\Wishlist\Grid\Renderer\DaysTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Varien_Object;

final class DaysTest extends OpenMageTest
{
    use DaysTrait;

    #[DataProvider('provideRenderData')]
    #[Group('Block')]
    public function testRender(string $expected, null|int|string $daysAgo): void
    {
        $addedAt = $daysAgo;
        if (is_int($daysAgo)) {
            $offset = (int) Mage::getSingleton('core/date')->getGmtOffset();
            $addedAt = Carbon::parse(Mage::getSingleton('core/date')->date(), 'UTC')
                ->subDays($daysAgo)
                ->subSeconds($offset)
                ->format('Y-m-d H:i:s');
        }

        $subject = new Subject();
        $subject->setColumn((new Mage_Adminhtml_Block_Widget_Grid_Column())->setIndex('added_at'));

        self::assertSame($expected, $subject->render(new Varien_Object(['added_at' => $addedAt])));
    }
}
