<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper;

use ErrorException;
use Iterator;
use Mage_Core_Helper_Validate as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Helper\ValidateTrait;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;

final class ValidateTest extends OpenMageTest
{
    use ValidateTrait;

    /**
     * @dataProvider provideEmail
     */
    public function testValidateEmailUsesHtml5ByDefault(string $value, bool $valid): void
    {
        $subject = new Subject();
        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }, E_USER_DEPRECATED);
        try {
            self::assertSame($valid, $subject->validateEmail($value)->count() === 0);
        } finally {
            restore_error_handler();
        }
    }

    public static function provideEmail(): Iterator
    {
        yield 'ordinary address' => ['customer@example.com', true];
        yield 'plus addressing' => ['customer+orders@example.com', true];
        yield 'missing domain' => ['customer@', false];
        yield 'missing at sign' => ['customer.example.com', false];
        yield 'empty address' => ['', false];
        yield 'spaces in local part' => ['first last@example.com', false];
    }

    public function testExplicitModeTakesPrecedenceOverOptions(): void
    {
        $subject = new Subject();
        self::assertCount(1, $subject->validateEmail(
            'customer@localhost',
            options: ['mode' => Email::VALIDATION_MODE_HTML5_ALLOW_NO_TLD],
            mode: Email::VALIDATION_MODE_HTML5,
        ));
    }

    public function testModeInOptionsIsPreserved(): void
    {
        $subject = new Subject();
        self::assertCount(0, $subject->validateEmail(
            'customer@localhost',
            options: ['mode' => Email::VALIDATION_MODE_HTML5_ALLOW_NO_TLD],
        ));
    }

    public function testOtherConstraintValidatorsRemainAvailable(): void
    {
        $subject = new Subject();
        self::assertCount(1, $subject->validate('abc', new Length(min: 4)));
        self::assertCount(0, $subject->validate('abcd', new Length(min: 4)));
    }
}
