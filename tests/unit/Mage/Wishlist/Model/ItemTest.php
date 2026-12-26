<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Checkout_Model_Cart;
use Mage_Core_Exception;
use Mage_Wishlist_Model_Item as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Wishlist\Model\ItemTrait;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Varien_Object;

final class ItemTest extends OpenMageTest
{
    use ItemTrait;

    private static Subject $subject;

    protected function setUp(): void
    {
        Mage::app();
        self::$subject = Mage::getModel('wishlist/item');
    }

    #[Group('Model')]
    public function testSetQty(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->setQty(1));
    }

    #[Group('Model')]
    public function testSave(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->save());
    }

    /**
     * @throws Mage_Core_Exception
     */
    #[Group('Model')]
    #[DataProvider('provideValidateData')]
    public function testValidate(?string $expectedExceptionMessage, ?int $wishlistId, ?int $productId): void
    {
        // TODO: mock methods
        self::$subject->setWishlistId($wishlistId);
        self::$subject->setProductId($productId);

        if ($expectedExceptionMessage) {
            $this->expectExceptionMessage($expectedExceptionMessage);
        }

        $result = self::$subject->validate();

        if (!$expectedExceptionMessage) {
            self::assertTrue($result);
        }
    }

    #[IgnoreDeprecations]
    #[Group('Model')]
    public function testGetDataForSave(): void
    {
        self::assertIsArray(self::$subject->getDataForSave());
    }

    #[Group('Model')]
    public function testLoadByProductWishlist(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->loadByProductWishlist(0, 0, []));
    }

    #[Group('Model')]
    public function testGetProduct(): void
    {
        try {
            self::assertInstanceOf(Mage_Catalog_Model_Product::class, self::$subject->getProduct());
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Cannot specify product.', $mageCoreException->getMessage());
        }
    }

    #[Group('Model')]
    public function testAddToCart(): void
    {
        $cart = new Mage_Checkout_Model_Cart();

        try {
            self::assertIsBool(self::$subject->addToCart($cart));
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Cannot specify product.', $mageCoreException->getMessage());
        }
    }

    #[Group('Model')]
    public function testGetProductUrl(): void
    {
        try {
            self::assertIsString(self::$subject->getProductUrl());
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Cannot specify product.', $mageCoreException->getMessage());
        }
    }

    #[Group('Model')]
    public function testGetBuyRequest(): void
    {
        self::assertInstanceOf(Varien_Object::class, self::$subject->getBuyRequest());
    }

    #[Group('Model')]
    public function testMergeBuyRequest(): void
    {
        $buyRequest = new Varien_Object();

        self::assertInstanceOf(self::$subject::class, self::$subject->mergeBuyRequest($buyRequest));
    }

    #[Group('Model')]
    public function testSetBuyRequest(): void
    {
        $buyRequest = new Varien_Object();

        self::assertInstanceOf(self::$subject::class, self::$subject->setBuyRequest($buyRequest));
    }

    #[Group('Model')]
    public function testIsRepresent(): void
    {
        $product    = new Mage_Catalog_Model_Product();
        $buyRequest = new Varien_Object();

        self::assertIsBool(self::$subject->isRepresent($product, $buyRequest));
    }

    #[Group('Model')]
    public function testRepresentProduct(): void
    {
        $product = new Mage_Catalog_Model_Product();

        try {
            self::assertIsBool(self::$subject->representProduct($product));
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Cannot specify product.', $mageCoreException->getMessage());
        }
    }

    #[Group('Model')]
    public function testCompareOptions(): void
    {
        self::assertTrue(self::$subject->compareOptions([], []));
    }

    #[Group('Model')]
    public function testSetOptions(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->setOptions([]));
    }

    #[Group('Model')]
    public function testGetOptions(): void
    {
        self::assertIsArray(self::$subject->getOptions());
    }

    #[Group('Model')]
    public function testGetOptionsByCode(): void
    {
        self::assertIsArray(self::$subject->getOptionsByCode());
    }

    #[Group('Model')]
    public function testAddOption(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->addOption([]));
    }

    #[Group('Model')]
    public function testRemoveOption(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->removeOption('invalid_code'));
    }

    #[Group('Model')]
    public function testGetOptionByCode(): void
    {
        self::assertNull(self::$subject->getOptionByCode('invalid_code'));
    }

    #[Group('Model')]
    public function testCanHaveQty(): void
    {
        try {
            self::assertIsBool(self::$subject->canHaveQty());
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Cannot specify product.', $mageCoreException->getMessage());
        }
    }

    #[Group('Model')]
    public function testGetCustomDownloadUrl(): void
    {
        self::assertIsString(self::$subject->getCustomDownloadUrl());
        self::assertStringContainsString('wishlist/index/downloadCustomOption', self::$subject->getCustomDownloadUrl());
    }

    #[Group('Model')]
    public function testSetCustomDownloadUrl(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->setCustomDownloadUrl('test_url'));
    }

    #[Group('Model')]
    public function testGetFileDownloadParams(): void
    {
        self::assertInstanceOf(Varien_Object::class, self::$subject->getFileDownloadParams());
    }

    #[Group('Model')]
    public function testLoadWithOptions(): void
    {
        self::assertInstanceOf(self::$subject::class, self::$subject->loadWithOptions(1));
    }
}
