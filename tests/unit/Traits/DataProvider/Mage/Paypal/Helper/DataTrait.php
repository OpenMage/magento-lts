<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Helper;

use Exception;
use Mage_Core_Exception;
use Mage_Paypal_Model_Exception;
use PDOException;
use RuntimeException;

trait DataTrait
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function provideCurrencyDecimals(): array
    {
        return [
            'USD has two decimals'    => [2, 'USD'],
            'EUR has two decimals'    => [2, 'EUR'],
            'JPY has zero decimals'   => [0, 'JPY'],
            'HUF has zero decimals'   => [0, 'HUF'],
            'TWD has zero decimals'   => [0, 'TWD'],
            'lowercase is normalized' => [0, 'jpy'],
        ];
    }

    /**
     * @return array<string, array{string, float, string}>
     */
    public static function provideFormatPrice(): array
    {
        return [
            'two-decimal currency'      => ['84.80', 84.8, 'USD'],
            'rounds to two decimals'    => ['84.81', 84.805, 'USD'],
            'zero-decimal currency'     => ['85', 84.805, 'JPY'],
            'zero-decimal no fraction'  => ['1200', 1200.0, 'JPY'],
            'no currency defaults to 2' => ['10.00', 10.0, ''],
        ];
    }

    /**
     * @return array<string, array{Exception, bool}>
     */
    public static function provideBuyerErrorMessages(): array
    {
        return [
            'a store message is shown'          => [new Mage_Core_Exception('Please specify a shipping method.'), true],
            'a PayPal message is shown'         => [new Mage_Paypal_Model_Exception('Selected currency code (XYZ) is not supported by PayPal'), true],
            'a database error is hidden'        => [new PDOException('SQLSTATE[HY000]: General error: 3057 Incorrect user-level lock name'), false],
            'an SDK or HTTP error is hidden'    => [new RuntimeException('cURL error 28: Operation timed out'), false],
        ];
    }

    /**
     * @return array<string, array{bool, string}>
     */
    public static function providePaypalOrderIds(): array
    {
        return [
            'a PayPal order id'   => [true, '5O190127TN364715T'],
            'empty'               => [false, ''],
            'too long'            => [false, str_repeat('A', 100)],
            'contains a space'    => [false, '5O190127 TN364715T'],
            'contains SQL quotes' => [false, "5O19'--"],
        ];
    }
}
