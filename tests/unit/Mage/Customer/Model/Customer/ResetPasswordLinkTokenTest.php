<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Customer\Model\Customer;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Customer_Model_Customer as Subject;
use Mage_Customer_Model_Resource_Customer;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;
use Varien_Date;

/**
 * Customer password-reset tokens are stored hashed: a token read from the database does not reset a password,
 * and the token issued to the customer still reaches the reset email.
 */
final class ResetPasswordLinkTokenTest extends OpenMageTest
{
    private const TOKEN = '0123456789abcdef0123456789abcdef';

    #[Group('Model')]
    public function testChangeResetPasswordLinkTokenStoresHash(): void
    {
        $resource = $this->createResource();
        $resource->expects(self::exactly(2))->method('saveAttribute')->willReturnSelf();
        $customer = $this->createSubject($resource, []);

        $customer->changeResetPasswordLinkToken(self::TOKEN);

        self::assertSame(hash('sha256', self::TOKEN), $customer->getRpToken());
        self::assertIsString($customer->getRpTokenCreatedAt());
        self::assertTrue($customer->validateResetPasswordLinkToken(self::TOKEN));
        self::assertFalse($customer->validateResetPasswordLinkToken($customer->getRpToken()));
    }

    #[Group('Model')]
    #[DataProvider('provideValidateResetPasswordLinkTokenData')]
    public function testValidateResetPasswordLinkToken(bool $expected, ?string $stored, ?int $ageHours, mixed $presented): void
    {
        $customer = new Subject();
        $customer->setRpToken($stored);
        $customer->setRpTokenCreatedAt($ageHours === null ? null : Varien_Date::formatDate((int) Varien_Date::toTimestamp(true) - $ageHours * 3600));

        self::assertSame($expected, $customer->validateResetPasswordLinkToken($presented));
    }

    /**
     * Expiration period is 2 hours by default.
     *
     * @return Generator<string, array{bool, null|string, null|int, mixed}>
     */
    public static function provideValidateResetPasswordLinkTokenData(): Generator
    {
        $hash = hash('sha256', self::TOKEN);
        yield 'issued token' => [true, $hash, 0, self::TOKEN];
        yield 'other token' => [false, $hash, 0, 'fedcba9876543210fedcba9876543210'];
        yield 'stored hash presented as the token' => [false, $hash, 0, $hash];
        yield 'token stored in clear before hashing' => [false, self::TOKEN, 0, self::TOKEN];
        yield 'expired' => [false, $hash, 3, self::TOKEN];
        yield 'created in the future' => [false, $hash, -3, self::TOKEN];
        yield 'no token stored' => [false, null, 0, self::TOKEN];
        yield 'no creation time' => [false, $hash, null, self::TOKEN];
        yield 'empty token' => [false, hash('sha256', ''), 0, ''];
        yield 'array' => [false, $hash, 0, [self::TOKEN]];
    }

    #[Group('Model')]
    public function testIsResetPasswordLinkTokenExpiredForTokenStoredInClear(): void
    {
        $customer = new Subject();
        $customer->setRpToken(self::TOKEN);
        $customer->setRpTokenCreatedAt(Varien_Date::now());

        self::assertTrue($customer->isResetPasswordLinkTokenExpired());
    }

    #[Group('Model')]
    public function testResetEmailCarriesIssuedToken(): void
    {
        $resource = $this->createResource();
        $resource->method('saveAttribute')->willReturnSelf();
        $customer = $this->createSubject($resource, ['_sendEmailTemplate', '_getWebsiteStoreId']);
        $customer->method('_getWebsiteStoreId')->willReturn(1);

        $params = [];
        $customer->expects(self::once())->method('_sendEmailTemplate')->willReturnCallback(
            static function (string $template, string $sender, array $templateParams) use ($customer, &$params): Subject {
                $params = $templateParams;
                return $customer;
            },
        );

        $customer->changeResetPasswordLinkToken(self::TOKEN);
        $customer->sendPasswordResetConfirmationEmail();

        self::assertInstanceOf(Subject::class, $params['customer']);
        self::assertNotSame($customer, $params['customer']);
        self::assertSame(self::TOKEN, $params['customer']->getRpToken());
        self::assertSame(hash('sha256', self::TOKEN), $customer->getRpToken());
    }

    #[Group('Model')]
    public function testPasswordLinkEmailCarriesIssuedToken(): void
    {
        $resource = $this->createResource();
        $resource->method('saveAttribute')->willReturnSelf();
        $customer = $this->createSubject($resource, ['_sendEmailTemplate', '_getWebsiteStoreId']);
        $customer->method('_getWebsiteStoreId')->willReturn(1);

        $params = [];
        $customer->expects(self::once())->method('_sendEmailTemplate')->willReturnCallback(
            static function (string $template, string $sender, array $templateParams) use ($customer, &$params): Subject {
                $params = $templateParams;
                return $customer;
            },
        );

        $customer->sendPasswordLinkEmail();

        $token = $params['customer']->getRpToken();
        self::assertIsString($token);
        self::assertSame(hash('sha256', $token), $customer->getRpToken());
        self::assertTrue($customer->validateResetPasswordLinkToken($token));
    }

    /**
     * The stored hash never reaches an email: without a token issued on the instance, the link has none.
     */
    #[Group('Model')]
    public function testResetEmailCustomerWithoutIssuedToken(): void
    {
        $customer = new Subject();
        $customer->setRpToken(hash('sha256', self::TOKEN));

        $emailCustomer = (new ReflectionMethod($customer, '_getResetPasswordLinkEmailCustomer'))->invoke($customer);

        self::assertNull($emailCustomer->getRpToken());
        self::assertSame(hash('sha256', self::TOKEN), $customer->getRpToken());
    }

    /**
     * @return Mage_Customer_Model_Resource_Customer&MockObject
     */
    private function createResource(): MockObject
    {
        $resource = $this->getMockBuilder(Mage_Customer_Model_Resource_Customer::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['saveAttribute', 'getIdFieldName'])
            ->getMock();
        $resource->method('getIdFieldName')->willReturn('entity_id');

        return $resource;
    }

    /**
     * @param  string[]           $methods
     * @return MockObject&Subject
     */
    private function createSubject(Mage_Customer_Model_Resource_Customer $resource, array $methods): MockObject
    {
        $customer = $this->createPartialMock(Subject::class, ['_getResource', ...$methods]);
        $customer->method('_getResource')->willReturn($resource);
        $customer->setId(5);

        return $customer;
    }
}
