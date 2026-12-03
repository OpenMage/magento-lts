<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Admin\Model;

use Generator;

trait VariableTrait
{
    public static function provideValidateAdminVariableData(): Generator
    {
        yield 'test passes' => [
            true,
            [
                'getVariableName' => 'test',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'test error empty' => [
            ['Variable Name is required field.'],
            [
                'getVariableName' => '',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'test error regex' => [
            ['Variable Name is incorrect.'],
            [
                'getVariableName' => '#invalid-name#',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'test error allowed' => [
            ['Is Allowed is required field.'],
            [
                'getVariableName' => 'test',
                'getIsAllowed' => '',
            ],
        ];
        yield 'test error encrypted path' => [
            ['This configuration path holds an encrypted value and cannot be allowed.'],
            [
                'getVariableName' => 'paypal/wpp/api_password',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'test error group of an encrypted path' => [
            ['This configuration path holds an encrypted value and cannot be allowed.'],
            [
                'getVariableName' => 'paypal/wpp',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'test error encrypted path with surrounding slashes' => [
            ['This configuration path holds an encrypted value and cannot be allowed.'],
            [
                'getVariableName' => '/paypal/wpp/api_password/',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'test passes encrypted path that is not allowed' => [
            true,
            [
                'getVariableName' => 'paypal/wpp/api_password',
                'getIsAllowed' => '0',
            ],
        ];
    }
}
