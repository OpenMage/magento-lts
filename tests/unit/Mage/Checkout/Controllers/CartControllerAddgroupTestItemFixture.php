<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Controllers;

use Mage_Sales_Model_Order_Item;
use Override;
use ReflectionClass;

/**
 * An order item model whose collection needs no database
 */
final class CartControllerAddgroupTestItemFixture extends Mage_Sales_Model_Order_Item
{
    /**
     * @return CartControllerAddgroupTestItemCollectionFixture
     */
    #[Override]
    public function getCollection()
    {
        return (new ReflectionClass(CartControllerAddgroupTestItemCollectionFixture::class))->newInstanceWithoutConstructor();
    }
}
