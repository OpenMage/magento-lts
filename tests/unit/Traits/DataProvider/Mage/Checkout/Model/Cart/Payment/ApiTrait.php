<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Cart\Payment;

use Generator;
use Mage_Checkout_Model_Cart_Payment_Api;
use Mage_Checkout_Model_Cart_Payment_Api_V2;

trait ApiTrait
{
    public static function providePreparePaymentData(): Generator
    {
        $v1 = Mage_Checkout_Model_Cart_Payment_Api::class;
        $v2 = Mage_Checkout_Model_Cart_Payment_Api_V2::class;
        $entity = ['po_number' => 'PO-1', 'method' => 'purchaseorder', 'cc_cid' => null, 'cc_owner' => null, 'cc_number' => null, 'cc_type' => null, 'cc_exp_year' => null, 'cc_exp_month' => null];

        yield 'v1 payment data' => [$v1, ['method' => 'checkmo'], ['method' => 'checkmo']];
        yield 'v1 payment data with empty fields' => [$v1, ['method' => 'checkmo', 'cc_type' => null], ['method' => 'checkmo', 'cc_type' => null]];
        yield 'v1 empty array' => [$v1, [], []];
        yield 'v1 list of payment data' => [$v1, [['method' => 'checkmo']], []];
        yield 'v1 list of method codes' => [$v1, ['checkmo'], []];
        yield 'v1 null at key 0' => [$v1, [null], [null]];
        yield 'v1 string' => [$v1, 'checkmo', []];
        yield 'v1 null' => [$v1, null, []];
        yield 'v2 payment entity' => [$v2, (object) $entity, $entity];
        yield 'v2 empty entity' => [$v2, (object) [], []];
    }
}
