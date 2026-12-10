<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ConfigurableSwatches\Block\Catalog\Layer;

use Iterator;
use Mage;
use Mage_Catalog_Block_Layer_Filter_Attribute;
use Mage_Catalog_Model_Layer_Filter_Item;
use Mage_ConfigurableSwatches_Helper_Productimg;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The rwd layered navigation swatch template prints each option label, as image alt and title text or, for an
 * option without a swatch image, as the link text. Rendering a template sets up the frontend design, so each test
 * gets its own process.
 */
#[Group('Mage_ConfigurableSwatches')]
#[RunTestsInSeparateProcesses]
final class FilterSwatchesTemplateTest extends OpenMageTest
{
    private const LABEL = 'Red "<img src=x onerror=alert(1)>"';

    protected function tearDown(): void
    {
        // Mage::app() puts its error handler above PHPUnit's in this process: take it off so PHPUnit restores its own
        $handler = set_error_handler(static fn(): bool => false);
        restore_error_handler();
        if ($handler === 'mageCoreErrorHandler') {
            restore_error_handler();
        }

        parent::tearDown();
    }

    /**
     * @return Iterator<string, array{string}> the swatch image URL the helper returns, empty for none
     */
    public static function provideSwatchUrls(): Iterator
    {
        yield 'option without a swatch image' => [''];
        yield 'option with a swatch image' => ['https://example.com/media/swatch.png'];
    }

    #[DataProvider('provideSwatchUrls')]
    public function testOptionLabelIsEscaped(string $swatchUrl): void
    {
        $productimg = $this->createMock(Mage_ConfigurableSwatches_Helper_Productimg::class);
        $productimg->method('getGlobalSwatchUrl')->willReturn($swatchUrl);
        Mage::unregister('_helper/configurableswatches/productimg');
        Mage::register('_helper/configurableswatches/productimg', $productimg);

        $item = $this->createPartialMock(Mage_Catalog_Model_Layer_Filter_Item::class, ['getUrl']);
        $item->method('getUrl')->willReturn('https://example.com/shirts.html?color=12');
        $item->setLabel(self::LABEL);
        $item->setCount(1);

        $block = new class ([$item]) extends Mage_Catalog_Block_Layer_Filter_Attribute {
            /**
             * @param Mage_Catalog_Model_Layer_Filter_Item[] $filterItems
             */
            public function __construct(private readonly array $filterItems)
            {
                parent::__construct();
            }

            /**
             * @return Mage_Catalog_Model_Layer_Filter_Item[]
             */
            #[Override]
            public function getItems()
            {
                return $this->filterItems;
            }

            #[Override]
            public function shouldDisplayProductCount()
            {
                return false;
            }
        };

        Mage::getDesign()->setArea('frontend')->setPackageName('rwd')->setTheme('default');
        $block->setArea('frontend');
        $block->setTemplate('configurableswatches/catalog/layer/filter/swatches.phtml');

        $html = (string) $block->renderView();

        self::assertStringContainsString('Red &quot;&quot;', $html);
        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringNotContainsString('onerror', $html);
    }
}
