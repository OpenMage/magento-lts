<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Catalog\Product;

use PHPUnit\Framework\Attributes\Group;
use Mage_Adminhtml_Block_Catalog_Product_Edit as Subject;
use Mage_Catalog_Model_Product;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Catalog\Product\EditTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class EditTest extends OpenMageTest
{
    use EditTrait;

    public static function provideHeaders(): iterable
    {
        yield 'existing product' => [
            5,
            'Shoe <b>',
            'Footwear & More',
            'Shoe &lt;b&gt; (Footwear &amp; More)',
        ];
        yield 'set name with markup' => [
            5,
            'Shoe',
            '<img src=x onerror=alert(document.domain)>',
            'Shoe (&lt;img src=x onerror=alert(document.domain)&gt;)',
        ];
        yield 'new product, set name with markup' => [
            null,
            '',
            '<svg onload=alert(1)>',
            'New Product (&lt;svg onload=alert(1)&gt;)',
        ];
        yield 'no set' => [5, 'Shoe', '', 'Shoe'];
    }

    #[DataProvider('provideHeaders')]
    #[Group('Block')]
    public function testGetHeaderEscapesProductAndSetName(?int $productId, string $productName, string $setName, string $expected): void
    {
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId', 'getName']);
        $product->method('getId')->willReturn($productId);
        $product->method('getName')->willReturn($productName);

        $subject = $this->createPartialMock(Subject::class, ['getProduct', 'getAttributeSetName']);
        $subject->method('getProduct')->willReturn($product);
        $subject->method('getAttributeSetName')->willReturn($setName);

        self::assertSame($expected, $subject->getHeader());
    }
}
