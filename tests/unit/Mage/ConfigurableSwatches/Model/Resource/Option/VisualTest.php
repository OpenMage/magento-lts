<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ConfigurableSwatches\Model\Resource\Option;

use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Exception;
use Mage_Core_Model_App_Area;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Varien_Db_Adapter_Pdo_Mysql;

/**
 * Exercise the real admin events and EAV resource without leaking the admin area or fixture data.
 */
#[Group('Mage_ConfigurableSwatches')]
#[RunTestsInSeparateProcesses]
final class VisualTest extends OpenMageTest
{
    private Varien_Db_Adapter_Pdo_Mysql $adapter;

    protected function setUp(): void
    {
        parent::setUp();
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        if (!$adapter instanceof Varien_Db_Adapter_Pdo_Mysql) {
            self::markTestSkipped('Needs a MySQL database connection.');
        }
        Mage::app()->loadAreaPart(Mage_Core_Model_App_Area::AREA_ADMINHTML, Mage_Core_Model_App_Area::PART_EVENTS);
        $this->adapter = $adapter;
        $this->adapter->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->adapter)) {
            $this->adapter->rollBack();
        }
        // Restore PHPUnit's handler in the isolated process after Mage::app().
        $handler = set_error_handler(static fn(): bool => false);
        restore_error_handler();
        if ($handler === 'mageCoreErrorHandler') {
            restore_error_handler();
        }
        parent::tearDown();
    }

    public function testNewOptionsKeepTheirColorsWhenRenamedAndLoseThemWhenDeleted(): void
    {
        $entity = Mage::getSingleton('eav/config')->getEntityType(Mage_Catalog_Model_Product::ENTITY);
        $attribute = Mage::getModel('catalog/resource_eav_attribute');
        $attribute->setData([
            'entity_type_id' => $entity->getId(),
            'attribute_code' => 'visual_test_' . bin2hex(random_bytes(4)),
            'frontend_label' => ['Material'],
            'frontend_input' => 'multiselect',
            'backend_type' => 'varchar',
            'is_user_defined' => 1,
            'option' => [
                'value' => ['option_0' => ['Oak'], 'option_1' => ['Pine']],
                'order' => ['option_0' => 1, 'option_1' => 2],
            ],
            'visual_option' => [
                'mode' => 'color',
                'rows' => ['option_1' => ['color' => '#FFFFFF'], 'option_0' => ['color' => '#000000']],
            ],
        ])->save();

        $resource = Mage::getResourceModel('configurableswatches/option_visual');
        $helper = Mage::helper('configurableswatches/visual');
        $attributeId = (int) $attribute->getId();
        $saved = Mage::getModel('catalog/resource_eav_attribute')->load($attributeId);
        self::assertSame('color', $saved->getData('swatch_mode'));
        $options = array_flip(Mage::getModel('configurableswatches/option_visual')->getSourceOptions($saved));
        $oak = $options['Oak'];
        $pine = $options['Pine'];
        self::assertSame('#000000', $helper->getVisuals($saved)[$oak]['color']);
        self::assertSame('#ffffff', $helper->getVisuals($saved)[$pine]['color']);

        $code = $saved->getAttributeCode();
        $product = Mage::getModel('catalog/product')->setData($code, $pine . ',' . $oak);
        $html = $helper->renderProductVisuals($product, $code);
        self::assertNotNull($html);
        self::assertMatchesRegularExpression('/#000000.*Oak, .*#ffffff.*Pine/', $html);

        $filter = Mage::getModel('catalog/layer_filter_attribute')->setAttributeModel($saved);
        $item = Mage::getModel('catalog/layer_filter_item')->setFilter($filter)->setValue((string) $oak);
        self::assertStringContainsString('#000000', $helper->renderFilterVisual($item));
        $saved->setData('swatch_mode', 'none');
        self::assertSame('', $helper->renderFilterVisual($item));

        $saved->setData('option', ['value' => [$oak => ['Walnut'], $pine => ['Pine']], 'delete' => [$pine => '1']]);
        $saved->setData('visual_option', ['mode' => 'color'])->save();
        $remaining = $resource->getMetadata($attributeId);
        self::assertCount(1, $remaining);
        self::assertArrayNotHasKey($pine, $helper->getVisuals($saved));
        self::assertSame('#000000', $remaining[$oak]['color']);
    }

    public function testRemovingAnImageInvalidatesItsUrlAndKeepsTheColor(): void
    {
        $attribute = Mage::getModel('catalog/resource_eav_attribute')
            ->loadByCode(Mage_Catalog_Model_Product::ENTITY, 'country_of_manufacture');
        $resource = Mage::getResourceModel('configurableswatches/option_visual');
        $helper = Mage::helper('configurableswatches/visual');
        $attributeId = (int) $attribute->getId();
        $version = bin2hex(random_bytes(16));
        $image = '<svg xmlns="http://www.w3.org/2000/svg"><circle r="2"/></svg>';
        $resource->saveVisual($attributeId, 'IT', null, [
            'color' => '#ffffff',
            'image' => $image,
            'image_type' => 'image/svg+xml',
            'image_version' => $version,
        ]);
        $attribute->setData('swatch_mode', 'image');
        $metadata = $resource->getMetadata($attributeId)['IT'];
        $id = (int) $metadata['visual_id'];
        self::assertArrayNotHasKey('image', $metadata);
        self::assertSame(['image' => $image, 'image_type' => 'image/svg+xml'], $resource->getImage($id, $version));
        self::assertStringContainsString($version, $helper->getVisuals($attribute)['IT']['url']);

        $attribute->setData('visual_option', [
            'mode' => 'image',
            'rows' => ['source_0' => ['value' => 'IT', 'remove_image' => '1']],
        ])->save();
        self::assertArrayNotHasKey('IT', $helper->getVisuals($attribute));
        self::assertFalse($resource->getImage($id, $version));
        $attribute->setData('swatch_mode', 'color');
        self::assertSame(['color' => '#ffffff'], $helper->getVisuals($attribute)['IT']);
    }

    public function testMixedModeRendersOnlyTheChosenSampleForEachOption(): void
    {
        $attribute = Mage::getModel('catalog/resource_eav_attribute')
            ->loadByCode(Mage_Catalog_Model_Product::ENTITY, 'country_of_manufacture');
        $resource = Mage::getResourceModel('configurableswatches/option_visual');
        $helper = Mage::helper('configurableswatches/visual');
        $id = (int) $attribute->getId();
        $version = bin2hex(random_bytes(16));
        foreach (['IT', 'FR', 'DE', 'NL'] as $value) {
            $resource->saveVisual($id, $value, null, [
                'color' => '#ffffff',
                'image' => '<svg xmlns="http://www.w3.org/2000/svg"><circle r="2"/></svg>',
                'image_type' => 'image/svg+xml',
                'image_version' => $version,
            ]);
        }
        $attribute->setData('visual_option', [
            'mode' => 'mixed',
            'rows' => [
                'source_0' => ['value' => 'IT', 'type' => 'color', 'color' => '#AABbCc'],
                'source_1' => ['value' => 'FR', 'type' => 'image'],
                'source_2' => ['value' => 'DE', 'type' => 'none'],
            ],
        ])->save();
        $attribute->load($id);
        self::assertSame('mixed', $attribute->getData('swatch_mode'));
        $samples = $helper->getVisuals($attribute);
        self::assertSame(['color' => '#aabbcc'], $samples['IT']);
        self::assertStringContainsString($version, $samples['FR']['url']);
        self::assertArrayNotHasKey('color', $samples['FR']);
        self::assertArrayNotHasKey('DE', $samples);
        self::assertStringContainsString($version, $samples['NL']['url']);
        self::assertArrayNotHasKey('color', $samples['NL']);
        self::assertSame('color', $helper->getMetadata($attribute)['IT']['type']);
        self::assertSame('none', $helper->getMetadata($attribute)['DE']['type']);

        $attribute->setData('visual_option', [
            'mode' => 'mixed',
            'rows' => ['source_0' => ['value' => 'IT', 'type' => 'image']],
        ])->save();
        self::assertStringContainsString($version, $helper->getVisuals($attribute)['IT']['url']);
        self::assertArrayNotHasKey('color', $helper->getVisuals($attribute)['IT']);
        self::assertSame('#aabbcc', $helper->getMetadata($attribute)['IT']['color']);
    }

    public function testExternalSourceUsesItsRawValueAndRejectsAnUnknownValue(): void
    {
        $attribute = Mage::getModel('catalog/resource_eav_attribute')
            ->loadByCode(Mage_Catalog_Model_Product::ENTITY, 'country_of_manufacture');
        $attribute->setData('visual_option', [
            'mode' => 'color',
            'rows' => ['source_0' => ['value' => 'IT', 'color' => '#AABbCc']],
        ])->save();

        $helper = Mage::helper('configurableswatches/visual');
        self::assertSame('#aabbcc', $helper->getVisuals($attribute)['IT']['color']);
        $this->expectException(Mage_Core_Exception::class);
        Mage::getModel('configurableswatches/option_visual')->prepare($attribute, [
            'mode' => 'color',
            'rows' => ['source_0' => ['value' => 'unknown', 'color' => '#000000']],
        ]);
    }
}
