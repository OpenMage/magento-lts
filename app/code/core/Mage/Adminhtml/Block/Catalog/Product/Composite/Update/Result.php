<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml block for result of catalog product composite update
 * Forms response for a popup window for a case when form is directly submitted
 * for single item
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Catalog_Product_Composite_Update_Result extends Mage_Core_Block_Template
{
    /**
     * Name of the variable the configure popup reads when the request gives none or an invalid one
     */
    public const DEFAULT_JS_VAR_NAME = 'iFrameResponse';

    /**
     * Forms script response
     *
     * The configure popup inserts the message as HTML. It is usually an exception message, which can contain
     * product data such as a custom option title, so it is purified like session messages: the simple markup
     * these messages use is kept, scripts and event handlers are removed.
     *
     * @return string
     */
    #[Override]
    protected function _toHtml()
    {
        /** @var Varien_Object $updateResult */
        $updateResult = Mage::registry('composite_update_result');
        $result = $updateResult->getData();
        if (isset($result['message'])) {
            $result['message'] = $this->purifyMessage($result['message']);
        }

        /** @var Mage_Adminhtml_Helper_Js $jsHelper */
        $jsHelper = Mage::helper('adminhtml/js');
        $jsVarname = $updateResult->getJsVarName();
        if (!$jsHelper->isJsVarName($jsVarname)) {
            $jsVarname = self::DEFAULT_JS_VAR_NAME;
            $result['js_var_name'] = $jsVarname;
        }

        $resultJson = Mage::helper('core')->jsonEncode($result);
        return $jsHelper->getScript(sprintf('var %s = %s', $jsVarname, $resultJson));
    }

    /**
     * Purify a result message for insertion as HTML
     *
     * @param mixed $message
     */
    public function purifyMessage($message): string
    {
        /** @var Mage_Core_Model_Purifier_Message $purifier */
        $purifier = Mage::getSingleton('core/purifier_message');
        return $purifier->purify(is_scalar($message) ? (string) $message : '');
    }
}
