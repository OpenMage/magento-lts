<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Model\Entity\Collection;

use Mage_Catalog_Model_Resource_Product_Collection;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Entity\Collection\AbstractTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Varien_Db_Adapter_Pdo_Mysql;
use Varien_Db_Select;
use Zend_Db_Expr;

final class AbstractTest extends OpenMageTest
{
    use AbstractTrait;

    /**
     * Zend_Db_Select::order() refuses a string that looks like a function call, which is what the SQL expression
     * of a joined attribute became when the direction was appended to it
     *
     * @param non-empty-string $expectedOrderBy
     */
    #[DataProvider('provideAddFieldOrderData')]
    public function testAddFieldOrder(string $expectedOrderBy, string|Zend_Db_Expr $field, string $dir): void
    {
        // the adapter only quotes identifiers here, it never connects
        $select = new Varien_Db_Select(new Varien_Db_Adapter_Pdo_Mysql(['dbname' => 'test', 'username' => 'test', 'password' => '']));
        $select->from(['e' => 'catalog_product_entity']);

        $subject = $this->createPartialMock(Mage_Catalog_Model_Resource_Product_Collection::class, ['getSelect']);
        $subject->method('getSelect')->willReturn($select);

        self::assertSame($subject, (new ReflectionMethod($subject, '_addFieldOrder'))->invoke($subject, $field, $dir));
        self::assertStringEndsWith($expectedOrderBy, (string) $select);
    }
}
