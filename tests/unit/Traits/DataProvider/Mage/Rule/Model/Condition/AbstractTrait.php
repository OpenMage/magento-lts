<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Rule\Model\Condition;

use Generator;

trait AbstractTrait
{
    /**
     * Validated value as read from an object, rule value as saved from the admin form
     */
    public static function provideValidateAttributeNumericEqualityData(): Generator
    {
        yield 'int vs string' => [true, 2, '2'];
        yield 'float vs string' => [true, 2.0, '2'];
        yield 'decimal from database vs string' => [true, '2.0000', '2'];
        yield 'subtotal float vs string' => [true, 100.0, '100'];
        yield 'same string' => [true, '2', '2'];
        yield 'different int' => [false, 3, '2'];
        yield 'different float' => [false, 2.5, '2'];
    }
}
