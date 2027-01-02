<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml sales order create newsletter block
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Sales_Order_Create_Load extends Mage_Core_Block_Template
{
    #[Override]
    protected function _toHtml()
    {
        $result = [];
        foreach ($this->getSortedChildren() as $name) {
            if (!$block = $this->getChild($name)) {
                $result[$name] = Mage::helper('sales')->__('Invalid block: %s.', $name);
            } else {
                $result[$name] = $block->toHtml();
            }
        }

        $resultJson = Mage::helper('core')->jsonEncode($result);
        $jsVarname = $this->getRequest()->getParam('as_js_varname');
        /** @var Mage_Adminhtml_Helper_Js $jsHelper */
        $jsHelper = Mage::helper('adminhtml/js');
        if ($jsHelper->isJsVarName($jsVarname)) {
            return $jsHelper->getScript(sprintf('var %s = %s', $jsVarname, $resultJson));
        }

        return $resultJson;
    }
}
