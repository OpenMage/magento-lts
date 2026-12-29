<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model;

use Generator;
use Mage_Paypal_Model_Config;

trait ConfigTrait
{
    /**
     * Method code, merchant email, whether the method is available
     */
    public static function provideIsMethodAvailableData(): Generator
    {
        $merchant = 'merchant@example.com';

        yield 'Hosted Pro with email' => [Mage_Paypal_Model_Config::METHOD_HOSTEDPRO, $merchant, true];
        yield 'Hosted Pro without email' => [Mage_Paypal_Model_Config::METHOD_HOSTEDPRO, '', false];
        yield 'Website Payments Standard with email' => [Mage_Paypal_Model_Config::METHOD_WPS, $merchant, true];
        yield 'Website Payments Standard without email' => [Mage_Paypal_Model_Config::METHOD_WPS, '', false];
        yield 'Express Checkout without email' => [Mage_Paypal_Model_Config::METHOD_WPP_EXPRESS, '', true];
        yield 'Payflow Link without email' => [Mage_Paypal_Model_Config::METHOD_PAYFLOWLINK, '', true];
    }
}
