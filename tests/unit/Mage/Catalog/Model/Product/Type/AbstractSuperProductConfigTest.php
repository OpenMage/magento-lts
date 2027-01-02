<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Type;

use Generator;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Type;
use Mage_Catalog_Model_Product_Type_Abstract;
use Mage_Catalog_Model_Product_Type_Grouped;
use Mage_Catalog_Model_Product_Type_Simple;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Varien_Object;

/**
 * A product bought through a grouped product carries the parent in the buy request's super_product_config.
 * The stored product_type option must be the grouped type, never the posted value.
 */
#[Group('Mage_Catalog')]
final class AbstractSuperProductConfigTest extends OpenMageTest
{
    private const CHILD_ID = 910001;

    private const PARENT_ID = 910002;

    protected function tearDown(): void
    {
        Mage::unregister('used_super_product_' . self::PARENT_ID);
        parent::tearDown();
    }

    #[DataProvider('providePostedProductTypes')]
    public function testGroupedParentStoresTheGroupedType(string $postedType): void
    {
        $this->registerParent(Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE, [self::CHILD_ID]);
        $child = $this->createChild();
        $buyRequest = $this->createBuyRequest($postedType);

        $result = $child->getTypeInstance(true)->prepareForCartAdvanced(
            $buyRequest,
            $child,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame([$child], $result);
        $option = $child->getCustomOption('product_type');
        self::assertNotNull($option);
        self::assertSame(Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE, $option->getValue());
        self::assertSame(self::PARENT_ID, (int) $option->getProductId());
        self::assertSame(
            ['product_type' => Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE, 'product_id' => self::PARENT_ID],
            $buyRequest->getDataByKey('super_product_config'),
        );
        self::assertStringNotContainsString('<img', (string) $child->getCustomOption('info_buyRequest')?->getValue());
    }

    public static function providePostedProductTypes(): Generator
    {
        yield 'grouped' => [Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE];
        yield 'markup' => ['x"><img src=x onerror=alert(1)>'];
        yield 'another installed type' => ['bundle'];
    }

    /**
     * A type that extends the grouped type under its own code adds its products as "grouped" the first time
     * (Mage_Catalog_Model_Product_Type_Grouped::_prepareProduct()). Adding the product again from the stored buy
     * request (reorder, wishlist, cart reconfigure) must record the same type.
     */
    public function testGroupedSubclassRecordsTheSameTypeOnFirstAddAndReAdd(): void
    {
        $child = $this->createChild();
        $parent = $this->registerParent('custom_grouped', [self::CHILD_ID], [$child]);

        $firstAdd = $parent->getTypeInstance(true)->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'super_group' => [self::CHILD_ID => 1]]),
            $parent,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );
        self::assertSame([$child], $firstAdd);
        $firstType = $child->getCustomOption('product_type')?->getValue();
        $storedBuyRequest = (string) $child->getCustomOption('info_buyRequest')?->getValue();
        self::assertSame(Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE, $firstType);

        $reAddedChild = $this->createChild();
        $buyRequest = new Varien_Object(unserialize($storedBuyRequest, ['allowed_classes' => false]));
        $buyRequest->setData('qty', 1);

        $reAdd = $reAddedChild->getTypeInstance(true)->prepareForCartAdvanced(
            $buyRequest,
            $reAddedChild,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame([$reAddedChild], $reAdd);
        self::assertSame($firstType, $reAddedChild->getCustomOption('product_type')?->getValue());
        self::assertSame(
            ['product_type' => $firstType, 'product_id' => self::PARENT_ID],
            $buyRequest->getDataByKey('super_product_config'),
        );
    }

    public function testParentThatDoesNotContainTheProductIsIgnored(): void
    {
        $this->registerParent(Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE, [self::CHILD_ID + 100]);
        $child = $this->createChild();
        $buyRequest = $this->createBuyRequest('x"><img src=x onerror=alert(1)>');

        $result = $child->getTypeInstance(true)->prepareForCartAdvanced($buyRequest, $child);

        self::assertSame([$child], $result);
        self::assertNull($child->getCustomOption('product_type'));
        self::assertFalse($buyRequest->hasData('super_product_config'));
        self::assertStringNotContainsString('<img', (string) $child->getCustomOption('info_buyRequest')?->getValue());
    }

    /**
     * Only a grouped product lists associated products; a parent of another type used to end in a fatal error
     */
    public function testParentThatIsNotGroupedIsIgnored(): void
    {
        $this->registerParent(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE, null);
        $child = $this->createChild();
        $buyRequest = $this->createBuyRequest('x"><img src=x onerror=alert(1)>');

        $result = $child->getTypeInstance(true)->prepareForCartAdvanced($buyRequest, $child);

        self::assertSame([$child], $result);
        self::assertNull($child->getCustomOption('product_type'));
        self::assertFalse($buyRequest->hasData('super_product_config'));
    }

    /**
     * @param null|int[]                   $associatedIds      null for a parent whose type is not grouped
     * @param Mage_Catalog_Model_Product[] $associatedProducts
     */
    private function registerParent(
        string $typeId,
        ?array $associatedIds,
        array $associatedProducts = [],
    ): Mage_Catalog_Model_Product {
        $parent = new Mage_Catalog_Model_Product();
        $parent->setIdFieldName('entity_id');
        $parent->setId(self::PARENT_ID);
        $parent->setTypeId($typeId);

        if ($associatedIds === null) {
            $typeInstance = new Mage_Catalog_Model_Product_Type_Simple();
        } else {
            $typeInstance = $this->createPartialMock(
                Mage_Catalog_Model_Product_Type_Grouped::class,
                ['getAssociatedProductIds', 'getAssociatedProducts'],
            );
            $typeInstance->method('getAssociatedProductIds')->willReturn($associatedIds);
            $typeInstance->method('getAssociatedProducts')->willReturn($associatedProducts);
        }

        $parent->setTypeInstance($typeInstance, true);

        Mage::unregister('used_super_product_' . self::PARENT_ID);
        Mage::register('used_super_product_' . self::PARENT_ID, $parent);

        return $parent;
    }

    private function createChild(): Mage_Catalog_Model_Product
    {
        $child = new Mage_Catalog_Model_Product();
        $child->setIdFieldName('entity_id');
        $child->setId(self::CHILD_ID);
        $child->setTypeId(Mage_Catalog_Model_Product_Type::TYPE_SIMPLE);
        $child->setTypeInstance(new Mage_Catalog_Model_Product_Type_Simple(), true);

        return $child;
    }

    private function createBuyRequest(string $postedType): Varien_Object
    {
        return new Varien_Object([
            'qty' => 1,
            'super_product_config' => [
                'product_type' => $postedType,
                'product_id'   => (string) self::PARENT_ID,
            ],
        ]);
    }
}
