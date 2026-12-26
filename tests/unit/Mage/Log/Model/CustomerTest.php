<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Log\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Customer_Model_Customer;
use Mage_Log_Model_Customer as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Log\Model\CustomerTrait;

final class CustomerTest extends OpenMageTest
{
    use CustomerTrait;

    #[Group('Model')]
    #[DataProvider('loadByCustomerDataProvider')]
    public function testLoadByCustomer($input, int $expectedCustomerId): void
    {
        $mock = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['load'])
            ->getMock();

        $mock->expects(self::once())
            ->method('load')
            ->with($expectedCustomerId, 'customer_id')
            ->willReturnSelf();

        $result = $mock->loadByCustomer($input);

        self::assertSame($mock, $result);
    }

    public static function loadByCustomerDataProvider(): Generator
    {
        $customerStub = self::createStub(Mage_Customer_Model_Customer::class);
        $customerStub->method('getId')->willReturn(456);

        yield 'int' => [
            123,
            123,
        ];
        yield 'model' => [
            $customerStub,
            456,
        ];
    }

    /**
     * @param array<string, bool> $data
     */
    #[Group('Model')]
    #[DataProvider('provideGetLoginAtTimestampData')]
    public function testGetLoginAtTimestamp(bool $expectedResult, array $data): void
    {
        $mock = $this->getMockWithCalledMethods(Subject::class, []);
        $mock->setData($data);

        self::assertInstanceOf(Subject::class, $mock);
        if ($expectedResult) {
            self::assertIsInt($mock->getLoginAtTimestamp());
        } else {
            self::assertNull($mock->getLoginAtTimestamp());
        }
    }
}
