<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Wishlist\Block\Share\Email;

use Generator;
use Mage_Catalog_Model_Product as Product;
use Mage_Wishlist_Block_Share_Email_Items as Subject;

trait ItemsTrait
{
    public static function provideUrlGetters(): Generator
    {
        yield 'shared item add to cart' => [static fn(Subject $subject, Product $product): string => $subject->getSharedItemAddToCartUrl($product)];
        yield 'product add to cart' => [static fn(Subject $subject, Product $product): string => $subject->getAddToCartUrl($product)];
        yield 'item add to cart' => [static fn(Subject $subject, Product $product): string => $subject->getItemAddToCartUrl($product)];
        yield 'item remove' => [static fn(Subject $subject, Product $product): string => $subject->getItemRemoveUrl($product)];
        yield 'add to wishlist' => [static fn(Subject $subject, Product $product): string => $subject->getAddToWishlistUrl($product)];
        yield 'add to compare' => [static fn(Subject $subject, Product $product): string => $subject->getAddToCompareUrl($product)];
        yield 'submit' => [static fn(Subject $subject, Product $product): string => $subject->getSubmitUrl($product)];
    }
}
