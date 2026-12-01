<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Helper;

use Mage;
use Mage_Checkout_Helper_Data as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Helper\DataTrait;

final class DataTest extends OpenMageTest
{
    use DataTrait;

    /**
     * A quote item's base row total including tax must not call the deprecated getBaseTaxAmount()
     *
     * @group Helper
     */
    public function testGetBaseSubtotalInclTaxWithoutDeprecatedQuoteItemGetter(): void
    {
        $subject = Mage::helper('checkout');
        self::assertInstanceOf(Subject::class, $subject);

        $item = Mage::getModel('sales/quote_item');
        $item->setData('base_row_total', 10.0);
        $item->setData('base_tax_amount', 2.0);
        $item->setData('base_discount_tax_compensation', 0.5);

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $subtotal = $subject->getBaseSubtotalInclTax($item);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertEqualsWithDelta(12.5, $subtotal, 0.0001);
    }
}
