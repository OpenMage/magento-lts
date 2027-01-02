<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Customer\Edit\Tab\Wishlist\Grid\Renderer;

use Generator;

trait DaysTrait
{
    public static function provideRenderData(): Generator
    {
        yield 'no date' => ['', null];
        yield 'empty date' => ['', ''];
        yield 'added today' => ['0', 0];
        yield 'added yesterday' => ['1', 1];
        yield 'added 30 days ago' => ['30', 30];
        yield 'added 905 days ago' => ['905', 905];
    }
}
