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

trait BlockTrait
{
    public static function provideValidateAdminBlockData(): Generator
    {
        $errorIncorrectBlockName = 'Block Name is incorrect.';
        $errorDisallowedBlockName = 'Block Name is disallowed.';

        yield 'valid' => [
            true,
            [
                'getBlockName' => 'test/block',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'invalid' => [
            [$errorIncorrectBlockName],
            [
                'getBlockName' => 'Test_Block',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: blank blockname' => [
            [
                'Block Name is required field.',
                'Is Allowed is required field.',
            ],
            [
                'getBlockName' => '',
                'getIsAllowed' => '',
            ],
        ];
        yield 'errors: invalid char blockname' => [
            [$errorIncorrectBlockName],
            [
                'getBlockName' => '~',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: invalid blockname' => [
            [$errorIncorrectBlockName],
            [
                'getBlockName' => 'test',
                'getIsAllowed' => '0',
            ],
        ];
        yield 'errors: null blockname' => [
            [
                'Block Name is required field.',
            ],
            [
                'getBlockName' => null,
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: special chars in blockname' => [
            [$errorIncorrectBlockName],
            [
                'getBlockName' => '!@#$%^&*()',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: numeric blockname' => [
            [$errorIncorrectBlockName],
            [
                'getBlockName' => '12345',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: extra path segment' => [
            [$errorIncorrectBlockName],
            [
                'getBlockName' => 'install/end/x',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: trailing slash' => [
            [$errorIncorrectBlockName],
            [
                'getBlockName' => 'install/end/',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: disallowed blockname' => [
            [$errorDisallowedBlockName],
            [
                'getBlockName' => 'install/end',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: disallowed blockname, other case' => [
            [$errorDisallowedBlockName],
            [
                'getBlockName' => 'Install/End',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: block on the layout deny list' => [
            [$errorDisallowedBlockName],
            [
                'getBlockName' => 'rss/order_new',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'errors: admin block' => [
            [$errorDisallowedBlockName],
            [
                'getBlockName' => 'adminhtml/dashboard',
                'getIsAllowed' => '1',
            ],
        ];
        yield 'valid: mixed case blockname' => [
            true,
            [
                'getBlockName' => 'Test/Block',
                'getIsAllowed' => '1',
            ],
        ];
    }
}
