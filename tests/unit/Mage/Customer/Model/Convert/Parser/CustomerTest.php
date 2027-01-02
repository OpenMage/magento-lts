<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Customer\Model\Convert\Parser;

use PHPUnit\Framework\Attributes\Group;
use Mage_Customer_Model_Convert_Parser_Customer as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Customer\Model\Convert\Parser\CustomerTrait;
use ReflectionMethod;

/**
 * The Dataflow customer export never writes the account's one-time tokens (password-reset token and
 * confirmation key), and still writes the password hash.
 */
final class CustomerTest extends OpenMageTest
{
    use CustomerTrait;

    #[Group('Model')]
    public function testUnparseSkipsAccountTokens(): void
    {
        $subject = new Subject();

        $skipped = (new ReflectionMethod($subject, '_getUnparseSkippedFields'))->invoke($subject);

        foreach (['rp_token', 'rp_token_created_at', 'rp_customer_id', 'confirmation', 'entity_id', 'created_at'] as $code) {
            self::assertContains($code, $skipped);
        }

        foreach (['password_hash', 'email', 'firstname'] as $code) {
            self::assertNotContains($code, $skipped);
        }
    }
}
