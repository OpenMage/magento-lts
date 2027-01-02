<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Category\Attribute\Backend;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Catalog_Model_Category_Attribute_Backend_Sortby as Subject;
use Mage_Catalog_Model_Resource_Category;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use Mage_Core_Exception;
use Mage_Core_Model_App;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Category\Attribute\Backend\SortbyTrait;
use Varien_Object;

/**
 * A store-view Default Product Listing Sort By with "Use Default Value" (false) on Available
 * is checked against the default-scope Available list.
 */
final class SortbyTest extends OpenMageTest
{
    use SortbyTrait;

    private const CATEGORY_ID = 10;

    #[Group('Model')]
    public function testDefaultInInheritedAvailableIsValid(): void
    {
        self::assertTrue($this->subject('name,price')->validate($this->category()));
    }

    #[Group('Model')]
    public function testDefaultOutsideInheritedAvailableIsRejected(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Default Product Listing Sort by does not exist in Available Product Listing Sort By.');
        $this->subject('name')->validate($this->category());
    }

    /**
     * An empty default-scope list means "Use All Available Attributes".
     */
    #[Group('Model')]
    public function testDefaultWithInheritedUseAllIsValid(): void
    {
        self::assertTrue($this->subject('')->validate($this->category()));
    }

    private function subject(string $defaultScopeAvailable): Subject
    {
        $resource = $this->createMock(Mage_Catalog_Model_Resource_Category::class);
        $resource->expects(self::once())
            ->method('getAttributeRawValue')
            ->with(self::CATEGORY_ID, 'available_sort_by', Mage_Core_Model_App::ADMIN_STORE_ID)
            ->willReturn($defaultScopeAvailable);

        /** @var Mage_Catalog_Model_Resource_Eav_Attribute $attribute */
        $attribute = Mage::getModel('catalog/resource_eav_attribute');
        $attribute->setData(['attribute_code' => 'default_sort_by', 'backend_type' => 'varchar']);
        $attribute->setEntity($resource);

        /** @var Subject $subject */
        $subject = Mage::getModel('catalog/category_attribute_backend_sortby');
        $subject->setAttribute($attribute);

        return $subject;
    }

    private function category(): Varien_Object
    {
        return new Varien_Object([
            'id' => self::CATEGORY_ID,
            'store_id' => 1,
            'available_sort_by' => false,
            'default_sort_by' => 'price',
        ]);
    }
}
