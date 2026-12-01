<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Block\Onepage;

use Generator;
use Mage_Checkout_Model_Type_Onepage;
use Mage_Sales_Model_Quote;

trait ShippingTrait
{
    public static function provideGetMethodData(): Generator
    {
        yield 'guest' => [Mage_Checkout_Model_Type_Onepage::METHOD_GUEST, Mage_Checkout_Model_Type_Onepage::METHOD_GUEST, null];
        yield 'register' => [Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER, Mage_Checkout_Model_Type_Onepage::METHOD_REGISTER, null];
        yield 'not chosen yet' => ['', null, null];
        yield 'customer' => [Mage_Sales_Model_Quote::CHECKOUT_METHOD_LOGIN_IN, Mage_Checkout_Model_Type_Onepage::METHOD_GUEST, 5];
    }
}
