<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Block\Adminhtml\Catalog\Product\Edit\Tab\Downloadable;

use Mage_Catalog_Model_Product;
use Mage_Downloadable_Block_Adminhtml_Catalog_Product_Edit_Tab_Downloadable_Links as Links;
use Mage_Downloadable_Block_Adminhtml_Catalog_Product_Edit_Tab_Downloadable_Samples as Samples;
use Mage_Downloadable_Model_Link;
use Mage_Downloadable_Model_Product_Type;
use Mage_Downloadable_Model_Sample;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Object;

/**
 * The link and sample rows of the product editor are inserted into a Prototype template, which does not
 * escape, so every string value must be HTML-escaped by the block and the numbers must be integers.
 */
final class RowDataEscapingTest extends OpenMageTest
{
    private const PAYLOAD = 'x" onfocus="alert(1)" autofocus="<b>';

    private const ESCAPED = 'x&quot; onfocus=&quot;alert(1)&quot; autofocus=&quot;&lt;b&gt;';

    public function testLinkDataIsEscaped(): void
    {
        $link = new Mage_Downloadable_Model_Link();
        $link->setData([
            'link_id' => '7',
            'title' => self::PAYLOAD,
            'price' => '1.5',
            'number_of_downloads' => '3' . self::PAYLOAD,
            'is_shareable' => '1' . self::PAYLOAD,
            'link_url' => 'http://example.com/' . self::PAYLOAD,
            'link_type' => 'url' . self::PAYLOAD,
            'sample_url' => self::PAYLOAD,
            'sample_type' => 'url' . self::PAYLOAD,
            'sort_order' => '2' . self::PAYLOAD,
        ]);

        // stored HTML-encoded by the save; escapeHtml() does not encode it twice, so it shows as before
        $encoded = new Mage_Downloadable_Model_Link();
        $encoded->setData(['link_id' => '8', 'link_url' => 'http://example.com/?a=1&amp;b=2']);

        $subject = $this->createPartialMock(Links::class, ['getProduct']);
        $subject->method('getProduct')->willReturn($this->mockProduct(['getLinks' => [7 => $link, 8 => $encoded]]));

        $rows = $subject->getLinkData();
        self::assertCount(2, $rows);
        self::assertSame('http://example.com/?a=1&amp;b=2', $rows[1]->getDataByKey('link_url'));
        $row = $rows[0]->getData();

        self::assertSame('7', $row['link_id']);
        self::assertSame(self::ESCAPED, $row['title']);
        self::assertSame('3', $row['number_of_downloads']);
        self::assertSame('1', $row['is_shareable']);
        self::assertSame('http://example.com/' . self::ESCAPED, $row['link_url']);
        self::assertSame('url' . self::ESCAPED, $row['link_type']);
        self::assertSame(self::ESCAPED, $row['sample_url']);
        self::assertSame('url' . self::ESCAPED, $row['sample_type']);
        self::assertSame('2', $row['sort_order']);
        $this->assertNoMarkup($rows[0]);
    }

    public function testSampleDataIsEscaped(): void
    {
        $sample = new Mage_Downloadable_Model_Sample();
        $sample->setData([
            'sample_id' => '4',
            'title' => self::PAYLOAD,
            'sample_url' => 'http://example.com/' . self::PAYLOAD,
            'sample_type' => 'url' . self::PAYLOAD,
            'sort_order' => '5' . self::PAYLOAD,
        ]);

        $subject = $this->createPartialMock(Samples::class, ['getProduct']);
        $subject->method('getProduct')->willReturn($this->mockProduct(['getSamples' => [$sample]]));

        $rows = $subject->getSampleData();
        self::assertCount(1, $rows);
        $row = $rows[0]->getData();

        self::assertSame('4', $row['sample_id']);
        self::assertSame(self::ESCAPED, $row['title']);
        self::assertSame('http://example.com/' . self::ESCAPED, $row['sample_url']);
        self::assertSame('url' . self::ESCAPED, $row['sample_type']);
        self::assertSame('5', $row['sort_order']);
        $this->assertNoMarkup($rows[0]);
    }

    /**
     * @param array<string, array<mixed>> $typeMethods
     */
    private function mockProduct(array $typeMethods): Mage_Catalog_Model_Product
    {
        $type = $this->createPartialMock(Mage_Downloadable_Model_Product_Type::class, array_keys($typeMethods));
        foreach ($typeMethods as $method => $value) {
            $type->method($method)->willReturn($value);
        }

        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getTypeInstance', 'getStoreId']);
        $product->method('getTypeInstance')->willReturn($type);
        $product->method('getStoreId')->willReturn(0);

        return $product;
    }

    private function assertNoMarkup(Varien_Object $row): void
    {
        foreach ($row->getData() as $key => $value) {
            if (is_string($value)) {
                self::assertDoesNotMatchRegularExpression('/[<>"]/', $value, $key);
            }
        }
    }
}
