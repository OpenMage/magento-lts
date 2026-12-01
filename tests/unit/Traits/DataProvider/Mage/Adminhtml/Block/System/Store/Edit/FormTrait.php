<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\System\Store\Edit;

use Generator;

trait FormTrait
{
    public static function providePrepareFormData(): Generator
    {
        yield 'deprecated event not observed' => [false];
        yield 'deprecated event observed' => [true];
    }
}
