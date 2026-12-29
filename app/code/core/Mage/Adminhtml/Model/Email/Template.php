<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml email template model
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Model_Email_Template extends Mage_Core_Model_Email_Template
{
    /**
     * Xml path to email template nodes
     */
    public const XML_PATH_TEMPLATE_EMAIL = '//sections/*/groups/*/fields/*[source_model="adminhtml/system_config_source_email_template"]';

    /**
     * Collect all system config paths where current template is used as default
     *
     * @return array
     */
    public function getSystemConfigPathsWhereUsedAsDefault()
    {
        $templateCode = $this->getOrigTemplateCode();
        if (!$this->isDefaultTemplateCode($templateCode)) {
            return [];
        }

        $paths = [];
        Mage::getSingleton('adminhtml/config')->getSections();

        $defaultNode = Mage::getConfig()?->getNode('default');
        if (!$defaultNode instanceof Varien_Simplexml_Element) {
            return [];
        }

        // find section/group/field nodes whose value is $templateCode, comparing values in PHP
        // rather than building a query over the config tree from the code
        foreach ($defaultNode->children() as $sectionName => $sectionNode) {
            foreach ($sectionNode->children() as $groupName => $groupNode) {
                foreach ($groupNode->children() as $fieldName => $fieldNode) {
                    if (!$fieldNode->hasChildren() && (string) $fieldNode === $templateCode) {
                        $paths[] = ['path' => implode('/', [$sectionName, $groupName, $fieldName])];
                    }
                }
            }
        }

        return $paths;
    }

    /**
     * Check that a code is the id of a default email template declared in config (global/template/email)
     *
     * @param  mixed $templateCode
     * @return bool
     */
    public function isDefaultTemplateCode($templateCode)
    {
        return is_string($templateCode)
            && $templateCode !== ''
            && array_key_exists($templateCode, self::getDefaultTemplates());
    }

    /**
     * Collect all system config paths where current template is currently used
     *
     * @return array
     */
    public function getSystemConfigPathsWhereUsedCurrently()
    {
        $templateId = $this->getId();
        if (!$templateId) {
            return [];
        }

        $paths = [];
        $configSections = Mage::getSingleton('adminhtml/config')->getSections();

        // look for node entries in all system.xml that use source_model=adminhtml/system_config_source_email_template
        // they are will be templates, what we try find
        $sysCfgNodes = $configSections->xpath(self::XML_PATH_TEMPLATE_EMAIL);
        if (!is_array($sysCfgNodes)) {
            return [];
        }

        foreach ($sysCfgNodes as $fieldNode) {
            $groupNode = $fieldNode->getParent()->getParent();
            $sectionNode = $groupNode->getParent()->getParent();

            // create email template path in system.xml
            $sectionName = $sectionNode->getName();
            $groupName = $groupNode->getName();
            $fieldName = $fieldNode->getName();

            $paths[] = implode('/', [$sectionName, $groupName, $fieldName]);
        }

        $configData = $this->_getResource()->getSystemConfigByPathsAndTemplateId($paths, $templateId);
        if (!$configData) {
            return [];
        }

        return $configData;
    }

    /**
     * Delete current usage
     *
     * @return $this
     */
    #[Override]
    protected function _afterDelete()
    {
        $paths = $this->getSystemConfigPathsWhereUsedCurrently();
        foreach ($paths as $path) {
            $configDataCollection = Mage::getModel('core/config_data')
                ->getCollection()
                ->addFieldToFilter('scope', $path['scope'])
                ->addFieldToFilter('scope_id', $path['scope_id'])
                ->addFieldToFilter('path', $path['path']);
            foreach ($configDataCollection as $configItem) {
                $configItem->delete();
            }
        }

        return parent::_afterDelete();
    }
}
