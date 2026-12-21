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
        yield 'no observer' => [null, false];
        yield 'disabled observer only' => ['disabled', false];
        yield 'enabled observer' => ['model', true];
    }
}
