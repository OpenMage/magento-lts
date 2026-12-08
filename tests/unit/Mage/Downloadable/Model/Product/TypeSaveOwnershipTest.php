<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Model\Product;

use Generator;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Exception;
use Mage_Core_Model_Config;
use Mage_Core_Model_Store;
use Mage_Downloadable_Model_Product_Type as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

/**
 * Mage_Downloadable_Model_Product_Type::save() updated, and so moved to the product being saved, the link or
 * sample a posted link_id or sample_id named, and deleted rows by id, whichever product they belonged to. Ids
 * of another product's links and samples are now refused before anything is saved or deleted.
 */
final class TypeSaveOwnershipTest extends OpenMageTest
{
    private const PRODUCT_ID = 5;

    private const OTHER_PRODUCT_ID = 6;

    private const OWN_ID = 11;

    private const FOREIGN_ID = 20;

    /** @var array<mixed> */
    private array $classNameCache;

    protected function setUp(): void
    {
        parent::setUp();
        $property = $this->getClassNameCacheProperty();
        $this->classNameCache = $property->getValue(Mage::getConfig());
        $cache = $this->classNameCache;
        $cache['global/models']['downloadable']['link'] = TypeSaveLinkStub::class;
        $cache['global/models']['downloadable']['sample'] = TypeSaveSampleStub::class;
        $cache['global/models']['downloadable_resource']['link'] = TypeSaveLinkResourceStub::class;
        $cache['global/models']['downloadable_resource']['sample'] = TypeSaveSampleResourceStub::class;
        $property->setValue(Mage::getConfig(), $cache);
        $this->resetStubs();
    }

    protected function tearDown(): void
    {
        $this->getClassNameCacheProperty()->setValue(Mage::getConfig(), $this->classNameCache);
        $this->resetStubs();
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('provideForeignRows')]
    public function testForeignIdIsRefusedBeforeAnythingIsSaved(array $data, string $message): void
    {
        try {
            $this->save($data);
            self::fail('The id of another product was accepted.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame($message, $mageCoreException->getMessage());
        }

        self::assertSame([], TypeSaveLinkStub::$saved);
        self::assertSame([], TypeSaveSampleStub::$saved);
        self::assertSame([], TypeSaveLinkResourceStub::$deleted);
        self::assertSame([], TypeSaveSampleResourceStub::$deleted);
    }

    public static function provideForeignRows(): Generator
    {
        $newSample = ['is_delete' => '', 'title' => 'New', 'type' => 'url', 'sample_url' => 'https://example.com/a.pdf'];
        $link = ['is_delete' => '', 'title' => 'Moved', 'type' => 'url', 'link_url' => 'https://example.com/b.pdf'];
        $sample = ['is_delete' => '', 'title' => 'Moved', 'type' => 'url', 'sample_url' => 'https://example.com/c.pdf'];
        $linkMessage = sprintf('The downloadable link with ID "%d" belongs to another product.', self::FOREIGN_ID);
        $sampleMessage = sprintf('The downloadable sample with ID "%d" belongs to another product.', self::FOREIGN_ID);

        yield 'update of a link' => [
            ['sample' => [$newSample], 'link' => [['link_id' => (string) self::FOREIGN_ID] + $link]],
            $linkMessage,
        ];
        yield 'deletion of a link' => [
            ['sample' => [$newSample], 'link' => [['link_id' => (string) self::FOREIGN_ID, 'is_delete' => '1']]],
            $linkMessage,
        ];
        yield 'link id with trailing text, as MySQL reads it' => [
            ['link' => [['link_id' => self::FOREIGN_ID . 'x'] + $link]],
            $linkMessage,
        ];
        yield 'update of a sample' => [
            ['sample' => [['sample_id' => (string) self::FOREIGN_ID] + $sample]],
            $sampleMessage,
        ];
        yield 'deletion of a sample' => [
            ['sample' => [['sample_id' => (string) self::FOREIGN_ID, 'is_delete' => '1']]],
            $sampleMessage,
        ];
    }

    public function testNonScalarIdIsRefused(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Invalid downloadable link or sample ID.');

        $this->save(['link' => [['link_id' => [self::OWN_ID], 'is_delete' => '1']]]);
    }

    public function testOwnAndNewRowsAreSavedAndDeleted(): void
    {
        $this->save([
            'sample' => [
                ['sample_id' => (string) self::OWN_ID, 'is_delete' => '', 'title' => 'Own', 'type' => 'url', 'sample_url' => 'https://example.com/a.pdf'],
                ['sample_id' => (string) (self::OWN_ID + 1), 'is_delete' => '1'],
            ],
            'link' => [
                ['link_id' => (string) self::OWN_ID, 'is_delete' => '', 'title' => 'Own', 'type' => 'url', 'link_url' => 'https://example.com/b.pdf'],
                ['link_id' => '0', 'is_delete' => '', 'title' => 'New', 'type' => 'url', 'link_url' => 'https://example.com/c.pdf'],
                ['link_id' => (string) (self::OWN_ID + 1), 'is_delete' => '1'],
            ],
        ]);

        self::assertCount(1, TypeSaveSampleStub::$saved);
        self::assertSame(self::OWN_ID, TypeSaveSampleStub::$saved[0]['sample_id']);
        self::assertSame([[self::OWN_ID + 1]], TypeSaveSampleResourceStub::$deleted);
        self::assertCount(2, TypeSaveLinkStub::$saved);
        self::assertSame(self::OWN_ID, TypeSaveLinkStub::$saved[0]['link_id']);
        self::assertArrayNotHasKey('link_id', TypeSaveLinkStub::$saved[1]);
        self::assertSame([[self::OWN_ID + 1]], TypeSaveLinkResourceStub::$deleted);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function save(array $data): void
    {
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId', 'getStore', 'getWebsiteIds']);
        $product->method('getId')->willReturn(self::PRODUCT_ID);
        $product->method('getStore')->willReturn((new Mage_Core_Model_Store())->setData('website_id', 1));
        $product->method('getWebsiteIds')->willReturn([1]);
        $product->setData(['store_id' => 0, 'downloadable_data' => $data]);

        (new Subject())->save($product);
    }

    private function resetStubs(): void
    {
        Mage::unregister('_resource_singleton/downloadable/link');
        Mage::unregister('_resource_singleton/downloadable/sample');
        TypeSaveLinkStub::$saved = [];
        TypeSaveSampleStub::$saved = [];

        TypeSaveLinkResourceStub::$deleted = [];
        TypeSaveSampleResourceStub::$deleted = [];

        $owners = [
            self::OWN_ID => self::PRODUCT_ID,
            self::OWN_ID + 1 => self::PRODUCT_ID,
            self::FOREIGN_ID => self::OTHER_PRODUCT_ID,
        ];
        TypeSaveLinkResourceStub::$owners = $owners;
        TypeSaveSampleResourceStub::$owners = $owners;
    }

    private function getClassNameCacheProperty(): ReflectionProperty
    {
        return new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
    }
}
