<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Entity\Collection;

use Generator;
use Zend_Db_Expr;

trait AbstractTrait
{
    /** @return Generator<string, array{string, string|Zend_Db_Expr, string}, mixed, void> */
    public static function provideAddFieldOrderData(): Generator
    {
        $storeOrDefault = 'IF(at_name.value_id > 0, at_name.value, at_name_default.value)';

        yield 'store or default value, descending' => [
            'ORDER BY ' . $storeOrDefault . ' DESC',
            new Zend_Db_Expr($storeOrDefault),
            'desc',
        ];
        yield 'store or default value, ascending' => [
            'ORDER BY ' . $storeOrDefault . ' ASC',
            new Zend_Db_Expr($storeOrDefault),
            'ASC',
        ];
        yield 'store or default value, direction that is not ASC or DESC' => [
            'ORDER BY ' . $storeOrDefault . ' ASC',
            new Zend_Db_Expr($storeOrDefault),
            'desc, (SELECT 1)',
        ];
        yield 'column' => [
            'ORDER BY `e`.`sku` DESC',
            'e.sku',
            'DESC',
        ];
    }

    /** @return list<array{mixed}> */
    public static function provideAttributeValues(): array
    {
        return [[null], [0], ['0'], [''], [false], ['12.50'], ['Example']];
    }
}
