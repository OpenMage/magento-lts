<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Rule
 */

/**
 * @package    Mage_Rule
 */
class Mage_Rule_Block_Rule extends Mage_Core_Block_Abstract
{
    public function addStoreFields(Varien_Data_Form $form, Mage_Rule_Model_Abstract $rule): void
    {
        if (Mage::app()->isSingleStoreMode()) {
            return;
        }

        $helper = Mage::helper('rule');
        $texts = $rule->getStoreTexts();
        foreach (['name', 'description'] as $field) {
            $isName = $field === 'name';
            $fieldset = $form->addFieldset("store_{$field}_fieldset", [
                'legend' => $isName
                    ? $helper->__('Store View Specific Rule Names')
                    : $helper->__('Store View Specific Descriptions'),
                'comment' => $isName
                    ? $helper->__('Leave blank to use the default rule name.')
                    : $helper->__('Leave blank to use the default description.'),
                'table_class' => 'form-list stores-tree',
            ]);

            $renderer = $this->getLayout()->createBlock('adminhtml/store_switcher_form_renderer_fieldset');
            if ($renderer instanceof Varien_Data_Form_Element_Renderer_Interface) {
                $fieldset->setRenderer($renderer);
            }

            $this->addStoreTree($fieldset, $field, $texts, $rule->isReadonly());
        }
    }

    /**
     * @param array<int, array{name?: ?string, description?: ?string}> $texts
     */
    private function addStoreTree(
        Varien_Data_Form_Element_Fieldset $fieldset,
        string $field,
        array $texts,
        bool $readonly,
    ): void {
        $isName = $field === 'name';
        $options = $isName ? ['maxlength' => 255] : ['style' => 'height: 100px;'];
        foreach (Mage::getSingleton('adminhtml/system_store')->getStoresStructure() as $websiteId => $website) {
            $fieldset->addField("w_{$websiteId}_{$field}", 'note', [
                'label' => $website['label'],
                'fieldset_html_class' => 'website',
            ]);
            foreach ($website['children'] as $groupId => $group) {
                $fieldset->addField("sg_{$groupId}_{$field}", 'note', [
                    'label' => $group['label'],
                    'fieldset_html_class' => 'store-group',
                ]);
                foreach ($group['children'] as $storeId => $store) {
                    $value = $texts[$storeId][$field] ?? '';
                    $fieldset->addField("store_{$field}_{$storeId}", $isName ? 'text' : 'textarea', [
                        'name' => "store_texts[{$storeId}][{$field}]",
                        'label' => $store['label'],
                        'value' => is_string($value) ? $value : '',
                        'fieldset_html_class' => 'store',
                        'disabled' => $readonly,
                    ] + $options);
                }
            }
        }
    }
}
