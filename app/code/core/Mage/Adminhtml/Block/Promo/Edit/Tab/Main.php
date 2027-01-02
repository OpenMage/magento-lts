<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

abstract class Mage_Adminhtml_Block_Promo_Edit_Tab_Main extends Mage_Adminhtml_Block_Widget_Form implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    protected function addStoreFields(Varien_Data_Form $form, Mage_Rule_Model_Abstract $rule): void
    {
        if (Mage::app()->isSingleStoreMode()) {
            return;
        }

        $helper = Mage::helper('rule');
        $texts = $rule->getStoreTexts();
        $websites = Mage::getSingleton('adminhtml/system_store')->getStoresStructure();
        foreach (['name', 'description'] as $field) {
            $isName = $field === 'name';
            $fieldset = $form->addFieldset("store_{$field}_fieldset", [
                'legend' => $isName ? $helper->__('Store View Specific Rule Names') : $helper->__('Store View Specific Descriptions'),
                'comment' => $isName ? $helper->__('Leave blank to use the default rule name.') : $helper->__('Leave blank to use the default description.'),
                'table_class' => 'form-list stores-tree',
            ]);

            $renderer = $this->getLayout()->createBlock('adminhtml/store_switcher_form_renderer_fieldset');
            if ($renderer instanceof Varien_Data_Form_Element_Renderer_Interface) {
                $fieldset->setRenderer($renderer);
            }

            foreach ($websites as $websiteId => $website) {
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
                            'disabled' => $rule->isReadonly(),
                        ] + ($isName ? ['maxlength' => 255] : ['style' => 'height: 100px;']));
                    }
                }
            }
        }
    }
}
