<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ProductAlert\Helper;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Session;
use Mage_ProductAlert_Helper_Data as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\ProductAlert\Helper\DataTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class DataTest extends OpenMageTest
{
    use DataTrait;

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

        parent::tearDown();
    }

    /**
     * The price and stock alert sign-up URLs carry the session form key, which the product alert controller requires
     */
    #[DataProvider('provideAlertType')]
    #[Group('Helper')]
    public function testGetSaveUrlCarriesFormKey(string $type): void
    {
        $product = $this->createProduct(42);
        $subject = new Subject();
        $subject->setProduct($product);

        $result = $subject->getSaveUrl($type);

        self::assertStringContainsString('/productalert/add/' . $type . '/', $result);
        self::assertStringContainsString('/product_id/42/', $result);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $result);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideAlertType(): iterable
    {
        yield 'price' => ['price'];
        yield 'stock' => ['stock'];
    }

    private function createProduct(int $id): Mage_Catalog_Model_Product
    {
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getId']);
        $product->method('getId')->willReturn($id);

        return $product;
    }
}
