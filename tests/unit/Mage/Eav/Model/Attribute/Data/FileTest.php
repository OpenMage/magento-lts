<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Model\Attribute\Data;

use Mage_Customer_Model_Address;
use Mage_Customer_Model_Attribute;
use Mage_Eav_Model_Attribute_Data_File as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Attribute\Data\FileTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class FileTest extends OpenMageTest
{
    use FileTrait;

    /**
     * A file attribute without an allow-list refuses the types a browser runs as an active document; an attribute
     * that lists such a type keeps accepting it.
     *
     * @covers Mage_Eav_Model_Attribute_Data_File::validateValue()
     * @group Model
     */
    #[DataProvider('provideUploadExtension')]
    public function testValidateValueRefusesActiveContentWithoutAllowList(string $fileName, ?string $allowList, string $expectedError): void
    {
        $attribute = new Mage_Customer_Model_Attribute();
        $attribute->setData([
            'attribute_code' => 'document',
            'store_label' => 'Document',
            'is_required' => 0,
            'validate_rules' => $allowList === null ? [] : ['file_extensions' => $allowList],
        ]);

        $subject = new Subject();
        $subject->setAttribute($attribute)->setEntity(new Mage_Customer_Model_Address());

        $result = $subject->validateValue([
            'name' => $fileName,
            'type' => 'application/octet-stream',
            'tmp_name' => __FILE__,
            'error' => UPLOAD_ERR_OK,
            'size' => 10,
        ]);

        self::assertSame([$expectedError], $result);
    }
}
