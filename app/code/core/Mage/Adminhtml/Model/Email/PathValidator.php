<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Validator for Email Template
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Model_Email_PathValidator
{
    /**
     * A config path the validator can reason about: segments of letters, digits, underscore, dot
     * and hyphen. Varien_Simplexml_Element::descend() gives other syntax a meaning of its own (a
     * `node@attribute=value` segment selects by attribute, and `@x=` matches any node), so a path
     * that is not plain could resolve to an encrypted node while comparing unequal to its path.
     */
    public const PLAIN_PATH_PATTERN = '#^[A-Za-z0-9_.\-]+(?:/[A-Za-z0-9_.\-]+)*$#';

    /**
     * @var null|list<string>
     */
    protected $_encryptedPaths;

    /**
     * Returns true if and only if $value meets the validation requirements
     * If $value fails validation, then this method returns false
     *
     * @param  mixed $value
     * @return bool
     */
    public function isValid($value)
    {
        $pathNode = is_array($value) ? array_shift($value) : $value;

        return $this->isEncryptedNodePath($pathNode);
    }

    /**
     * Return bool after checking the encrypted model in the path to config node
     *
     * A parent of an encrypted path counts as encrypted too: getConfig() on a group returns an
     * array of its children with encrypted values already decrypted. A path that is not plain (see
     * PLAIN_PATH_PATTERN) counts as encrypted, because a string comparison cannot tell which node
     * it resolves to.
     *
     * @param  string $path
     * @return bool
     */
    protected function isEncryptedNodePath($path)
    {
        $path = trim((string) $path, '/');
        if ($path === '') {
            return false;
        }

        if (preg_match(self::PLAIN_PATH_PATTERN, $path) !== 1) {
            return true;
        }

        foreach ($this->getEncryptedPaths() as $encryptedPath) {
            if ($encryptedPath === $path || str_starts_with($encryptedPath, $path . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Config paths that hold an encrypted value
     *
     * Mage_Adminhtml_Model_Config::getEncryptedNodeEntriesPaths() finds fields by the exact alias of the core
     * encrypted backend model. A field can also name it another way (a class name, another case) or use a
     * backend model of its own that extends it, and its value is then decrypted all the same. So system.xml
     * fields and default config nodes are also matched on the class their backend model resolves to.
     *
     * @return list<string>
     */
    public function getEncryptedPaths(): array
    {
        if ($this->_encryptedPaths === null) {
            /** @var Mage_Adminhtml_Model_Config $configModel */
            $configModel = Mage::getSingleton('adminhtml/config');
            $this->_encryptedPaths = array_values(array_unique(array_merge(
                $configModel->getEncryptedNodeEntriesPaths(),
                $this->_getEncryptedSystemConfigPaths(),
                $this->_getEncryptedDefaultConfigPaths(),
            )));
        }

        return $this->_encryptedPaths;
    }

    /**
     * Paths of system.xml fields whose backend model is, or extends, the encrypted backend model
     *
     * A field stores its value under its <config_path>, or else under section/group/field.
     *
     * @return list<string>
     */
    protected function _getEncryptedSystemConfigPaths(): array
    {
        $sections = $this->_getSystemConfigSections();
        $fields = $sections instanceof Varien_Simplexml_Element ? $sections->xpath('.//fields/*[backend_model]') : false;
        if (!is_array($fields)) {
            return [];
        }

        $paths = [];
        foreach ($fields as $field) {
            if (!$this->_isEncryptedBackendModel((string) $field->backend_model)) {
                continue;
            }

            $path = trim((string) $field->config_path, '/');
            if ($path === '') {
                $group = $field->xpath('../..');
                $section = $field->xpath('ancestor::*[parent::sections]');
                if (!is_array($group)) {
                    continue;
                }

                if (!isset($group[0])) {
                    continue;
                }

                if (!is_array($section)) {
                    continue;
                }

                if (!isset($section[0])) {
                    continue;
                }

                $path = $section[0]->getName() . '/' . $group[0]->getName() . '/' . $field->getName();
            }

            $paths[] = $path;
        }

        return $paths;
    }

    /**
     * Paths of default config nodes whose backend_model attribute is, or extends, the encrypted backend model
     *
     * @return list<string>
     */
    protected function _getEncryptedDefaultConfigPaths(): array
    {
        $defaultConfig = $this->_getDefaultConfig();
        $nodes = $defaultConfig instanceof Varien_Simplexml_Element ? $defaultConfig->xpath('.//*[@backend_model]') : false;
        if (!is_array($nodes)) {
            return [];
        }

        $paths = [];
        foreach ($nodes as $node) {
            if (!$this->_isEncryptedBackendModel((string) $node['backend_model'])) {
                continue;
            }

            // names of the ancestors below <default>, then the node itself
            $path = [];
            $ancestors = $node->xpath('ancestor-or-self::*');
            foreach (is_array($ancestors) ? $ancestors : [] as $ancestor) {
                $path[] = $ancestor->getName();
            }

            $defaultIndex = array_search('default', $path, true);
            if ($defaultIndex !== false) {
                $paths[] = implode('/', array_slice($path, $defaultIndex + 1));
            }
        }

        return $paths;
    }

    /**
     * Whether a backend model alias or class name resolves to the encrypted backend model or a subclass of it
     */
    protected function _isEncryptedBackendModel(string $backendModel): bool
    {
        $backendModel = trim($backendModel);
        if ($backendModel === '') {
            return false;
        }

        $config = Mage::getConfig();
        $className = $config instanceof Mage_Core_Model_Config ? $config->getModelClassName($backendModel) : $backendModel;

        return is_a($className, Mage_Adminhtml_Model_System_Config_Backend_Encrypted::class, true);
    }

    /**
     * The <sections> node of the merged system.xml
     *
     * @return null|false|Varien_Simplexml_Element
     */
    protected function _getSystemConfigSections()
    {
        /** @var Mage_Adminhtml_Model_Config $configModel */
        $configModel = Mage::getSingleton('adminhtml/config');

        return $configModel->getSections();
    }

    /**
     * The <default> node of the merged configuration
     *
     * @return false|Varien_Simplexml_Element
     */
    protected function _getDefaultConfig()
    {
        $config = Mage::getConfig();

        return $config instanceof Mage_Core_Model_Config ? $config->getNode('default') : false;
    }
}
