<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Helper\Product;

use PHPUnit\Framework\Attributes\Group;
use ArrayIterator;
use Mage_Catalog_Helper_Product_Compare as Subject;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Visibility;
use Mage_Catalog_Model_Resource_Product_Compare_Item_Collection;
use Mage_Catalog_Model_Session;
use Mage_Core_Model_Session;
use Mage_Customer_Model_Session;
use Mage_Log_Helper_Data;
use Mage_Log_Model_Visitor;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Helper\Product\CompareTrait;

final class CompareTest extends OpenMageTest
{
    use CompareTrait;

    private const FORM_KEY = 'TestFormKey123';

    /**
     * The "Remove This Item" URL carries the session form key, which the compare controller requires
     */
    #[Group('Helper')]
    public function testGetRemoveUrlCarriesFormKey(): void
    {
        $product = $this->createProduct(42);

        $result = $this->createSubject()->getRemoveUrl($product);

        self::assertStringContainsString('/catalog/product_compare/remove/', $result);
        self::assertStringContainsString('/product/42/', $result);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $result);
    }

    /**
     * The "Clear All" URL carries the session form key, which the compare controller requires
     */
    #[Group('Helper')]
    public function testGetClearListUrlCarriesFormKey(): void
    {
        $result = $this->createSubject()->getClearListUrl();

        self::assertStringContainsString('/catalog/product_compare/clear/', $result);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $result);
    }

    /**
     * The comparison list URL lists the compared products and carries the session form key, which the compare
     * controller requires to add them
     */
    #[Group('Helper')]
    public function testGetListUrlCarriesFormKey(): void
    {
        $first = $this->createProduct(3);
        $second = $this->createProduct(4);
        $items = $this->createMock(Mage_Catalog_Model_Resource_Product_Compare_Item_Collection::class);
        $items->method('getIterator')->willReturn(new ArrayIterator([$first, $second]));

        $subject = $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$this->createDependencies()])
            ->onlyMethods(['getItemCollection'])
            ->getMock();
        $subject->method('getItemCollection')->willReturn($items);

        $result = $subject->getListUrl();

        self::assertStringContainsString('/catalog/product_compare/index/', $result);
        self::assertStringContainsString('/items/3,4/', $result);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $result);
    }

    private function createSubject(): Subject
    {
        return new Subject($this->createDependencies());
    }

    /**
     * @return array<string, object>
     */
    private function createDependencies(): array
    {
        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);

        return [
            'core_session'       => $coreSession,
            'catalog_session'    => self::createStub(Mage_Catalog_Model_Session::class),
            'customer_session'   => self::createStub(Mage_Customer_Model_Session::class),
            'log_condition'      => self::createStub(Mage_Log_Helper_Data::class),
            'log_visitor'        => self::createStub(Mage_Log_Model_Visitor::class),
            'product_visibility' => self::createStub(Mage_Catalog_Model_Product_Visibility::class),
        ];
    }

    private function createProduct(int $id): Mage_Catalog_Model_Product
    {
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId']);
        $product->method('getId')->willReturn($id);

        return $product;
    }
}
