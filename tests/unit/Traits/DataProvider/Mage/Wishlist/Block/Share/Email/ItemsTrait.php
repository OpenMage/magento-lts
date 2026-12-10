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

trait ItemsTrait
{
    public static function provideUrlGetters(): Generator
    {
        yield 'shared item add to cart' => ['getSharedItemAddToCartUrl'];
        yield 'product add to cart' => ['getAddToCartUrl'];
        yield 'item add to cart' => ['getItemAddToCartUrl'];
        yield 'item remove' => ['getItemRemoveUrl'];
        yield 'add to wishlist' => ['getAddToWishlistUrl'];
        yield 'add to compare' => ['getAddToCompareUrl'];
        yield 'submit' => ['getSubmitUrl'];
    }
}
