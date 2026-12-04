<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Model\Entity\Collection;

use Mage;
use Mage_Catalog_Model_Resource_Product_Collection;
use Mage_Customer_Model_Resource_Customer_Collection;
use Mage_Eav_Model_Entity_Attribute;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Entity\Collection\AbstractTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use ReflectionProperty;
use Varien_Db_Adapter_Pdo_Mysql;
use Varien_Db_Select;
use Zend_Db_Expr;
use Zend_Db_Select;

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

    public function testSortByCustomerNameExpression(): void
    {
        $subject = $this->createCustomerCollection()->addNameToSelect();
        $subject->setOrder('name', 'asc');
        (new ReflectionMethod($subject, '_renderOrders'))->invoke($subject);

        $select = $subject->getSelect();
        $name = $select->getPart(Zend_Db_Select::COLUMNS)[1][1];
        self::assertInstanceOf(Zend_Db_Expr::class, $select->getPart(Zend_Db_Select::ORDER)[0]);
        self::assertStringEndsWith('ORDER BY ' . $name . ' ASC', (string) $select);
    }

    public function testGroupByCustomerNameExpression(): void
    {
        $subject = $this->createCustomerCollection()->addNameToSelect();
        $subject->groupByAttribute('name');

        $select = $subject->getSelect();
        $name = $select->getPart(Zend_Db_Select::COLUMNS)[1][1];
        self::assertStringEndsWith('GROUP BY ' . $name, (string) $select);
    }

    public function testSortAndGroupByColumnAlias(): void
    {
        $subject = $this->createCustomerCollection();
        $subject->addExpressionAttributeToSelect('customer_email', '{{email}}', 'email')
            ->groupByAttribute('customer_email')
            ->addAttributeToSort('customer_email', 'DESC');

        self::assertStringEndsWith('GROUP BY `e`.`email` ORDER BY `e`.`email` DESC', (string) $subject->getSelect());
    }

    /**
     * Aggregated reports load rows without an entity ID; they must not use null as an array offset
     * (deprecated in PHP 8.5) and keep the '' key PHP used to coerce null to
     */
    public function testLoadEntitiesWithoutEntityIdRaisesNoDeprecation(): void
    {
        $subject = Mage::getResourceModel('customer/customer_collection');
        self::assertInstanceOf(Mage_Customer_Model_Resource_Customer_Collection::class, $subject);
        $subject->getSelect()
            ->reset(Zend_Db_Select::COLUMNS)
            ->columns(['customers' => new Zend_Db_Expr('COUNT(*)')]);

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $subject->_loadEntities();
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertGreaterThan(0, count($subject->getItems()));
        self::assertSame([''], array_keys((new ReflectionProperty($subject, '_itemsById'))->getValue($subject)));
    }

    private function createCustomerCollection(): Mage_Customer_Model_Resource_Customer_Collection
    {
        $adapter = new Varien_Db_Adapter_Pdo_Mysql(['dbname' => 'test', 'username' => 'test', 'password' => '']);
        $select = new Varien_Db_Select($adapter);
        $select->from(['e' => 'customer_entity']);

        $attribute = new Mage_Eav_Model_Entity_Attribute();
        $attribute->setBackendType('static');

        $subject = $this->createPartialMock(
            Mage_Customer_Model_Resource_Customer_Collection::class,
            ['getAttribute', 'getConnection', 'getSelect'],
        );
        $subject->method('getAttribute')->willReturn($attribute);
        $subject->method('getConnection')->willReturn($adapter);
        $subject->method('getSelect')->willReturn($select);

        return $subject;
    }
}
