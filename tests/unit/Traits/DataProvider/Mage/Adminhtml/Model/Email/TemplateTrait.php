<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\Email;

use Generator;

trait TemplateTrait
{
    /**
     * @return Generator<string, array{mixed, list<array{path: string}>}>
     */
    public static function provideSystemConfigPathsWhereUsedAsDefaultData(): Generator
    {
        yield 'order template' => ['sales_email_order_template', [['path' => 'sales_email/order/template']]];
        yield 'account template' => [
            'customer_create_account_email_template',
            [['path' => 'customer/create_account/email_template']],
        ];
        yield 'no code' => [null, []];
        yield 'empty code' => ['', []];
        yield 'unknown code' => ['not_a_default_template', []];
        yield 'always-true predicate' => ['x" or "1"="1', []];
        yield 'union with another path' => ['x"] | /config/global/* | /config/default/*/*[*="x', []];
        yield 'prefix test' => ['x" or starts-with(., "sales") or "1"="2', []];
    }

    /**
     * @return Generator<string, array{mixed, bool}>
     */
    public static function provideIsDefaultTemplateCodeData(): Generator
    {
        yield 'order template' => ['sales_email_order_template', true];
        yield 'null' => [null, false];
        yield 'empty' => ['', false];
        yield 'unknown' => ['not_a_default_template', false];
        yield 'array' => [['sales_email_order_template'], false];
        yield 'injection' => ['sales_email_order_template" or "1"="1', false];
        yield 'trailing space' => ['sales_email_order_template ', false];
    }
}
