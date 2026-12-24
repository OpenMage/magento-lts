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
 * Mage_Downloadable_Model_Product_Type::save() copied every key of a posted link or sample row onto the model,
 * so a row could set columns the form does not post, such as a link's top-level sample_url, which the product
 * editor then printed. Only the fields of the downloadable_product_save_* fieldsets are copied now, and the
 * URLs of URL rows must be http or https URLs.
 */
final class TypeSaveRowsTest extends OpenMageTest
{
    private const PRODUCT_ID = 5;

    private const PAYLOAD = '" onfocus="alert(1)" autofocus="';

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
        $property->setValue(Mage::getConfig(), $cache);
        TypeSaveLinkStub::$saved = [];
        TypeSaveSampleStub::$saved = [];
    }

    protected function tearDown(): void
    {
        $this->getClassNameCacheProperty()->setValue(Mage::getConfig(), $this->classNameCache);
        TypeSaveLinkStub::$saved = [];
        TypeSaveSampleStub::$saved = [];
        parent::tearDown();
    }

    /**
     * Also covers rows whose URL is not checked (deleted rows, file rows) and a field that an extension adds to
     * the fieldset in its config.xml.
     */
    public function testLinkRowKeepsOnlyFormFields(): void
    {
        $path = 'global/fieldsets/downloadable_product_save_link/custom_column/to_link';
        $config = Mage::getConfig();
        self::assertNotNull($config);
        $config->setNode($path, '*');
        try {
            $this->save(['link' => [
                [
                    'is_delete' => '',
                    'link_id' => '0',
                    'title' => 'Manual',
                    'price' => '2.00',
                    'number_of_downloads' => '3',
                    'is_shareable' => '2',
                    'type' => 'url',
                    'link_url' => 'https://example.com/manual.pdf',
                    'sort_order' => '1',
                    'sample' => ['type' => 'url', 'url' => 'https://example.com/sample.pdf', 'file' => '[]'],
                    'custom_column' => 'kept',
                    // not posted by the form
                    'sample_url' => self::PAYLOAD,
                    'sample_type' => 'url',
                    'sample_file' => '/x/y.pdf',
                    'link_file' => '/x/z.pdf',
                    'link_type' => 'file',
                    'product_id' => '99',
                    'store_id' => '3',
                ],
                ['is_delete' => '1', 'link_id' => '', 'type' => 'url', 'link_url' => 'javascript:alert(1)'],
                ['is_delete' => '', 'title' => 'File', 'type' => 'file', 'file' => '[]', 'link_url' => 'not a url'],
            ]]);
        } finally {
            $config->setNode($path, '');
        }

        self::assertCount(2, TypeSaveLinkStub::$saved);
        $saved = TypeSaveLinkStub::$saved[0];
        self::assertSame('https://example.com/sample.pdf', $saved['sample_url']);
        self::assertSame('url', $saved['sample_type']);
        self::assertSame('url', $saved['link_type']);
        self::assertSame(self::PRODUCT_ID, $saved['product_id']);
        self::assertSame(0, $saved['store_id']);
        self::assertSame('Manual', $saved['title']);
        self::assertSame('https://example.com/manual.pdf', $saved['link_url']);
        self::assertSame('kept', $saved['custom_column']);
        self::assertArrayNotHasKey('link_file', $saved);
        self::assertArrayNotHasKey('sample_file', $saved);
        self::assertArrayNotHasKey('link_id', $saved);
        self::assertSame('file', TypeSaveLinkStub::$saved[1]['link_type']);
    }

    public function testLinkRowWithoutSampleDoesNotTakeTopLevelSampleUrl(): void
    {
        $this->save(['link' => [[
            'is_delete' => '',
            'link_id' => '',
            'title' => 'Manual',
            'type' => 'url',
            'link_url' => 'https://example.com/manual.pdf',
            'sample_url' => self::PAYLOAD,
        ]]]);

        self::assertCount(1, TypeSaveLinkStub::$saved);
        self::assertArrayNotHasKey('sample_url', TypeSaveLinkStub::$saved[0]);
        self::assertArrayNotHasKey('sample_type', TypeSaveLinkStub::$saved[0]);
    }

    public function testSampleRowKeepsOnlyFormFields(): void
    {
        $this->save(['sample' => [[
            'is_delete' => '',
            'sample_id' => '0',
            'title' => 'Preview',
            'type' => 'url',
            'sample_url' => 'https://example.com/preview.pdf?a=1&b=2',
            'sort_order' => '1',
            'sample_file' => '/x/y.pdf',
            'sample_type' => 'file',
            'product_id' => '99',
        ]]]);

        self::assertCount(1, TypeSaveSampleStub::$saved);
        $saved = TypeSaveSampleStub::$saved[0];
        self::assertSame('https://example.com/preview.pdf?a=1&amp;b=2', $saved['sample_url']);
        self::assertSame('url', $saved['sample_type']);
        self::assertSame(self::PRODUCT_ID, $saved['product_id']);
        self::assertArrayNotHasKey('sample_file', $saved);
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('provideInvalidUrls')]
    public function testInvalidUrlIsRefusedBeforeAnythingIsSaved(array $data): void
    {
        $data['sample'][] = [
            'is_delete' => '',
            'title' => 'Saved first if nothing were checked',
            'type' => 'url',
            'sample_url' => 'https://example.com/ok.pdf',
        ];

        try {
            $this->save($data);
            self::fail('The invalid URL was accepted.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertStringContainsString('valid http or https URL', $mageCoreException->getMessage());
        }

        self::assertSame([], TypeSaveLinkStub::$saved);
        self::assertSame([], TypeSaveSampleStub::$saved);
    }

    public static function provideInvalidUrls(): Generator
    {
        $link = ['is_delete' => '', 'title' => 'Manual', 'type' => 'url', 'link_url' => 'https://example.com/a.pdf'];

        yield 'link URL with a javascript scheme' => [['link' => [['link_url' => 'javascript:alert(1)'] + $link]]];
        yield 'link URL with a file scheme' => [['link' => [['link_url' => 'file:///etc/passwd'] + $link]]];
        yield 'link URL with markup' => [['link' => [['link_url' => 'https://example.com/' . self::PAYLOAD] + $link]]];
        yield 'empty link URL' => [['link' => [['link_url' => ''] + $link]]];
        yield 'link sample URL' => [['link' => [['sample' => ['type' => 'url', 'url' => 'javascript:alert(1)']] + $link]]];
        yield 'sample URL' => [['sample' => [[
            'is_delete' => '',
            'title' => 'Preview',
            'type' => 'url',
            'sample_url' => 'ftp://example.com/a.pdf',
        ]]]];
    }

    /**
     * A URL whose host downloads refuse is refused on save with the reason, instead of failing every download
     *
     * @param array<string, mixed> $data
     */
    #[DataProvider('provideRefusedHostForms')]
    public function testHostInAFormDownloadsRefuseIsRefusedOnSave(array $data): void
    {
        try {
            $this->save($data);
            self::fail('The URL was accepted.');
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertStringContainsString('punycode (xn--) form', $mageCoreException->getMessage());
        }

        self::assertSame([], TypeSaveLinkStub::$saved);
        self::assertSame([], TypeSaveSampleStub::$saved);
    }

    public static function provideRefusedHostForms(): Generator
    {
        $link = ['is_delete' => '', 'title' => 'Manual', 'type' => 'url', 'link_url' => 'https://example.com/a.pdf'];

        yield 'link URL with a decimal IPv4 host' => [['link' => [['link_url' => 'http://2130706433/a.pdf'] + $link]]];
        yield 'link URL with a hexadecimal IPv4 host' => [['link' => [['link_url' => 'http://0x5db8d822/a.pdf'] + $link]]];
        yield 'link sample URL with an internationalized host' => [['link' => [
            ['sample' => ['type' => 'url', 'url' => "https://b\u{FC}cher.example/a.pdf"]] + $link,
        ]]];
        yield 'sample URL with an internationalized host' => [['sample' => [[
            'is_delete' => '',
            'title' => 'Preview',
            'type' => 'url',
            'sample_url' => "https://b\u{FC}cher.example/a.pdf",
        ]]]];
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
        $product->setData([
            'store_id' => 0,
            'downloadable_data' => $data,
        ]);

        (new Subject())->save($product);
    }

    private function getClassNameCacheProperty(): ReflectionProperty
    {
        return new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache');
    }
}
