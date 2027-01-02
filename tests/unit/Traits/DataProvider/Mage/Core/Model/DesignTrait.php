<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model;

use Generator;

/**
 * @phpstan-type ValidateData array{
 *     "store_id"?: int|string,
 *     "design"?: string,
 *     "date_from"?: string,
 *     "date_to"?: string
 * }
 */
trait DesignTrait
{
    /**
     * @return Generator<string, list{?string, ValidateData}, void, void>
     */
    public static function provideValidateData(): Generator
    {
        $validData = [
            'store_id'  => '1',
            'design'    => 'rwd/default',
            'date_from' => '',
            'date_to'   => '',
        ];

        yield 'test passes without dates' => [
            null,
            $validData,
        ];
        yield 'test passes with store 0' => [
            null,
            ['store_id' => 0] + $validData,
        ];
        yield 'test error empty design' => [
            'Custom Design is required field.',
            ['design' => ''] + $validData,
        ];
        yield 'test error empty store' => [
            'Store is required field.',
            ['store_id' => ''] + $validData,
        ];
        yield 'test error no data' => [
            "Store is required field.\nCustom Design is required field.",
            [],
        ];
    }
}
