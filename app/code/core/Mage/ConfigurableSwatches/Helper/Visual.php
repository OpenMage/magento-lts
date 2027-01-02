<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

class Mage_ConfigurableSwatches_Helper_Visual extends Mage_Core_Helper_Abstract
{
    protected $_moduleName = 'Mage_ConfigurableSwatches';

    /** @var array<int, array<string, array<int|string, array<string, string>>>> */
    private array $visuals = [];

    public function clearCache(int $attributeId): void
    {
        unset($this->visuals[$attributeId]);
    }

    /**
     * Load metadata once per store, without fetching image bytes. The editor needs both modes
     * so switching between them does not destroy an existing color or image.
     *
     * @return array<int|string, array<string, string>>
     */
    public function getMetadata(Mage_Catalog_Model_Resource_Eav_Attribute $attribute, ?string $mode = null): array
    {
        $id = (int) $attribute->getId();
        if ($id === 0) {
            return [];
        }

        $store = Mage::app()->getStore();
        $secure = Mage::app()->isCurrentlySecure();
        $key = $store->getId() . ':' . (int) $secure . ':' . $mode;
        if (isset($this->visuals[$id][$key])) {
            return $this->visuals[$id][$key];
        }

        $resource = Mage::getResourceModel('configurableswatches/option_visual');
        $metadata = $resource->getMetadata($id);
        if ($mode !== Mage_ConfigurableSwatches_Model_Option_Visual::MODE_IMAGE
            && !Mage::getSingleton('configurableswatches/option_visual')->hasExternalSource($attribute)
        ) {
            foreach ($resource->getLegacyColors($id) as $value => $color) {
                $metadata[$value]['color'] ??= $color;
            }
        }

        $urlStore = $store->isAdmin() ? Mage::app()->getDefaultStoreView() : $store;
        $visuals = [];
        foreach ($metadata as $value => $entry) {
            $optionMode = $mode;
            if ($mode === Mage_ConfigurableSwatches_Model_Option_Visual::MODE_MIXED) {
                // Older rows can already contain both assets. Prefer their existing image until a type is chosen.
                $optionMode = $entry['swatch_type'] ?? (isset($entry['image_version'])
                    ? Mage_ConfigurableSwatches_Model_Option_Visual::MODE_IMAGE
                    : Mage_ConfigurableSwatches_Model_Option_Visual::MODE_COLOR);
            } elseif ($mode === null && isset($entry['swatch_type'])) {
                $visuals[$value]['type'] = $entry['swatch_type'];
            }

            if (($optionMode === null || $optionMode === Mage_ConfigurableSwatches_Model_Option_Visual::MODE_COLOR)
                && isset($entry['color'])
                && Mage_ConfigurableSwatches_Model_Option_Visual::isColor($entry['color'])
            ) {
                $visuals[$value]['color'] = $entry['color'];
            }
            if (($optionMode === null || $optionMode === Mage_ConfigurableSwatches_Model_Option_Visual::MODE_IMAGE)
                && $urlStore !== null && isset($entry['image_version'], $entry['visual_id'])
            ) {
                $visuals[$value]['url'] = $urlStore->getUrl('configurableswatches/option/image', [
                    '_secure' => $secure,
                    '_nosid' => true,
                    '_store_to_url' => false,
                    'id' => $entry['visual_id'],
                    'version' => $entry['image_version'],
                ]);
            }
        }

        return $this->visuals[$id][$key] = $visuals;
    }

    /**
     * @return array<int|string, array<string, string>>
     */
    public function getVisuals(Mage_Catalog_Model_Resource_Eav_Attribute $attribute): array
    {
        $mode = $attribute->getData('swatch_mode');
        if (!in_array($mode, [
            Mage_ConfigurableSwatches_Model_Option_Visual::MODE_COLOR,
            Mage_ConfigurableSwatches_Model_Option_Visual::MODE_IMAGE,
            Mage_ConfigurableSwatches_Model_Option_Visual::MODE_MIXED,
        ], true) || !in_array($attribute->getFrontendInput(), ['select', 'multiselect'], true)) {
            return [];
        }
        return $this->getMetadata($attribute, $mode);
    }

    public function renderFilterVisual(Mage_Catalog_Model_Layer_Filter_Item $item): string
    {
        $filter = $item->getFilter();
        if (!$filter instanceof Mage_Catalog_Model_Layer_Filter_Attribute || !is_scalar($item->getValue())) {
            return '';
        }
        $attribute = $filter->getAttributeModel();
        if (!$attribute instanceof Mage_Catalog_Model_Resource_Eav_Attribute) {
            return '';
        }
        $visuals = $this->getVisuals($attribute);
        return $this->render($visuals[(string) $item->getValue()] ?? []);
    }

    public function renderProductVisuals(Mage_Catalog_Model_Product $product, string $code): ?string
    {
        $attribute = $product->getResource()->getAttribute($code);
        if (!$attribute instanceof Mage_Catalog_Model_Resource_Eav_Attribute) {
            return null;
        }
        $raw = $product->getData($code);
        if (!is_scalar($raw) && !is_array($raw)) {
            return null;
        }
        $visuals = $this->getVisuals($attribute);
        if ($visuals === []) {
            return null;
        }

        $values = is_array($raw) ? $raw : [$raw];
        if (is_string($raw) && $attribute->getFrontendInput() === 'multiselect') {
            $values = explode(',', $raw);
        }
        $selected = [];
        foreach ($values as $value) {
            if (!is_scalar($value)) {
                return null;
            }
            $selected[(string) $value] = true;
        }
        if (array_intersect_key($visuals, $selected) === []) {
            return null;
        }

        // Match the source order used by EAV, even when the stored IDs are in a different order.
        $options = Mage::getSingleton('configurableswatches/option_visual')->getSourceOptions($attribute);
        $options = array_intersect_key($options, $selected);
        if (count($options) !== count($selected)) {
            return null;
        }

        $output = Mage::helper('catalog/output');
        $labels = [];
        foreach ($options as $value => $label) {
            $labels[] = $this->render($visuals[$value] ?? []) . $output->productAttribute($product, $label, $code);
        }
        return implode(', ', $labels);
    }

    /**
     * @param array<string, string> $visual
     */
    public function render(array $visual): string
    {
        if (isset($visual['url'])) {
            return '<img src="' . $this->escapeUrl($visual['url']) . '" alt="" width="24" height="24"'
                . ' style="object-fit:contain;vertical-align:middle" /> ';
        }
        if (isset($visual['color']) && Mage_ConfigurableSwatches_Model_Option_Visual::isColor($visual['color'])) {
            return '<span aria-hidden="true" style="display:inline-block;width:1em;height:1em;'
                . 'border:1px solid currentColor;vertical-align:middle;background-color:'
                . $this->escapeHtml($visual['color']) . '"></span> ';
        }
        return '';
    }
}
