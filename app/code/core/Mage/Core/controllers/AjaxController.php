<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

/**
 * Frontend ajax controller
 *
 * @package    Mage_Core
 */
class Mage_Core_AjaxController extends Mage_Core_Controller_Front_Action
{
    /**
     * Ajax action for inline translation
     *
     * The storefront writes storefront translations only: the area posted by the client is ignored (the helper
     * takes it from the current store), and the request needs the session's form key.
     *
     * @return void
     */
    public function translateAction()
    {
        $this->setFlag('', self::FLAG_NO_POST_DISPATCH, true);

        $request = $this->getRequest();
        $formKey = $request->getPost('form_key');
        if (!$request->isPost()
            || !is_string($formKey)
            || !Mage::getSingleton('core/session')->validateFormKey($formKey)
        ) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error' => true,
                'message' => $this->__('Invalid form key. Please refresh the page.'),
            ]));
            return;
        }

        $translation = $request->getPost('translate');
        if (!is_array($translation)) {
            $translation = [];
        }

        //filtering
        /** @var Mage_Core_Model_Input_Filter_MaliciousCode $filter */
        $filter = Mage::getModel('core/input_filter_maliciousCode');
        $translation = array_filter((array) $translation, is_array(...));
        foreach ($translation as &$item) {
            if (is_array($item) && isset($item['custom']) && is_string($item['custom'])) {
                $item['custom'] = $filter->filter($item['custom']);
            }
        }
        unset($item);

        $response = Mage::helper('core/translate')->apply($translation, Mage_Core_Model_App_Area::AREA_FRONTEND);
        $this->getResponse()->setBody($response);
    }
}
