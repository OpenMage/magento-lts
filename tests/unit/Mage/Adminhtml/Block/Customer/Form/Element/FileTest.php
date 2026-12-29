<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Customer\Form\Element;

use Mage;
use Mage_Adminhtml_Block_Customer_Form_Element_File as Subject;
use Mage_Adminhtml_Block_Customer_Form_Element_Image;
use Mage_Customer_Model_Attribute;
use Mage_Eav_Model_Entity_Type;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Customer\Form\Element\FileTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

final class FileTest extends OpenMageTest
{
    use FileTrait;

    /**
     * The viewfile URL names the entity type of an attribute that does not belong to the customer, so that the
     * file is read from the media directory of that entity type
     *
     * @covers Mage_Adminhtml_Block_Customer_Form_Element_File::getPreviewUrlParams()
     * @group Block
     * @param array<string, string> $expectedExtra
     */
    #[DataProvider('providePreviewUrlParams')]
    public function testPreviewUrlParamsNameTheEntityType(array $expectedExtra, ?string $entityTypeCode): void
    {
        $value = '/a/b/file.pdf';
        foreach ([Subject::class => 'file', Mage_Adminhtml_Block_Customer_Form_Element_Image::class => 'image'] as $class => $key) {
            $subject = new $class(['value' => $value]);
            if ($entityTypeCode !== null) {
                $attribute = $this->createPartialMock(Mage_Customer_Model_Attribute::class, ['getEntityType']);
                $attribute->method('getEntityType')->willReturn(
                    new Mage_Eav_Model_Entity_Type(['entity_type_code' => $entityTypeCode]),
                );
                $subject->setEntityAttribute($attribute);
            }

            self::assertSame(
                [$key => Mage::helper('core')->urlEncode($value)] + $expectedExtra,
                (new ReflectionMethod($subject, 'getPreviewUrlParams'))->invoke($subject, $key),
            );
        }
    }
}
