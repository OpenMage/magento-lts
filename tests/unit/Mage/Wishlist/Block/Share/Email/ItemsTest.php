<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Block\Share\Email;

use ArrayIterator;
use Mage;
use Mage_Catalog_Helper_Image;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Session;
use Mage_Customer_Model_Session;
use Mage_Wishlist_Block_Share_Email_Items as Subject;
use Mage_Wishlist_Model_Item;
use Mage_Wishlist_Model_Resource_Item_Collection;
use Mage_Wishlist_Model_Wishlist;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Wishlist\Block\Share\Email\ItemsTrait;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * The wishlist sharing email is rendered in the sharing customer's session and mailed to other people, so it must not
 * carry that session's form key. Its "Add to Cart" links lead to the shared wishlist page.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class ItemsTest extends OpenMageTest
{
    use ItemsTrait;

    private const FORM_KEY = 'TestFormKey123';

    private const SHARING_CODE = '0123456789abcdef0123456789abcdef';

    /** Set by the tests that render a template */
    private bool $inSeparateProcess = false;

    protected function setUp(): void
    {
        parent::setUp();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);
        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $coreSession);
        // the comparison list helper reads the customer session, which needs an installed store
        Mage::unregister('_singleton/customer/session');
        Mage::register('_singleton/customer/session', $this->createMock(Mage_Customer_Model_Session::class));
        Mage::unregister('_helper/catalog/product_compare');
    }

    protected function tearDown(): void
    {
        Mage::unregister('_singleton/core/session');
        Mage::unregister('_singleton/customer/session');
        Mage::unregister('_helper/catalog/product_compare');
        Mage::unregister('_helper/catalog/image');

        // In a separate process Mage::app() puts its error handler above PHPUnit's: take it off so PHPUnit restores
        // its own. Only there: in the main process the handler belongs to the whole run.
        if ($this->inSeparateProcess) {
            $handler = set_error_handler(static fn(): bool => false);
            restore_error_handler();
            if ($handler === 'mageCoreErrorHandler') {
                restore_error_handler();
            }
        }

        parent::tearDown();
    }

    /**
     * The rendered items carry no form key, and their "Add to Cart" links lead to the shared wishlist page
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     * @group Block
     */
    public function testRenderedItemsCarryNoFormKey(): void
    {
        $this->inSeparateProcess = true;
        $image = $this->createPartialMock(Mage_Catalog_Helper_Image::class, ['init', 'resize', '__toString']);
        $image->method('init')->willReturnSelf();
        $image->method('resize')->willReturnSelf();
        $image->method('__toString')->willReturn('https://example.com/media/image.jpg');
        Mage::unregister('_helper/catalog/image');
        Mage::register('_helper/catalog/image', $image);

        $product = $this->createProduct();
        $product->setIsSalable(true)->setName('Salable product');
        $item = $this->createPartialMock(Mage_Wishlist_Model_Item::class, ['getProduct']);
        $item->method('getProduct')->willReturn($product);

        $items = $this->createMock(Mage_Wishlist_Model_Resource_Item_Collection::class);
        $items->method('getIterator')->willReturn(new ArrayIterator([$item]));

        $subject = $this->createSubject(['getWishlistItems', 'getWishlistItemsCount', 'getProductUrl']);
        $subject->method('getWishlistItems')->willReturn($items);
        $subject->method('getWishlistItemsCount')->willReturn(1);
        $subject->method('getProductUrl')->willReturn('https://example.com/salable-product.html');
        // the mock skips the constructor, which sets the template
        $subject->setArea('frontend')->setTemplate('wishlist/email/items.phtml');

        $html = $subject->toHtml();

        self::assertStringContainsString('Add to Cart', (string) $html);
        self::assertStringContainsString('/wishlist/shared/index/code/' . self::SHARING_CODE . '/', (string) $html);
        self::assertStringNotContainsString(self::FORM_KEY, (string) $html);
        self::assertStringNotContainsString('form_key', (string) $html);
        self::assertStringNotContainsString('wishlist/shared/cart', (string) $html);
    }

    /**
     * No URL the email block builds carries the form key, also those the stock template does not use
     *
     * @dataProvider provideUrlGetters
     * @group Block
     */
    public function testUrlsCarryNoFormKey(string $getter): void
    {
        // the data provider names the getter: closures cannot be passed to a test in a separate process
        $url = $this->createSubject()->{$getter}($this->createProduct());

        self::assertIsString($url);
        self::assertNotSame('', $url);
        self::assertStringNotContainsString(self::FORM_KEY, $url);
        self::assertStringNotContainsString('form_key', $url);
    }

    /**
     * @group Block
     */
    public function testSharedItemAddToCartUrlIsTheSharedWishlistPage(): void
    {
        $url = $this->createSubject()->getSharedItemAddToCartUrl($this->createProduct());

        self::assertStringContainsString('/wishlist/shared/index/code/' . self::SHARING_CODE . '/', (string) $url);
    }

    /**
     * @param  list<non-empty-string> $methods
     * @return MockObject&Subject
     */
    private function createSubject(array $methods = []): Subject
    {
        $wishlist = new Mage_Wishlist_Model_Wishlist();
        $wishlist->setSharingCode(self::SHARING_CODE);

        $subject = $this->createPartialMock(Subject::class, ['_getWishlist', ...$methods]);
        $subject->method('_getWishlist')->willReturn($wishlist);

        return $subject;
    }

    private function createProduct(): Mage_Catalog_Model_Product
    {
        // the product's resource needs an installed store
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getIdFieldName']);
        $product->method('getIdFieldName')->willReturn('entity_id');
        $product->setId(3);
        $product->setWishlistItemId(5);

        return $product;
    }
}
