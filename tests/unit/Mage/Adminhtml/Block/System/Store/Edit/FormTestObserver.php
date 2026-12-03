<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\System\Store\Edit;

/**
 * Records whether the deprecated store edit form event reached its observer
 */
final class FormTestObserver
{
    public static bool $called = false;

    public function prepareForm(): void
    {
        self::$called = true;
    }
}
