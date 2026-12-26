<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Block;

use Mage;
use Mage_Paypal_Block_Form as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class FormTest extends OpenMageTest
{
    /**
     * @group Block
     */
    public function testAmountIsTheGrandTotalOfTheQuoteCheckoutAssigned(): void
    {
        $quote = Mage::getModel('sales/quote')->setGrandTotal(43.31);
        $method = Mage::getModel('paypal/paypal')->setInfoInstance($quote->getPayment());

        $subject = new Subject();
        $subject->setMethod($method);

        self::assertSame(43.31, $subject->getAmount());
    }
}
