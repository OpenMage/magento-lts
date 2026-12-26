<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Customer\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Core_Exception;
use Mage_Customer_Model_Customer as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Customer\CustomerTrait;

/**
 * @phpstan-import-type ValidateData from CustomerTrait
 * @phpstan-import-type ValidateMethods from CustomerTrait
 */
final class CustomerTest extends OpenMageTest
{
    use CustomerTrait;

    private static Subject $subject;

    protected function setUp(): void
    {
        self::$subject = Mage::getModel('customer/customer');
    }

    /**
     * @param string[]|true $expectedResult
     * @psalm-param ValidateData    $data
     * @psalm-param ValidateMethods $methods
     * @throws Mage_Core_Exception
     */
    #[Group('Model')]
    #[DataProvider('provideValidateCustomerData')]
    public function testValidate(array|bool $expectedResult, array $data, array $methods): void
    {
        $mock = $this->getMockWithCalledMethods(Subject::class, $methods);
        $mock->setData($data);

        self::assertInstanceOf(Subject::class, $mock);
        self::assertSame($expectedResult, $mock->validate());
    }

    #[Group('Model')]
    #[DataProvider('provideGetDobData')]
    public function testGetDob($expectedResult, ?string $dob): void
    {
        self::assertNull(self::$subject->getDob());

        self::$subject->setDob($dob);
        self::assertSame($expectedResult, self::$subject->getDob());
    }

    public function testGetRandomConfirmationKey(): void
    {
        $firstKey = self::$subject->getRandomConfirmationKey();
        $secondKey = self::$subject->getRandomConfirmationKey();

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $firstKey);
        self::assertNotSame($firstKey, $secondKey);
    }
}
