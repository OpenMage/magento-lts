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
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Helper\DataTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class DataTest extends OpenMageTest
{
    use DataTrait;

    /**
     * @group Helper
     */
    #[DataProvider('provideGetQuoteCheckoutMethodData')]
    public function testGetQuoteCheckoutMethod(string $expected, ?string $checkoutMethod, ?int $customerId): void
    {
        $subject = Mage::helper('checkout');
        self::assertInstanceOf(Subject::class, $subject);

        $quote = new Mage_Sales_Model_Quote();
        $quote->setData('checkout_method', $checkoutMethod);
        $quote->setCustomerId($customerId);

        self::assertSame($expected, $subject->getQuoteCheckoutMethod($quote));
    }
}
