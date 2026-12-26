<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Helper;

use Exception;
use Mage;
use Mage_Paypal_Helper_Data as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Helper\DataTrait;

final class DataTest extends OpenMageTest
{
    use DataTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('paypal');
    }

    /**
     * @dataProvider provideCurrencyDecimals
     * @group Helper
     */
    public function testGetCurrencyDecimals(int $expected, string $currency): void
    {
        self::assertSame($expected, self::$subject->getCurrencyDecimals($currency));
    }

    /**
     * @dataProvider provideFormatPrice
     * @group Helper
     */
    public function testFormatPrice(string $expected, float $amount, string $currency): void
    {
        self::assertSame($expected, self::$subject->formatPrice($amount, $currency));
    }

    /**
     * @dataProvider provideBuyerErrorMessages
     * @group Helper
     */
    public function testGetBuyerErrorMessageShowsOnlyStoreMessages(Exception $exception, bool $isShown): void
    {
        $message = self::$subject->getBuyerErrorMessage($exception);

        if ($isShown) {
            self::assertSame($exception->getMessage(), $message);
        } else {
            self::assertSame('An error occurred while processing your PayPal checkout. Please try again.', $message);
        }
    }

    /**
     * @dataProvider providePaypalOrderIds
     * @group Helper
     */
    public function testIsValidPaypalOrderId(bool $expected, string $orderId): void
    {
        self::assertSame($expected, self::$subject->isValidPaypalOrderId($orderId));
    }
}
