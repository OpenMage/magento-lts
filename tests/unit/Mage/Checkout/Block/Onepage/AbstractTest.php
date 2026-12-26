<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Block\Onepage;

use PHPUnit\Framework\Attributes\Group;
use Mage_Checkout_Block_Onepage_Billing;
use Mage_Checkout_Block_Onepage_Shipping;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Block\Onepage\AbstractTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

final class AbstractTest extends OpenMageTest
{
    use AbstractTrait;

    /**
     * @param class-string<Mage_Checkout_Block_Onepage_Billing|Mage_Checkout_Block_Onepage_Shipping> $class
     */
    #[DataProvider('provideAddressStepGetMethodData')]
    #[Group('Block')]
    public function testAddressStepGetMethodWithoutDeprecatedQuoteMethod(string $class, string $expected, ?string $checkoutMethod, ?int $customerId): void
    {
        $quote = new Mage_Sales_Model_Quote();
        $quote->setData('checkout_method', $checkoutMethod);
        $quote->setCustomerId($customerId);

        $subject = new $class();
        (new ReflectionProperty($subject, '_quote'))->setValue($subject, $quote);

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $method = $subject->getMethod();
        } finally {
            restore_error_handler();
        }

        self::assertSame($expected, $method);
        self::assertSame([], $deprecations);
    }
}
