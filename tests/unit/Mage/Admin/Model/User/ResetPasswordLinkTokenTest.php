<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Admin\Model\User;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Admin_Model_User as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;
use Varien_Date;

/**
 * Admin password-reset tokens are stored hashed: a token read from the database does not reset a password,
 * and the token issued to the user still reaches the reset email.
 */
final class ResetPasswordLinkTokenTest extends OpenMageTest
{
    private const TOKEN = '0123456789abcdef0123456789abcdef';

    #[Group('Model')]
    public function testChangeResetPasswordLinkTokenStoresHash(): void
    {
        $user = new Subject();

        $user->changeResetPasswordLinkToken(self::TOKEN);

        self::assertSame(hash('sha256', self::TOKEN), $user->getRpToken());
        self::assertIsString($user->getRpTokenCreatedAt());
        self::assertTrue($user->validateResetPasswordLinkToken(self::TOKEN));
        self::assertFalse($user->validateResetPasswordLinkToken($user->getRpToken()));
    }

    #[Group('Model')]
    #[DataProvider('provideValidateResetPasswordLinkTokenData')]
    public function testValidateResetPasswordLinkToken(bool $expected, ?string $stored, ?int $ageHours, mixed $presented): void
    {
        $user = new Subject();
        $user->setRpToken($stored);
        $user->setRpTokenCreatedAt($ageHours === null ? null : Varien_Date::formatDate((int) Varien_Date::toTimestamp(true) - $ageHours * 3600));

        self::assertSame($expected, $user->validateResetPasswordLinkToken($presented));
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
        yield 'expired' => [false, $hash, 30, self::TOKEN];
        yield 'created in the future' => [false, $hash, -3, self::TOKEN];
        yield 'no token stored' => [false, null, 0, self::TOKEN];
        yield 'no creation time' => [false, $hash, null, self::TOKEN];
        yield 'empty token' => [false, hash('sha256', ''), 0, ''];
        yield 'array' => [false, $hash, 0, [self::TOKEN]];
    }

    #[Group('Model')]
    public function testIsResetPasswordLinkTokenExpiredForTokenStoredInClear(): void
    {
        $user = new Subject();
        $user->setRpToken(self::TOKEN);
        $user->setRpTokenCreatedAt(Varien_Date::now());

        self::assertTrue($user->isResetPasswordLinkTokenExpired());
    }

    #[Group('Model')]
    public function testResetEmailUserCarriesIssuedToken(): void
    {
        $user = new Subject();
        $user->setData(['user_id' => 3, 'email' => 'admin@example.com']);
        $user->changeResetPasswordLinkToken(self::TOKEN);

        $emailUser = (new ReflectionMethod($user, '_getResetPasswordLinkEmailUser'))->invoke($user);

        self::assertNotSame($user, $emailUser);
        self::assertSame(self::TOKEN, $emailUser->getRpToken());
        self::assertSame(3, $emailUser->getData('user_id'));
        self::assertSame(hash('sha256', self::TOKEN), $user->getRpToken());
    }

    /**
     * The stored hash never reaches an email: without a token issued on the instance, the link has none.
     */
    #[Group('Model')]
    public function testResetEmailUserWithoutIssuedToken(): void
    {
        $user = new Subject();
        $user->setRpToken(hash('sha256', self::TOKEN));

        $emailUser = (new ReflectionMethod($user, '_getResetPasswordLinkEmailUser'))->invoke($user);

        self::assertNull($emailUser->getRpToken());
    }

    #[Group('Model')]
    public function testSendPasswordResetConfirmationEmailUsesEmailUser(): void
    {
        $user = $this->createPartialMock(Subject::class, ['_getResetPasswordLinkEmailUser']);
        $user->expects(self::once())->method('_getResetPasswordLinkEmailUser')->willReturn(new Subject());

        $store = Mage::app()->getStore();
        $previousSmtpDisable = $store->getConfig('system/smtp/disable');
        $store->setConfig('system/smtp/disable', '1');
        try {
            $user->sendPasswordResetConfirmationEmail();
        } finally {
            $store->setConfig('system/smtp/disable', $previousSmtpDisable);
        }
    }
}
