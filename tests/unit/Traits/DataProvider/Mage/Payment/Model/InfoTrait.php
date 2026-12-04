<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Payment\Model;

use Generator;
use Mage_Payment_Model_Info;
use Mage_Sales_Model_Order_Payment;
use Mage_Sales_Model_Quote_Payment;

trait InfoTrait
{
    /**
     * Payment classes whose getMethodInstance() caches the configured model of the method
     *
     * @return Generator<string, array{class-string<Mage_Payment_Model_Info>}>
     */
    public static function provideDuckTypedMethodModelData(): Generator
    {
        yield 'payment info' => [Mage_Payment_Model_Info::class];
        yield 'quote payment' => [Mage_Sales_Model_Quote_Payment::class];
        yield 'order payment' => [Mage_Sales_Model_Order_Payment::class];
    }
}
