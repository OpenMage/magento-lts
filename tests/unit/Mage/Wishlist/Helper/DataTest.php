<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Wishlist\Helper;

use Override;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Model_Session;
use Mage_Wishlist_Helper_Data as Subject;
use Mage_Wishlist_Model_Wishlist;
use OpenMage\Tests\Unit\OpenMageTest;

final class DataTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('wishlist');
    }

    /**
     * @group Helper
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testgGetRemoveUrlCustom(): void
    {
        $item = new Mage_Catalog_Model_Product();
        $result = self::$subject->getRemoveUrlCustom($item);

        self::assertIsString($result);
        self::assertStringContainsString('wishlist/index/remove', $result);
    }

    /**
     * @group Helper
     * @group runInSeparateProcess
     * @runInSeparateProcess
     */
    public function testGetAddToCartUrlCustom(): void
    {
        $item = 'some/url';
        $result = self::$subject->getAddToCartUrlCustom($item);

        self::assertIsString($result);
        self::assertStringContainsString($item, $result);
        self::assertStringContainsString('wishlist/index/cart', $result);
    }

    /**
     * The shared wishlist's "Add to Cart" URL carries the session form key, which the shared wishlist
     * controller requires
     *
     * @group Helper
     */
    public function testGetSharedAddToCartUrlCarriesFormKey(): void
    {
        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn('TestFormKey123');
        $wishlist = new Mage_Wishlist_Model_Wishlist();
        $wishlist->setSharingCode('abc123');

        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $coreSession);
        Mage::unregister('shared_wishlist');
        Mage::register('shared_wishlist', $wishlist);
        try {
            $result = (new Subject())->getSharedAddToCartUrl('5');
        } finally {
            Mage::unregister('_singleton/core/session');
            Mage::unregister('shared_wishlist');
        }

        self::assertStringContainsString('/wishlist/shared/cart/', $result);
        self::assertStringContainsString('/item/5/', $result);
        self::assertStringContainsString('/code/abc123/', $result);
        self::assertStringContainsString('/form_key/TestFormKey123/', $result);
    }

    /**
     * The shared wishlist page URL, which the wishlist sharing email links to, carries no form key
     *
     * @group Helper
     */
    public function testGetSharedWishlistUrlCarriesNoFormKey(): void
    {
        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn('TestFormKey123');
        $wishlist = new Mage_Wishlist_Model_Wishlist();
        $wishlist->setSharingCode('abc123');

        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $coreSession);
        try {
            $result = (new Subject())->getSharedWishlistUrl($wishlist);
        } finally {
            Mage::unregister('_singleton/core/session');
        }

        self::assertStringEndsWith('/wishlist/shared/index/code/abc123/', $result);
        self::assertStringNotContainsString('form_key', $result);
    }
}
