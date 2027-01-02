<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

class Mage_ConfigurableSwatches_Model_Option_Visual
{
    public const MODE_NONE = 'none';
    public const MODE_COLOR = 'color';
    public const MODE_IMAGE = 'image';
    public const MODE_MIXED = 'mixed';

    /** @var array<int|string, array{value: ?string, visual: array<string, null|string>}> */
    private array $changes = [];

    public function supports(Mage_Eav_Model_Entity_Attribute_Abstract $attribute): bool
    {
        return $attribute instanceof Mage_Catalog_Model_Resource_Eav_Attribute
            && $attribute->getEntityType()->getEntityTypeCode() === Mage_Catalog_Model_Product::ENTITY
            && in_array($attribute->getFrontendInput(), ['select', 'multiselect'], true);
    }

    public function hasExternalSource(Mage_Catalog_Model_Resource_Eav_Attribute $attribute): bool
    {
        return (bool) $attribute->getId() && !($attribute->getSource() instanceof Mage_Eav_Model_Entity_Attribute_Source_Table);
    }

    /**
     * @return array<int|string, string>
     */
    public function getSourceOptions(Mage_Catalog_Model_Resource_Eav_Attribute $attribute): array
    {
        return $this->flattenOptions($attribute->getSource()->getAllOptions());
    }

    /**
     * @param  array<mixed>              $options
     * @return array<int|string, string>
     */
    private function flattenOptions(array $options): array
    {
        $values = [];
        foreach ($options as $option) {
            $value = $option['value'] ?? null;
            if (is_array($value)) {
                $values += $this->flattenOptions($value);
            } elseif ((is_string($value) || is_int($value)) && (string) $value !== '') {
                $values[$value] = (string) ($option['label'] ?? $value);
            }
        }
        return $values;
    }

    /**
     * Validate the whole submission before any option is written. A null mode preserves legacy behavior.
     */
    public function prepare(Mage_Catalog_Model_Resource_Eav_Attribute $attribute, mixed $input): void
    {
        $this->changes = [];
        if (!is_array($input) || !$this->supports($attribute)
            || !in_array($input['mode'] ?? null, [self::MODE_NONE, self::MODE_COLOR, self::MODE_IMAGE, self::MODE_MIXED, ''], true)
        ) {
            Mage::throwException(Mage::helper('configurableswatches')->__('Invalid option swatch mode.'));
        }

        $mode = $input['mode'];
        $attribute->setData('swatch_mode', $mode === '' ? null : $mode);
        if ($mode === '') {
            return;
        }

        $option = $attribute->getOption();
        if (is_array($option) && isset($option['swatch'])) {
            unset($option['swatch']);
            $attribute->setOption($option);
        }
        $rows = $input['rows'] ?? [];
        if ($mode === self::MODE_NONE || $rows === []) {
            return;
        }
        if (!is_array($rows)) {
            $this->invalidOption();
        }

        $external = $this->hasExternalSource($attribute);
        $sourceOptions = $external ? $this->getSourceOptions($attribute) : [];
        foreach ($rows as $key => $row) {
            if (!$external && ($option['delete'][$key] ?? false)) {
                continue;
            }
            if (!is_array($row)) {
                $this->invalidOption();
            }

            $value = null;
            if ($external) {
                $value = $row['value'] ?? null;
                if (!is_string($value) || strlen($value) > 255 || !isset($sourceOptions[$value])) {
                    $this->invalidOption();
                }
            } elseif (!isset($option['value'][$key])) {
                $this->invalidOption();
            }

            $optionMode = $mode;
            $visual = [];
            if ($mode === self::MODE_MIXED) {
                $optionMode = $row['type'] ?? null;
                if (!in_array($optionMode, [self::MODE_NONE, self::MODE_COLOR, self::MODE_IMAGE], true)) {
                    $this->invalidOption();
                }
                $visual['swatch_type'] = $optionMode;
            }

            if ($optionMode === self::MODE_COLOR && ($mode !== self::MODE_MIXED || array_key_exists('color', $row))) {
                $color = $row['color'] ?? null;
                if (!is_string($color) || ($color !== '' && !self::isColor($color))) {
                    Mage::throwException(Mage::helper('configurableswatches')->__('Invalid swatch color.'));
                }
                // An explicit empty color suppresses a legacy fallback for this option.
                $visual['color'] = strtolower($color);
            } elseif ($optionMode === self::MODE_IMAGE) {
                if (($row['remove_image'] ?? null) === '1') {
                    $visual += ['image' => null, 'image_type' => null, 'image_version' => null];
                } elseif (($row['upload'] ?? null) === '1') {
                    $visual += Mage::getModel('configurableswatches/option_image')->readUpload($key);
                }
            }
            if ($visual !== []) {
                $this->changes[$key] = ['value' => $value, 'visual' => $visual];
            }
        }
    }

    public static function isColor(string $color): bool
    {
        return preg_match('/^#[0-9a-f]{6}$/iD', $color) === 1;
    }

    /**
     * @param array<int|string, int> $optionIds database IDs indexed by the keys of option[value]
     */
    public function save(int $attributeId, array $optionIds): void
    {
        // EAV may also have deleted an option without any change to the remaining swatches.
        Mage::helper('configurableswatches/visual')->clearCache($attributeId);
        if ($this->changes === []) {
            return;
        }
        $resource = Mage::getResourceModel('configurableswatches/option_visual');
        foreach ($this->changes as $key => $change) {
            $optionId = $change['value'] === null ? ($optionIds[$key] ?? null) : null;
            $value = $change['value'] ?? $optionId;
            if ($value === null) {
                $this->invalidOption();
            }
            $resource->saveVisual($attributeId, (string) $value, $optionId, $change['visual']);
        }
    }

    private function invalidOption(): never
    {
        Mage::throwException(Mage::helper('configurableswatches')->__('Unknown option for this attribute.'));
    }
}
