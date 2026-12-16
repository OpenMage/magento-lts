<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper;

use Generator;
use Mage;
use Mage_Core_Helper_Validate as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Validator\Constraints\Email;

final class BidiValidationTest extends OpenMageTest
{
    /** @return Generator<string, array{string}> */
    public static function provideControls(): Generator
    {
        foreach ([0x061C, 0x200E, 0x200F, 0x202A, 0x202B, 0x202C, 0x202D, 0x202E, 0x2066, 0x2067, 0x2068, 0x2069] as $code) {
            yield sprintf('U+%04X', $code) => [mb_chr($code)];
        }
    }

    #[DataProvider('provideControls')]
    public function testRejectsDirectionalControls(string $mark): void
    {
        $validator = new Subject();
        foreach ([
            $mark . 'user@example.com',
            'us' . $mark . 'er@example.com',
            'user@exam' . $mark . 'ple.com',
            'user@example.com' . $mark,
        ] as $email) {
            $errors = $validator->validateEmail($email, message: 'Invalid address');
            self::assertCount(1, $errors);
            self::assertSame('Invalid address', $errors->get(0)->getMessage());
            self::assertSame($email, $errors->get(0)->getInvalidValue());
        }

        self::assertCount(1, $validator->validateEmail($mark . 'user@example.com', mode: Email::VALIDATION_MODE_HTML5));
        self::assertCount(1, $validator->validateNotEmpty(" $mark\t$mark"));
        self::assertFalse($validator->isValid($mark, $validator->getContraintsByType('NoEmpty')));
        self::assertCount(0, $validator->validateNotEmpty("Example $mark שלום"));
    }

    public function testPreservesExistingRules(): void
    {
        $validator = new Subject();
        self::assertCount(0, $validator->validateEmail('user+shop@example.com'));
        self::assertCount(0, $validator->validateEmail(' user@example.com ', normalizer: 'trim'));
        self::assertCount(0, $validator->validateEmail('user@localhost', options: ['mode' => Email::VALIDATION_MODE_HTML5_ALLOW_NO_TLD]));
        self::assertCount(1, $validator->validateEmail('user@'));
        self::assertCount(1, $validator->validateEmail("user\u{200F}@", message: 'Invalid address'));
        self::assertCount(0, $validator->validateEmailSenderName('متجر المثال'));
        self::assertCount(1, $validator->validateEmailSenderName("Shop\tName"));
        self::assertCount(1, $validator->validateEmail(''));
        self::assertCount(0, $validator->validateNotEmpty('0'));
        self::assertCount(0, $validator->validateNotEmpty(null, allowNull: true));
        self::assertCount(1, $validator->validateNotEmpty(' ', normalizer: 'trim'));
    }

    public function testPostcodeIsCheckedEvenWhenOptional(): void
    {
        $field = Mage::getModel('customer/attribute_data_postcode');
        $attribute = Mage::getSingleton('eav/config')->getAttribute('customer_address', 'postcode');
        self::assertNotFalse($attribute);
        $field->setAttribute($attribute);
        $field->setExtractedData(['country_id' => 'IE']);
        self::assertTrue($field->validateValue(''));
        self::assertIsArray($field->validateValue("D02\u{200F} X285"));

        $field->setExtractedData(['country_id' => 'GB']);
        self::assertTrue($field->validateValue('SW1A 1AA'));
        self::assertIsArray($field->validateValue("SW1A\u{200F} 1AA"));
    }

    public function testAddressValidationChecksPostcodeAndRequiredPhone(): void
    {
        $address = Mage::getModel('customer/address')->setData([
            'firstname' => 'أحمد',
            'lastname' => 'Example',
            'street' => '1 Example Street',
            'city' => 'London',
            'country_id' => 'GB',
            'postcode' => 'SW1A 1AA',
            'telephone' => '+44 20 7946 0000',
        ]);
        self::assertTrue($address->validate());
        $address->setPostcode("SW1A\u{200F} 1AA");
        self::assertIsArray($address->validate());
        $address->setPostcode('SW1A 1AA')->setTelephone("\u{200E}");
        self::assertIsArray($address->validate());
    }

    public function testRequiredCustomerAttributes(): void
    {
        $form = Mage::getModel('customer/form')
            ->setFormCode('customer_account_create')
            ->setEntity(Mage::getModel('customer/customer'));
        $data = ['firstname' => 'أحمد', 'lastname' => 'Example', 'email' => 'user@example.com'];
        self::assertTrue($form->validateData($data));

        self::assertIsArray($form->validateData(['firstname' => "\u{200F}"] + $data));
        self::assertIsArray($form->validateData(['email' => "\u{200F}user@example.com"] + $data));
    }
}
