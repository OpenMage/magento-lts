<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\Express;

use Generator;
use Mage_Checkout_Model_Type_Onepage;
use Mage_Sales_Model_Quote;

trait CheckoutTrait
{
    public static function provideGetCheckoutMethodData(): Generator
    {
        yield 'logged in' => [Mage_Checkout_Model_Type_Onepage::METHOD_CUSTOMER, true, null, null];
        yield 'not chosen yet, guest checkout allowed' => [Mage_Checkout_Model_Type_Onepage::METHOD_GUEST, false, null, null];
        yield 'register' => [Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER, false, Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER, null];
        yield 'quote with a customer' => [Mage_Sales_Model_Quote::CHECKOUT_METHOD_LOGIN_IN, false, null, 5];
    }
}
