<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ImportExport\Model\Export\Entity;

use PHPUnit\Framework\Attributes\Group;
use Mage_Customer_Model_Attribute;
use Mage_Customer_Model_Resource_Attribute_Collection;
use Mage_ImportExport_Model_Export_Entity_Customer as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\ImportExport\Model\Export\Entity\CustomerTrait;

/**
 * The customer export never writes or filters on the account's one-time tokens (password-reset token and
 * confirmation key), whatever their attribute flags, and still exports the password hash.
 */
final class CustomerTest extends OpenMageTest
{
    use CustomerTrait;

    #[Group('Model')]
    public function testFilterAttributeCollectionDropsAccountTokens(): void
    {
        $codes = [
            'email', 'firstname', 'created_at', 'password_hash', 'default_billing',
            'rp_token', 'rp_token_created_at', 'rp_customer_id', 'confirmation',
        ];

        $collection = $this->createPartialMock(Mage_Customer_Model_Resource_Attribute_Collection::class, ['load']);
        $collection->method('load')->willReturnSelf();
        foreach ($codes as $id => $code) {
            $collection->addItem(new Mage_Customer_Model_Attribute(['attribute_id' => $id + 1, 'attribute_code' => $code]));
        }

        $subject = $this->getMockBuilder(Subject::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $subject->filterAttributeCollection($collection);

        $remaining = [];
        foreach ($collection as $attribute) {
            $remaining[] = $attribute->getAttributeCode();
        }

        self::assertSame(['email', 'firstname', 'created_at', 'password_hash'], $remaining);
        $createdAt = $collection->getItemById(3);
        self::assertInstanceOf(Mage_Customer_Model_Attribute::class, $createdAt);
        self::assertSame('datetime', $createdAt->getBackendType());
    }
}
