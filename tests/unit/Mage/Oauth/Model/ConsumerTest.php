<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Mage\Oauth\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Generator;
use Mage;
use Mage_Oauth_Model_Consumer as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class ConsumerTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('oauth/consumer');
    }

    /**
     * @param array<string, string> $data
     */
    #[Group('Model')]
    #[DataProvider('validateDataProvider')]
    public function testValidate(bool|string $expected, array $data): void
    {
        self::$subject->setData($data);

        if (is_string($expected)) {
            self::expectExceptionMessage($expected);
        }

        self::assertTrue(self::$subject->validate());
    }

    /**
     * @return Generator<string, list{bool|string, array<string, string>}, void, void>
     */
    public static function validateDataProvider(): Generator
    {
        $validData = [
            'key'    => str_repeat('x', 32),
            'secret' => str_repeat('x', 32),
        ];

        $error = 'This value should have exactly 32 characters.';

        yield 'valid' => [
            true,
            $validData,
        ];

        $data = $validData;
        $data['key'] = str_repeat('x', 3);
        yield 'invalid to short key' => [
            $error,
            $data,
        ];

        $data = $validData;
        $data['key'] = str_repeat('x', 33);
        yield 'invalid to long key' => [
            $error,
            $data,
        ];

        $data = $validData;
        $data['secret'] = str_repeat('x', 3);
        yield 'invalid to short secret' => [
            $error,
            $data,
        ];

        $data = $validData;
        $data['secret'] = str_repeat('x', 33);
        yield 'invalid to long secret' => [
            $error,
            $data,
        ];
    }
}
