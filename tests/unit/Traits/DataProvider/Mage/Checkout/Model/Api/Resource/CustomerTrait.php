<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Api\Resource;

use Generator;
use Mage_Checkout_Model_Api_Resource_Customer;

trait CustomerTrait
{
    public static function providePrepareCustomerForQuoteData(): Generator
    {
        yield 'guest' => ['_prepareGuestQuote', Mage_Checkout_Model_Api_Resource_Customer::MODE_GUEST, null];
        yield 'register' => ['_prepareNewCustomerQuote', Mage_Checkout_Model_Api_Resource_Customer::MODE_REGISTER, null];
        yield 'customer' => ['_prepareCustomerQuote', Mage_Checkout_Model_Api_Resource_Customer::MODE_GUEST, 5];
    }
}
