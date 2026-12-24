<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Catalog\Product\Edit\Tab\Super;

use DOMDocument;
use Mage;
use Mage_Adminhtml_Block_Catalog_Product_Edit_Tab_Super_Config as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Catalog\Product\Edit\Tab\Super\ConfigTrait;

final class ConfigTest extends OpenMageTest
{
    use ConfigTrait;

    public function testAttributeSelectDistinguishesMatchingLabelsAndKeepsOptionIds(): void
    {
        $subject = $this->createPartialMock(Subject::class, ['getLayout']);
        $subject->method('getLayout')->willReturn(Mage::app()->getLayout());
        $attributes = [];
        foreach ([11 => 'size_10', 12 => 'size_2'] as $id => $code) {
            $attributes[$id] = Mage::getModel('catalog/resource_eav_attribute')
                ->setAttributeCode($code)->setStoreLabel('Size & <fit>');
        }

        $html = $subject->getAttributeSelectHtml($attributes);
        self::assertNotSame('', $html);
        $document = new DOMDocument();
        self::assertTrue($document->loadHTML($html));
        $options = [];
        foreach ($document->getElementsByTagName('option') as $option) {
            $options[$option->getAttribute('value')] = $option->textContent;
        }

        self::assertSame([
            '' => Mage::helper('catalog')->__('-- Please Select --'),
            12 => 'Size & <fit> (size_2)',
            11 => 'Size & <fit> (size_10)',
        ], $options);
    }
}
