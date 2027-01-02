<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ConfigurableSwatches\Model\Option;

use Iterator;
use Mage;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use Mage_ConfigurableSwatches_Helper_Data;
use Mage_Core_Exception;
use Mage_Eav_Model_Entity_Attribute_Source_Abstract;
use Mage_Eav_Model_Entity_Type;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('Mage_ConfigurableSwatches')]
final class VisualTest extends OpenMageTest
{
    private function createAttribute(string $input, string $entity = 'catalog_product'): Mage_Catalog_Model_Resource_Eav_Attribute
    {
        $type = $this->createMock(Mage_Eav_Model_Entity_Type::class);
        $type->method('getEntityTypeCode')->willReturn($entity);
        $attribute = $this->createPartialMock(Mage_Catalog_Model_Resource_Eav_Attribute::class, ['getEntityType']);
        $attribute->method('getEntityType')->willReturn($type);
        $attribute->setData('frontend_input', $input);
        $attribute->setData('option', ['value' => ['option_0' => ['Wool']]]);
        return $attribute;
    }

    public function testOnlyProductSelectsAreEligible(): void
    {
        $model = Mage::getModel('configurableswatches/option_visual');
        self::assertTrue($model->supports($this->createAttribute('select')));
        self::assertTrue($model->supports($this->createAttribute('multiselect')));
        self::assertFalse($model->supports($this->createAttribute('select', 'catalog_category')));
        self::assertFalse($model->supports($this->createAttribute('boolean')));
        self::assertFalse($model->supports($this->createAttribute('text')));
    }

    public function testLegacySwatchesOnlyApplyWithoutAnOverride(): void
    {
        $helper = $this->createPartialMock(Mage_ConfigurableSwatches_Helper_Data::class, ['getSwatchAttributeIds']);
        $helper->method('getSwatchAttributeIds')->willReturn(['42']);
        $attribute = Mage::getModel('catalog/resource_eav_attribute')->setId(42);
        self::assertTrue($helper->attrIsSwatchType($attribute));
        foreach (['none', 'image', 'color', 'mixed'] as $mode) {
            $attribute->setData('swatch_mode', $mode);
            self::assertFalse($helper->attrIsSwatchType($attribute));
            self::assertTrue($helper->isConfiguredSwatchAttribute($attribute->getId()));
        }
    }

    public function testSourceGroupsKeepZeroAndDistinctRawValues(): void
    {
        $source = $this->createMock(Mage_Eav_Model_Entity_Attribute_Source_Abstract::class);
        $source->method('getAllOptions')->willReturn([
            ['value' => '', 'label' => 'Choose'],
            ['value' => 0, 'label' => 'Zero'],
            ['value' => [['value' => 'IT', 'label' => 'Same'], ['value' => 'it', 'label' => 'Same']]],
        ]);
        $attribute = $this->createPartialMock(Mage_Catalog_Model_Resource_Eav_Attribute::class, ['getSource']);
        $attribute->method('getSource')->willReturn($source);
        $model = Mage::getModel('configurableswatches/option_visual');
        self::assertSame([0 => 'Zero', 'IT' => 'Same', 'it' => 'Same'], $model->getSourceOptions($attribute));
    }

    /**
     * @return Iterator<string, array{mixed}>
     */
    public static function provideInvalidInput(): Iterator
    {
        yield 'missing mode' => [[]];
        yield 'unsupported mode' => [['mode' => 'texture']];
        yield 'malformed rows' => [['mode' => 'color', 'rows' => 'unexpected']];
        yield 'unknown key' => [['mode' => 'color', 'rows' => [10 => ['color' => '#224466']]]];
        yield 'color array' => [['mode' => 'color', 'rows' => ['option_0' => ['color' => []]]]];
        yield 'invalid color' => [['mode' => 'color', 'rows' => ['option_0' => ['color' => '#123456;display:none']]]];
        yield 'missing mixed option type' => [['mode' => 'mixed', 'rows' => ['option_0' => ['color' => '#224466']]]];
        yield 'invalid mixed option type' => [['mode' => 'mixed', 'rows' => ['option_0' => ['type' => 'mixed']]]];
        yield 'missing upload' => [['mode' => 'image', 'rows' => ['option_0' => ['upload' => '1']]]];
    }

    #[DataProvider('provideInvalidInput')]
    public function testInvalidInputFailsBeforeSaving(mixed $input): void
    {
        $attribute = $this->createAttribute('multiselect');
        $this->expectException(Mage_Core_Exception::class);
        Mage::getModel('configurableswatches/option_visual')->prepare($attribute, $input);
    }

    public function testDisabledModeSkipsVisualData(): void
    {
        $attribute = $this->createAttribute('select');
        Mage::getModel('configurableswatches/option_visual')->prepare($attribute, [
            'mode' => 'none',
            'rows' => ['option_0' => ['upload' => '1']],
        ]);
        self::assertSame([], Mage::helper('configurableswatches/visual')->getVisuals($attribute));
    }
}
