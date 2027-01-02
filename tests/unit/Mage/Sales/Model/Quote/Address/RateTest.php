<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Quote\Address;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Sales_Model_Quote_Address_Rate as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Quote\Address\RateTrait;

final class RateTest extends OpenMageTest
{
    use RateTrait;

    /**
     * A carrier error row ("Show Method if Not Applicable") is shown, but cannot be the shipping method.
     */
    #[Group('Model')]
    public function testImportedCarrierErrorIsNotSelectable(): void
    {
        $error = Mage::getModel('shipping/rate_result_error')
            ->setCarrier('tablerate')
            ->setCarrierTitle('Best Way')
            ->setErrorMessage('This shipping method is not available.');

        $subject = $this->createSubject()->importShippingRate($error);

        self::assertSame('tablerate_error', $subject->getCode());
        self::assertFalse($subject->isSelectable());

        // also without a configured error message
        $error->setErrorMessage('');
        self::assertFalse($this->createSubject()->importShippingRate($error)->isSelectable());
    }

    #[Group('Model')]
    public function testImportedMethodIsSelectable(): void
    {
        $method = Mage::getModel('shipping/rate_result_method')
            ->setCarrier('freeshipping')
            ->setMethod('freeshipping')
            ->setPrice(0);

        $subject = $this->createSubject()->importShippingRate($method);

        self::assertSame('freeshipping_freeshipping', $subject->getCode());
        self::assertTrue($subject->isSelectable());
    }

    private function createSubject(): Subject
    {
        return Mage::getModel('sales/quote_address_rate');
    }
}
