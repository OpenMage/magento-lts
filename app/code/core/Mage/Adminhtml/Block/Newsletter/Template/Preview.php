<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml newsletter template preview block
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Newsletter_Template_Preview extends Mage_Adminhtml_Block_Widget
{
    #[Override]
    protected function _toHtml()
    {
        /** @var Mage_Newsletter_Model_Template $template */
        $template = Mage::getModel('newsletter/template');

        if ($id = (int) $this->getRequest()->getParam('id')) {
            $template->load($id);
        } else {
            $template->setTemplateType($this->getRequest()->getParam('type'));
            $template->setTemplateText($this->getRequest()->getParam('text'));
            $template->setTemplateStyles($this->getRequest()->getParam('styles'));
        }

        $template->setTemplateStyles(
            $this->maliciousCodeFilter((string) $template->getTemplateStyles()),
        );
        $template->setTemplateText(
            $this->maliciousCodeFilter($template->getTemplateText()),
        );

        $storeId = (int) $this->getRequest()->getParam('store_id');
        if (!$storeId) {
            $storeId = Mage::app()->getAnyStoreView()->getId();
        }

        Varien_Profiler::start('newsletter_template_proccessing');
        $vars = [];

        $vars['subscriber'] = Mage::getModel('newsletter/subscriber');
        $subscriberId = $this->_getSubscriberId();
        if ($subscriberId > 0) {
            $vars['subscriber']->load($subscriberId);
        }

        $template->emulateDesign($storeId);
        $templateProcessed = $template->getProcessedTemplate($vars, true);
        $template->revertDesign();

        if ($template->isPlain()) {
            $templateProcessed = '<pre>' . htmlspecialchars($templateProcessed) . '</pre>';
        }

        $templateProcessed = Mage::getSingleton('core/input_filter_maliciousCode')
            ->linkFilter($templateProcessed);

        Varien_Profiler::stop('newsletter_template_proccessing');

        return $templateProcessed;
    }

    /**
     * Get the id of the subscriber to render the preview for, or 0 for an empty subscriber
     *
     * The customer page's Newsletter tab sends the subscriber to show a newsletter as that subscriber received
     * it, and that tab needs Newsletter Subscribers. The template text can come from the request, so the
     * subscriber is loaded only for users with that permission. Otherwise a role with only Newsletter Templates
     * could read any subscriber's email address and confirmation code.
     *
     * @return int
     */
    protected function _getSubscriberId()
    {
        $subscriberId = (int) $this->getRequest()->getParam('subscriber');
        if ($subscriberId <= 0 || !Mage::getSingleton('admin/session')->isAllowed('newsletter/subscriber')) {
            return 0;
        }

        return $subscriberId;
    }
}
