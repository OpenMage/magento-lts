<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Quote;

use Mage;
use Mage_Sales_Model_Quote_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Quote\ItemTrait;

final class ItemTest extends OpenMageTest
{
    use ItemTrait;

    /**
     * Placing an order copies the quote item to the order item through getDataUsingMethod(), which must not call
     * the deprecated getTaxAmount() and getBaseTaxAmount()
     *
     * @group Model
     */
    public function testGetDataUsingMethodWithoutDeprecatedTaxGetters(): void
    {
        $item = Mage::getModel('sales/quote_item');
        self::assertInstanceOf(Mage_Sales_Model_Quote_Item::class, $item);
        $item->setData('tax_amount', 1.5);
        $item->setData('base_tax_amount', 3.0);

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $taxAmount = $item->getDataUsingMethod('tax_amount');
            $baseTaxAmount = $item->getDataUsingMethod('base_tax_amount');
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame(1.5, $taxAmount);
        self::assertSame(3.0, $baseTaxAmount);
    }
}
