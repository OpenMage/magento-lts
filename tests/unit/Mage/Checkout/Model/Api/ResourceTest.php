<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Api;

use PHPUnit\Framework\Attributes\Group;
use Mage_Checkout_Model_Api_Resource;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Api\ResourceTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

final class ResourceTest extends OpenMageTest
{
    use ResourceTrait;

    /**
     * The cart APIs tell request data from a list by its key 0, which valid payment data and malformed
     * address data do not have: reading it raised "Undefined array key 0"
     *
     * @param class-string<Mage_Checkout_Model_Api_Resource> $class
     */
    #[DataProvider('providePrepareRequestData')]
    #[Group('Model')]
    public function testPrepareRequestDataRaisesNoWarning(string $class, string $method, mixed $data, mixed $expected): void
    {
        $subject = new $class();

        $errors = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$errors): bool {
            $errors[] = $errstr;
            return true;
        });

        try {
            $result = (new ReflectionMethod($subject, $method))->invoke($subject, $data);
        } finally {
            restore_error_handler();
        }

        self::assertSame($expected, $result);
        self::assertSame([], $errors);
    }
}
