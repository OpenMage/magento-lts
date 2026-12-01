<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Cart\Payment;

use Mage_Checkout_Model_Cart_Payment_Api;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Cart\Payment\ApiTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

final class ApiTest extends OpenMageTest
{
    use ApiTrait;

    /**
     * Payment data has string keys only, so reading key 0 to tell it from a list raised
     * "Undefined array key 0" on every cart_payment.method call
     *
     * @param class-string<Mage_Checkout_Model_Cart_Payment_Api> $class
     * @param array<mixed>                                       $expected
     * @group Model
     */
    #[DataProvider('providePreparePaymentData')]
    public function testPreparePaymentData(string $class, mixed $data, array $expected): void
    {
        $subject = new $class();

        $errors = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$errors): bool {
            $errors[] = $errstr;
            return true;
        });

        try {
            $result = (new ReflectionMethod($subject, '_preparePaymentData'))->invoke($subject, $data);
        } finally {
            restore_error_handler();
        }

        self::assertSame($expected, $result);
        self::assertSame([], $errors);
    }
}
