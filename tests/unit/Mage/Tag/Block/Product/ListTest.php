<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Tag\Block\Product;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Session;
use Mage_Tag_Block_Product_List as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Tag\Block\Product\ListTrait;

final class ListTest extends OpenMageTest
{
    use ListTrait;

    private const FORM_KEY = 'TestFormKey123';

    protected function setUp(): void
    {
        parent::setUp();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);
        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $coreSession);
    }

    protected function tearDown(): void
    {
        Mage::unregister('_singleton/core/session');
        Mage::unregister('current_product');
        parent::tearDown();
    }

    /**
     * The "Add Your Tags" form URL carries the session form key, which the tag controller requires, in its path,
     * where a form submitted with GET keeps it
     */
    #[Group('Block')]
    public function testGetFormActionCarriesFormKeyInPath(): void
    {
        $product = $this->createProduct(42);
        Mage::register('current_product', $product);

        $result = (new Subject())->getFormAction();

        self::assertStringContainsString('/tag/index/save/', $result);
        self::assertStringContainsString('/product/42/', $result);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $result);
        // a GET form drops the action's query string, so the key must not depend on it
        self::assertStringNotContainsString('form_key', (string) parse_url($result, PHP_URL_QUERY));
    }

    private function createProduct(int $id): Mage_Catalog_Model_Product
    {
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId']);
        $product->method('getId')->willReturn($id);

        return $product;
    }
}
