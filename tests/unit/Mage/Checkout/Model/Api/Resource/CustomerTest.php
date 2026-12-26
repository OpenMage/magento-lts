<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Api\Resource;

use PHPUnit\Framework\Attributes\Group;
use Mage_Checkout_Model_Api_Resource_Customer as Subject;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Api\Resource\CustomerTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class CustomerTest extends OpenMageTest
{
    use CustomerTrait;

    private const PREPARE_METHODS = ['_prepareGuestQuote', '_prepareNewCustomerQuote', '_prepareCustomerQuote'];

    #[DataProvider('providePrepareCustomerForQuoteData')]
    #[Group('Model')]
    public function testPrepareCustomerForQuoteWithoutDeprecatedQuoteMethod(string $expectedMethod, string $checkoutMethod, ?int $customerId): void
    {
        $quote = new Mage_Sales_Model_Quote();
        $quote->setData('checkout_method', $checkoutMethod);
        $quote->setCustomerId($customerId);

        $subject = $this->createPartialMock(Subject::class, self::PREPARE_METHODS);
        foreach (self::PREPARE_METHODS as $method) {
            $subject->expects($method === $expectedMethod ? self::once() : self::never())
                ->method($method)
                ->with($quote)
                ->willReturnSelf();
        }

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $isNewCustomer = $subject->prepareCustomerForQuote($quote);
        } finally {
            restore_error_handler();
        }

        self::assertSame($expectedMethod === '_prepareNewCustomerQuote', $isNewCustomer);
        self::assertSame([], $deprecations);
    }
}
