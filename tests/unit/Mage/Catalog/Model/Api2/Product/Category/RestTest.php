<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Api2\Product\Category;

use PHPUnit\Framework\Attributes\Group;
use Generator;
use Mage;
use Mage_Api2_Model_Resource;
use Mage_Catalog_Model_Api2_Product_Category_Rest as Subject;
use Mage_Catalog_Model_Api2_Product_Category_Rest_Customer_V1;
use Mage_Catalog_Model_Api2_Product_Category_Rest_Guest_V1;
use Mage_Catalog_Model_Api2_Product_Rest;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Resource_Category_Collection;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Api2\Product\Category\RestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use ReflectionProperty;

final class RestTest extends OpenMageTest
{
    use RestTrait;

    /**
     * Customers and guests get the product's categories that are active in the requested store view
     *
     * @param class-string<Subject> $subjectClass
     */
    #[DataProvider('provideSubjectClasses')]
    #[Group('Model')]
    public function testCategoryIdsUseStoreScope(string $subjectClass): void
    {
        $store = Mage::getModel('core/store');
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $store->setData(['store_id' => 3, 'code' => 'api2_test_store', 'website_id' => 1, 'is_active' => '1']);

        $collection = $this->createPartialMock(
            Mage_Catalog_Model_Resource_Category_Collection::class,
            ['addAttributeToFilter', 'getAllIds'],
        );
        $collection->expects(self::once())->method('addAttributeToFilter')->with('is_active', 1)->willReturnSelf();
        $collection->method('getAllIds')->willReturn(['7']);

        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getCategoryCollection']);
        $product->method('getCategoryCollection')->willReturn($collection);

        $subject = new $subjectClass();
        (new ReflectionProperty(Mage_Api2_Model_Resource::class, '_store'))->setValue($subject, $store);
        (new ReflectionProperty(Mage_Catalog_Model_Api2_Product_Rest::class, '_product'))->setValue($subject, $product);

        $result = (new ReflectionMethod(Subject::class, '_retrieveCollection'))->invoke($subject);

        self::assertSame([['category_id' => '7']], $result);
        self::assertSame(3, $collection->getStoreId());
    }

    public static function provideSubjectClasses(): Generator
    {
        yield 'guest' => [Mage_Catalog_Model_Api2_Product_Category_Rest_Guest_V1::class];
        yield 'customer' => [Mage_Catalog_Model_Api2_Product_Category_Rest_Customer_V1::class];
    }
}
