<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Customer\Helper;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Customer_Helper_Data as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Customer\Helper\DataTrait;

final class DataTest extends OpenMageTest
{
    use DataTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('customer/data');
    }

    #[Group('Helper')]
    public function testGenerateResetPasswordLinkToken(): void
    {
        $firstToken = self::$subject->generateResetPasswordLinkToken();
        $secondToken = self::$subject->generateResetPasswordLinkToken();

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $firstToken);
        self::assertNotSame($firstToken, $secondToken);
    }

    #[Group('Helper')]
    public function testGenerateResetPasswordLinkCustomerId(): void
    {
        $firstId = self::$subject->generateResetPasswordLinkCustomerId(1);
        $secondId = self::$subject->generateResetPasswordLinkCustomerId(1);

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $firstId);
        self::assertNotSame($firstId, $secondId);
    }

    #[Group('Helper')]
    public function testHashResetPasswordLinkToken(): void
    {
        $hash = self::$subject->hashResetPasswordLinkToken('0123456789abcdef0123456789abcdef');

        self::assertSame(hash('sha256', '0123456789abcdef0123456789abcdef'), $hash);
        self::assertTrue(self::$subject->isResetPasswordLinkTokenHash($hash));
    }

    #[Group('Helper')]
    #[DataProvider('provideIsResetPasswordLinkTokenHashData')]
    public function testIsResetPasswordLinkTokenHash(bool $expected, mixed $value): void
    {
        self::assertSame($expected, self::$subject->isResetPasswordLinkTokenHash($value));
    }

    /**
     * @return Generator<string, array{bool, mixed}>
     */
    public static function provideIsResetPasswordLinkTokenHashData(): Generator
    {
        yield 'sha256 hash' => [true, str_repeat('a1', 32)];
        yield 'token stored in clear before hashing' => [false, '0123456789abcdef0123456789abcdef'];
        yield 'empty' => [false, ''];
        yield 'null' => [false, null];
        yield 'not hex' => [false, str_repeat('g', 64)];
        yield 'too long' => [false, str_repeat('a', 65)];
    }

    #[Group('Helper')]
    public function testGetAccountTokenAttributeCodes(): void
    {
        self::assertSame(
            ['rp_token', 'rp_token_created_at', 'rp_customer_id', 'confirmation'],
            self::$subject->getAccountTokenAttributeCodes(),
        );
    }
}
