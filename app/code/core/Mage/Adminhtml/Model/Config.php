<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Admin configuration model
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Model_Config extends Varien_Simplexml_Config
{
    /**
     * @var string
     */
    protected $_cacheId = 'mage_adminhtml_config_system_xml';

    /**
     * @var Mage_Core_Model_Config_Base
     */
    protected $_config;

    /**
     * @var Varien_Simplexml_Element
     */
    protected $_sections;

    /**
     * Tabs
     *
     * @var Varien_Simplexml_Element
     */
    protected $_tabs;

    /**
     * @param  string                   $sectionCode
     * @param  string                   $websiteCode
     * @param  string                   $storeCode
     * @return Varien_Simplexml_Element
     */
    public function getSections($sectionCode = null, $websiteCode = null, $storeCode = null)
    {
        if (empty($this->_sections)) {
            $this->_initSectionsAndTabs();
        }

        return $this->_sections;
    }

    /**
     * Retrieve tabs
     *
     * @return Varien_Simplexml_Element
     */
    public function getTabs()
    {
        if (empty($this->_tabs)) {
            $this->_initSectionsAndTabs();
        }

        return $this->_tabs;
    }

    public function __construct()
    {
        $this->_cacheChecksum = null;
        $this->setCache(Mage::app()->getCache());
        $this->setCacheTags([Mage_Core_Model_Config::CACHE_TAG]);
        $usesCache = Mage::app()->useCache('config');
        if (!$usesCache || !$this->loadCache()) {
            $this->_config = Mage::getConfig()->loadModulesConfiguration('system.xml')
                ->applyExtends();
            if ($usesCache) {
                $this->saveCache();
            }
        }
    }

    /**
     * @param  null|array                        $tags
     * @return $this|Mage_Adminhtml_Model_Config
     */
    #[Override]
    public function saveCache($tags = null)
    {
        if ($this->getCacheSaved()) {
            return $this;
        }

        $tags ??= $this->_cacheTags;

        $xmlString = $this->_config->getXmlString();
        $this->_saveCache($xmlString, $this->getCacheId(), $tags, $this->getCacheLifetime());
        $this->setCacheSaved(true);
        return $this;
    }

    /**
     * @return bool
     */
    #[Override]
    public function loadCache()
    {
        $xmlString = $this->_loadCache($this->getCacheId());
        $class = Mage::getConfig()->getModelClassName('core/config_base');
        $this->_config = new $class();
        libxml_use_internal_errors(true);
        if (!empty($xmlString) && $this->_config->loadString($xmlString)) {
            return true;
        }

        libxml_clear_errors();
        return false;
    }

    /**
     * Init modules configuration
     */
    protected function _initSectionsAndTabs()
    {
        $config = $this->_config;
        Mage::dispatchEvent('adminhtml_init_system_config', ['config' => $config]);
        $this->_sections = $config->getNode('sections');
        $this->_tabs = $config->getNode('tabs');
    }

    /**
     * @param  string                        $sectionCode
     * @param  string                        $websiteCode
     * @param  string                        $storeCode
     * @return Varien_Simplexml_Element|void
     */
    public function getSection($sectionCode = null, $websiteCode = null, $storeCode = null)
    {
        if ($sectionCode) {
            return  $this->getSections()->{$sectionCode};
        }

        if ($websiteCode) {
            return  $this->getSections()->{$websiteCode};
        }

        if ($storeCode) {
            return  $this->getSections()->{$storeCode};
        }
    }

    /**
     * @param  Varien_Simplexml_Element $node
     * @param  string                   $websiteCode
     * @param  string                   $storeCode
     * @param  bool                     $isField
     * @return bool
     */
    public function hasChildren($node, $websiteCode = null, $storeCode = null, $isField = false)
    {
        $showTab = false;
        if ($storeCode) {
            if (isset($node->show_in_store) && (int) $node->show_in_store) {
                $showTab = true;
            }
        } elseif ($websiteCode) {
            if (isset($node->show_in_website) && (int) $node->show_in_website) {
                $showTab = true;
            }
        } elseif (isset($node->show_in_default)) {
            if ((int) $node->show_in_default) {
                $showTab = true;
            }
        }

        if ($showTab) {
            if (isset($node->groups)) {
                foreach ($node->groups->children() as $children) {
                    if ($this->hasChildren($children, $websiteCode, $storeCode)) {
                        return true;
                    }
                }
            } elseif (isset($node->fields)) {
                foreach ($node->fields->children() as $children) {
                    if ($this->hasChildren($children, $websiteCode, $storeCode, true)) {
                        return true;
                    }
                }
            } else {
                return true;
            }
        }

        return false;
    }

    /**
     * Get translate module name
     *
     * @param  null|false|Varien_Simplexml_Element $sectionNode
     * @param  null|false|Varien_Simplexml_Element $groupNode
     * @param  null|false|Varien_Simplexml_Element $fieldNode
     * @return string
     */
    public function getAttributeModule($sectionNode = null, $groupNode = null, $fieldNode = null)
    {
        $moduleName = 'adminhtml';
        if (is_object($sectionNode) && method_exists($sectionNode, 'attributes')) {
            $sectionAttributes = $sectionNode->attributes();
            $moduleName = isset($sectionAttributes['module']) ? (string) $sectionAttributes['module'] : $moduleName;
        }

        if (is_object($groupNode) && method_exists($groupNode, 'attributes')) {
            $groupAttributes = $groupNode->attributes();
            $moduleName = isset($groupAttributes['module']) ? (string) $groupAttributes['module'] : $moduleName;
        }

        if (is_object($fieldNode) && method_exists($fieldNode, 'attributes')) {
            $fieldAttributes = $fieldNode->attributes();
            $moduleName = isset($fieldAttributes['module']) ? (string) $fieldAttributes['module'] : $moduleName;
        }

        return $moduleName;
    }

    /**
     * System configuration section, fieldset or field label getter
     *
     * @param  string $sectionName
     * @param  string $groupName
     * @param  string $fieldName
     * @return string
     */
    public function getSystemConfigNodeLabel($sectionName, $groupName = null, $fieldName = null)
    {
        $sectionName = trim($sectionName, '/');
        $path = '//sections/' . $sectionName;
        $groupNode = null;
        $fieldNode = null;
        $sectionNode = $this->_sections->xpath($path);
        if (is_string($groupName) && $groupName !== '') {
            $path .= '/groups/' . trim($groupName, '/');
            $groupNode = $this->_sections->xpath($path);
        }

        if (is_string($fieldName) && $fieldName !== '') {
            if (is_string($groupName) && $groupName !== '') {
                $path .= '/fields/' . trim($fieldName, '/');
                $fieldNode = $this->_sections->xpath($path);
            } else {
                Mage::throwException(Mage::helper('adminhtml')->__('The group node name must be specified with field node name.'));
            }
        }

        $moduleName = $this->getAttributeModule($sectionNode, $groupNode, $fieldNode);
        $systemNode = $this->_sections->xpath($path);
        foreach ($systemNode as $node) {
            return Mage::helper($moduleName)->__((string) $node->label);
        }

        return '';
    }

    /**
     * Look for encrypted node entries in all system.xml files and return them
     *
     * @return array $paths
     */
    public function getEncryptedNodeEntriesPaths($explodePathToEntities = false)
    {
        $entities = [];
        $configSections = $this->getSections();
        if ($configSections) {
            foreach ($configSections->xpath('//sections/*/groups/*/fields/*/backend_model') as $node) {
                if ((string) $node === 'adminhtml/system_config_backend_encrypted') {
                    $section = $node->getParent()->getParent()->getParent()->getParent()->getParent()->getName();
                    $group   = $node->getParent()->getParent()->getParent()->getName();
                    $field   = $node->getParent()->getName();
                    $entities[] = ['section' => $section, 'group' => $group, 'field' => $field];
                }
            }
        }

        if ($explodePathToEntities) {
            return $entities;
        }

        $paths = [];
        foreach ($entities as $entity) {
            $paths[] = $entity['section'] . '/' . $entity['group'] . '/' . $entity['field'];
        }

        return array_values(array_unique(array_merge(
            $paths,
            $this->_getEncryptedConfigPathOverrides(),
            $this->_getEncryptedDefaultConfigPaths(),
        )));
    }

    /**
     * Look for encrypted fields at any depth of system.xml that store their value under an explicit
     * <config_path>, which the section/group/field scan above cannot see (nested groups, as in the
     * PayPal section, or a field redirected to another path).
     *
     * @return string[]
     */
    protected function _getEncryptedConfigPathOverrides(): array
    {
        $paths = [];
        $configSections = $this->getSections();
        if (!$configSections instanceof Varien_Simplexml_Element) {
            return $paths;
        }

        $xpath = '//sections//fields/*[backend_model="adminhtml/system_config_backend_encrypted"]/config_path';
        $nodes = $configSections->xpath($xpath);
        if (!is_array($nodes)) {
            return $paths;
        }

        foreach ($nodes as $node) {
            $path = trim((string) $node, '/');
            if ($path !== '') {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * Look for encrypted node entries in merged default configuration and return their config paths.
     *
     * @return string[]
     */
    protected function _getEncryptedDefaultConfigPaths(): array
    {
        $paths = [];
        $config = Mage::getConfig();
        $defaultConfig = $config instanceof Mage_Core_Model_Config ? $config->getNode('default') : false;
        if (!$defaultConfig instanceof Varien_Simplexml_Element) {
            return $paths;
        }

        $nodes = $defaultConfig->xpath('.//*[@backend_model="adminhtml/system_config_backend_encrypted"]');
        if (!is_array($nodes)) {
            return $paths;
        }

        foreach ($nodes as $node) {
            $path = $this->_getDefaultConfigNodePath($node);
            if ($path !== '') {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * Return a slash-delimited path for a node below the merged default config root.
     *
     * Usually section/group/field, but walk up to <default> rather than assume three levels.
     */
    protected function _getDefaultConfigNodePath(Varien_Simplexml_Element $node): string
    {
        $path = [];
        while ($node->getName() !== 'default') {
            array_unshift($path, $node->getName());
            // getParent() returns null above the document root, whatever its return type says
            $node = $node->getParent();
            if (!$node instanceof Varien_Simplexml_Element) {
                return '';
            }
        }

        return implode('/', $path);
    }
}
