<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Api2\Model\Acl;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Api2_Helper_Data;
use Mage_Api2_Model_Acl_Filter as Subject;
use Mage_Api2_Model_Resource;
use Mage_Catalog_Model_Api2_Product;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Api2\Model\Acl\FilterTrait;

/**
 * A stored REST attribute rule only allows attributes that the REST Attributes page offers the user type
 */
final class FilterTest extends OpenMageTest
{
    use FilterTrait;

    private const HELPER_KEY = '_helper/api2/data';

    private mixed $previousHelper = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousHelper = Mage::registry(self::HELPER_KEY);
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::HELPER_KEY);
        if ($this->previousHelper !== null) {
            Mage::register(self::HELPER_KEY, $this->previousHelper);
        }

        parent::tearDown();
    }

    /**
     * @param string[] $stored   attribute codes of the stored rule
     * @param string[] $expected
     */
    #[Group('Model')]
    #[DataProvider('provideGetAllowedAttributesData')]
    public function testGetAllowedAttributes(bool $allAllowed, array $stored, array $expected): void
    {
        $helper = $this->createPartialMock(Mage_Api2_Helper_Data::class, ['isAllAttributesAllowed', 'getAllowedAttributes']);
        $helper->method('isAllAttributesAllowed')->willReturn($allAllowed);
        $helper->method('getAllowedAttributes')->willReturn($stored);
        Mage::unregister(self::HELPER_KEY);
        Mage::register(self::HELPER_KEY, $helper);

        $resource = $this->createPartialMock(Mage_Catalog_Model_Api2_Product::class, ['getAvailableAttributes', 'getForcedAttributes']);
        $resource->method('getAvailableAttributes')->willReturn(['entity_id' => 'Product ID', 'name' => 'Name', 'sku' => 'SKU']);
        $resource->method('getForcedAttributes')->willReturn(['entity_id']);
        $resource->setUserType('guest');
        $resource->setResourceType('product');

        $subject = new Subject($resource);

        self::assertSame($expected, $subject->getAllowedAttributes(Mage_Api2_Model_Resource::OPERATION_ATTRIBUTE_READ));
    }

    /**
     * @return Generator<string, array{bool, string[], string[]}>
     */
    public static function provideGetAllowedAttributesData(): Generator
    {
        yield 'all attributes' => [true, [], ['entity_id', 'name', 'sku']];
        yield 'stored rule' => [false, ['sku', 'name'], ['sku', 'name', 'entity_id']];
        yield 'stored rule with attributes not offered' => [false, ['name', 'cost', 'sku', 'special_cost'], ['name', 'sku', 'entity_id']];
        yield 'stored rule with only attributes not offered' => [false, ['cost'], ['entity_id']];
        yield 'empty rule' => [false, [], ['entity_id']];
    }
}
