<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model;

use Mage_Paypal_Model_Config as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\ConfigTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

final class ConfigTest extends OpenMageTest
{
    use ConfigTrait;

    /**
     * Methods whose payments are confirmed only by IPN need the merchant email to check the receiver
     */
    #[DataProvider('provideIsMethodAvailableData')]
    public function testIsMethodAvailableRequiresTheMerchantEmail(string $methodCode, string $merchantEmail, bool $expected): void
    {
        $subject = $this->createPartialMock(Subject::class, ['isMethodActive']);
        $subject->method('isMethodActive')->willReturnCallback(
            static fn(string $method): bool => $method === $methodCode,
        );
        (new ReflectionProperty(Subject::class, '_config'))->setValue($subject, ['businessAccount' => $merchantEmail]);

        self::assertSame($expected, $subject->isMethodAvailable($methodCode));
    }
}
