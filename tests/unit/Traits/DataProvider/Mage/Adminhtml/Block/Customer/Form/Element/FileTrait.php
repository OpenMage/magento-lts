<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Customer\Form\Element;

use Generator;

trait FileTrait
{
    public static function providePreviewUrlParams(): Generator
    {
        yield 'customer attribute' => [[], 'customer'];
        yield 'customer address attribute' => [['entity' => 'customer_address'], 'customer_address'];
        yield 'no attribute' => [[], null];
    }
}
