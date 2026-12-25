<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

declare(strict_types=1);

class Mage_Catalog_Model_Product_Type_Configurable_AttributeEditor
{
    public const XML_PATH_ALLOW_ATTRIBUTE_CHANGES = 'catalog/configurable/allow_attribute_changes';

    /**
     * @return array{version: string, choices: array<string, array<int, Mage_Catalog_Model_Resource_Eav_Attribute>>}|array{}
     */
    public function getFormData(Mage_Catalog_Model_Product $product): array
    {
        if (!Mage::getStoreConfigFlag(self::XML_PATH_ALLOW_ATTRIBUTE_CHANGES)
            || !$product->isConfigurable() || $product->getId() === null
            || $product->getStoreId() !== Mage_Core_Model_App::ADMIN_STORE_ID
            || $product->isReadonly() || $product->getCompositeReadonly()
            || $product->getConfigurableReadonly() || $product->getAttributesConfigurationReadonly()
        ) {
            return [];
        }

        /** @var Mage_Catalog_Model_Product_Type_Configurable $type */
        $type = $product->getTypeInstance();
        $rows = $type->getConfigurableAttributesAsArray();
        if (!isset($rows[0]['id'])) {
            return [];
        }

        $used = $type->getUsedProductAttributes();
        $choices = ['remove' => $used, 'add' => []];
        foreach ($type->getSetAttributes() as $attribute) {
            $id = (int) $attribute->getId();
            if (!isset($used[$id]) && $type->canUseAttribute($attribute)) {
                $choices['add'][$id] = $attribute;
            }
        }

        // A stale grid must not overwrite associations or prices changed by another editor.
        $ids = $type->getUsedProductIds();
        sort($ids, SORT_NUMERIC);

        return ['version' => hash('sha256', serialize([$ids, $rows])), 'choices' => $choices];
    }

    /**
     * Validate the final selection before changing the product. Only explicit removals may delete a row.
     */
    public function prepare(Mage_Catalog_Model_Product $product, mixed $changes, mixed $version = null): void
    {
        /** @var Mage_Catalog_Model_Product_Type_Configurable $type */
        $type = $product->getTypeInstance();
        if ($changes === null) {
            // An ordinary price/label edit must not change the selection through the hidden JSON.
            $this->getCurrentData($type, $product->getConfigurableAttributesData());

            return;
        }

        $form = $this->getFormData($product);
        $links = $product->getConfigurableProductsData();
        if ($form === [] || !is_array($changes) || $changes === []
            || !$product->getCanSaveConfigurableAttributes() || !is_array($links)
        ) {
            Mage::throwException(Mage::helper('catalog')->__('Configurable attributes cannot be changed for this product.'));
        }

        if ($version !== $form['version']) {
            Mage::throwException(Mage::helper('catalog')->__('The attributes or associated products have changed. Reload the product and try again.'));
        }

        $data = $this->getCurrentData($type, $product->getConfigurableAttributesData());
        $selected = $this->getSelection($form['choices'], $changes);

        // The grid omits linked products missing a current attribute. Never silently drop those links.
        if (array_diff($type->getUsedProductCollection()->getAllIds(), $type->getUsedProductIds()) !== []) {
            Mage::throwException(Mage::helper('catalog')->__('Some associated products are missing from the grid. Check their required options and attribute values.'));
        }

        $values = $this->validateCombinations($product, $selected, array_keys($links));

        foreach ($type->getConfigurableAttributes() as $attribute) {
            $id = $attribute->getAttributeId();
            if (($changes[$id] ?? null) === 'remove') {
                $attribute->isDeleted(true);
                unset($data[$id]);
            }
        }

        $position = (int) max([-1, ...array_column($data, 'position')]) + 1;
        foreach (array_diff_key($selected, $data) as $id => $attribute) {
            $product->setData($attribute->getAttributeCode());
            $data[$id] = [
                'attribute_id' => $id,
                'position' => $position++,
                'label' => $attribute->getStoreLabel(),
                'use_default' => 1,
                'values' => $values[$id] ?? [],
            ];
        }

        $product->setConfigurableAttributesData(array_values($data));
        $product->setIsRelationsChanged(true);
    }

    /**
     * @param  array<string, array<int, Mage_Catalog_Model_Resource_Eav_Attribute>> $choices
     * @param  array<int|string, mixed>                                             $changes
     * @return array<int, Mage_Catalog_Model_Resource_Eav_Attribute>
     */
    private function getSelection(array $choices, array $changes): array
    {
        $selected = $choices['remove'];
        foreach ($changes as $id => $action) {
            if (!is_int($id) || !is_string($action) || !isset($choices[$action][$id])) {
                Mage::throwException(Mage::helper('catalog')->__('The attribute selection is invalid. Reload the product and try again.'));
            }

            if ($action === 'remove') {
                unset($selected[$id]);
            } else {
                $selected[$id] = $choices['add'][$id];
            }
        }

        if ($selected === []) {
            Mage::throwException(Mage::helper('catalog')->__('Please select one or more attributes.'));
        }

        return $selected;
    }

    /**
     * The price and label fields must still describe the saved rows, even on a stale form.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getCurrentData(Mage_Catalog_Model_Product_Type_Configurable $type, mixed $rows): array
    {
        $expected = [];
        foreach ($type->getConfigurableAttributes() as $attribute) {
            if ($attribute->getId() !== null) {
                $expected[$attribute->getAttributeId()] = (string) $attribute->getId();
            }
        }

        // The initial selection only has temporary rows.
        if ($expected === []) {
            return [];
        }

        $data = [];
        $error = Mage::helper('catalog')->__('The attribute selection is invalid. Reload the product and try again.');
        foreach ((array) $rows as $row) {
            $id = $row['attribute_id'] ?? null;
            if ((!is_int($id) && !is_string($id)) || !isset($expected[$id])
                || (!is_int($row['id'] ?? null) && !is_string($row['id'] ?? null))
                || (string) $row['id'] !== $expected[$id]
            ) {
                Mage::throwException($error);
            }

            unset($expected[$id]);
            $data[(int) $id] = $row;
        }

        if ($expected !== []) {
            Mage::throwException($error);
        }

        return $data;
    }

    /**
     * Read the actual option IDs in one collection, including newly linked products.
     *
     * @param  Mage_Catalog_Model_Resource_Eav_Attribute[]  $attributes
     * @param  list<int|string>                             $ids
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function validateCombinations(Mage_Catalog_Model_Product $product, array $attributes, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $allowedTypes = Mage::helper('catalog/product_configuration')->getConfigurableAllowedTypes();
        $children = $product->getCollection()->addIdFilter($ids)
            ->addFieldToFilter('type_id', ['in' => array_keys((array) $allowedTypes)])
            ->addFieldToFilter('attribute_set_id', $product->getAttributeSetId())
            ->addFilterByRequiredOptions();
        $options = [];
        foreach ($attributes as $id => $attribute) {
            $children->addAttributeToSelect($attribute->getAttributeCode());
            $options[$id] = array_column($attribute->getFrontend()->getSelectOptions(), 'value', 'value');
        }

        if (array_diff($ids, array_keys($children->getItems())) !== []) {
            Mage::throwException(Mage::helper('catalog')->__('Check the associated products and try again.'));
        }

        $seen = [];
        $values = [];
        $helper = Mage::helper('catalog');
        foreach ($children as $child) {
            $combination = [];
            foreach ($attributes as $id => $attribute) {
                $value = $child->getData($attribute->getAttributeCode());
                if ((int) $value <= 0 || !isset($options[$id][$value])) {
                    Mage::throwException($helper->__(
                        'Set a valid value for "%s" on SKU "%s" before saving.',
                        $helper->escapeHtml($attribute->getFrontendLabel()),
                        $helper->escapeHtml($child->getSku()),
                    ));
                }

                $combination[] = $value;
                $values[$id][$value] = ['value_index' => $value, 'pricing_value' => null, 'is_percent' => 0];
            }

            $key = implode('-', $combination);
            if (isset($seen[$key])) {
                Mage::throwException($helper->__(
                    'SKUs "%s" and "%s" have the same combination. Keep another attribute or change the associated products.',
                    $helper->escapeHtml($seen[$key]),
                    $helper->escapeHtml($child->getSku()),
                ));
            }

            $seen[$key] = $child->getSku();
        }

        return $values;
    }
}
