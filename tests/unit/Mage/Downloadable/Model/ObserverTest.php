<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Model;

use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Config;
use Mage_Downloadable_Model_Link;
use Mage_Downloadable_Model_Observer as Subject;
use Mage_Downloadable_Model_Product_Type;
use Mage_Sales_Model_Order;
use Mage_Sales_Model_Order_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Downloadable\Model\ObserverTrait;
use ReflectionProperty;
use Varien_Event;
use Varien_Event_Observer;

final class ObserverTest extends OpenMageTest
{
    use ObserverTrait;

    /** @var array<mixed> */
    private array $classNameCache;

    protected function setUp(): void
    {
        parent::setUp();
        $property = $this->getClassNameCacheProperty();
        $this->classNameCache = $property->getValue(Mage::getConfig());
        $cache = $this->classNameCache;
        $cache['global/models']['downloadable']['link_purchased'] = ObserverLinkPurchasedStub::class;
        $cache['global/models']['downloadable']['link_purchased_item'] = ObserverLinkPurchasedItemStub::class;
        $property->setValue(Mage::getConfig(), $cache);
        ObserverLinkPurchasedItemStub::$saved = [];
    }

    protected function tearDown(): void
    {
        $this->getClassNameCacheProperty()->setValue(Mage::getConfig(), $this->classNameCache);
        ObserverLinkPurchasedItemStub::$saved = [];
        parent::tearDown();
    }

    /**
     * The link hash is the only secret in a shareable link's download URL. It used to be built from microtime()
     * and the purchase's sequential ids, so it could be guessed. The stubbed item save skips the model's own
     * hash assignment, so this checks the hash the observer sets itself.
     */
    public function testSaveDownloadableOrderItemGivesEachLinkARandomHash(): void
    {
        $links = [
            5 => (new Mage_Downloadable_Model_Link())->setData(['link_id' => 5, 'title' => 'Manual', 'number_of_downloads' => 3]),
            6 => (new Mage_Downloadable_Model_Link())->setData(['link_id' => 6, 'title' => 'Software', 'number_of_downloads' => 0]),
        ];
        $typeInstance = $this->createPartialMock(Mage_Downloadable_Model_Product_Type::class, ['getLinks']);
        $typeInstance->method('getLinks')->willReturn($links);

        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId', 'getTypeInstance']);
        $product->method('getId')->willReturn(9);
        $product->method('getTypeInstance')->willReturn($typeInstance);
        $product->setData([
            'type_id' => Mage_Downloadable_Model_Product_Type::TYPE_DOWNLOADABLE,
            'links_title' => 'Links',
        ]);

        $order = (new Mage_Sales_Model_Order())->setData(['entity_id' => 4, 'increment_id' => '100000004', 'store_id' => 1]);
        $orderItem = (new Mage_Sales_Model_Order_Item())->setData([
            'item_id' => 21,
            'product_id' => 9,
            'qty_ordered' => 2,
            'product_options' => serialize(['links' => [5, 6]]),
        ]);
        $orderItem->setOrder($order)->setProduct($product);

        (new Subject())->saveDownloadableOrderItem(
            new Varien_Event_Observer(['event' => new Varien_Event(['item' => $orderItem])]),
        );

        $saved = ObserverLinkPurchasedItemStub::$saved;
        self::assertCount(2, $saved);
        foreach ($saved as $item) {
            self::assertSame(ObserverLinkPurchasedStub::SAVED_ID, $item['purchased_id']);
            self::assertSame(21, $item['order_item_id']);
            self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $item['link_hash']);
        }

        self::assertNotSame($saved[0]['link_hash'], $saved[1]['link_hash']);
        self::assertEquals(6, $saved[0]['number_of_downloads_bought']);
    }

    private function getClassNameCacheProperty(): ReflectionProperty
    {
        return new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
    }
}
