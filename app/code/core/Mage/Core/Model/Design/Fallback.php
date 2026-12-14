<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

/**
 * Configuration for Design model
 *
 * @package    Mage_Core
 * 
 * @phpstan-import-type ConfigStoreId from Mage
 */
class Mage_Core_Model_Design_Fallback
{
    /**
     * @var null|Mage_Core_Model_Design_Config
     */
    protected $_config = null;

    /**
     * @var null|Mage_Core_Model_Store
     */
    protected $_store = null;

    /**
     * Use for caching fallback schemes
     *
     * @var array
     */
    protected $_cachedSchemes = [];

    /**
     * Used to find circular dependencies
     *
     * @var array
     */
    protected $_visited;

    public function __construct(array $params = [])
    {
        $this->_config = $params['config'] ?? Mage::getModel('core/design_config');
    }

    /**
     * Retrieve store
     *
     * @return Mage_Core_Model_Store
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getStore()
    {
        return $this->_store ?? Mage::app()->getStore();
    }

    /**
     * @param  ConfigStoreId                   $store
     * @return $this
     * @throws Mage_Core_Model_Store_Exception
     */
    public function setStore($store)
    {
        if (!$store instanceof Mage_Core_Model_Store) {
            $store = Mage::app()->getStore($store);
        }

        $this->_store = $store;
        $this->_cachedSchemes = [];
        return $this;
    }

    /**
     * Get fallback scheme
     *
     * @param  string              $area
     * @param  string              $package
     * @param  string              $theme
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getFallbackScheme($area, $package, $theme)
    {
        $cacheKey = $area . '/' . $package . '/' . $theme;

        if (!isset($this->_cachedSchemes[$cacheKey])) {

            // First, we have to check if theme exists
            $path = $area . DS . $package . DS . $theme;
            $fallback = !is_dir(Mage::getBaseDir('design') . DS . $path);
            if ($fallback) {
                // Fallback to default theme.
                $theme = (string) Mage::getConfig()->getNode('stores/admin/design/theme/default');
                // In the admin that is usually the missing theme itself, use the package's default theme then,
                // so its theme.xml (e.g. the layout updates of openmage/default) is part of the fallback chain
                if ($area === 'adminhtml' && !is_dir(Mage::getBaseDir('design') . DS . $area . DS . $package . DS . $theme)) {
                    $theme = Mage_Core_Model_Design_Package::DEFAULT_THEME;
                }
            }

            if ($this->_isInheritanceDefined($area, $package, $theme)) {
                $scheme = $this->_getFallbackScheme($area, $package, $theme);
            } else {
                $scheme = $this->_getLegacyFallbackScheme();
            }

            if ($fallback) {
                /**
                 * When the originally requested theme does not exist, we build the inheritance
                 * chain for the configured fallback theme instead. The first element of
                 * $scheme represents the empty top element.
                 * We keep that element at the beginning and explicitly insert the effective
                 * theme as the second element, so that its files are checked immediately
                 * after the current (parent) but before any further fallbacks. This preserves a
                 * predictable and explicit order in the fallback chain.
                 */
                $first = array_shift($scheme);
                $scheme = array_merge([$first], [['_package' => $package, '_theme' => $theme]], $scheme);
            }

            $this->_cachedSchemes[$cacheKey] = $scheme;
        }

        return $this->_cachedSchemes[$cacheKey];
    }

    /**
     * Check if inheritance defined in theme config
     *
     * @param  string $area
     * @param  string $package
     * @param  string $theme
     * @return bool
     */
    protected function _isInheritanceDefined($area, $package, $theme)
    {
        $path = $area . '/' . $package . '/' . $theme . '/parent';
        return $this->_config->getNode($path) !== false;
    }

    /**
     * Get fallback scheme according to theme config
     *
     * @param  string              $area
     * @param  string              $package
     * @param  string              $theme
     * @return array
     * @throws Mage_Core_Exception
     */
    protected function _getFallbackScheme($area, $package, $theme)
    {
        $scheme = [[]];
        $this->_visited = [];
        while ($parent = (string) $this->_config->getNode($area . '/' . $package . '/' . $theme . '/parent')) {
            $this->_checkVisited($area, $package, $theme);

            $parts = explode('/', $parent);
            if (count($parts) !== 2) {
                throw new Mage_Core_Exception('Parent node should be defined as "package/theme"');
            }

            [$package, $theme] = $parts;
            $scheme[] = ['_package' => $package, '_theme' => $theme];
        }

        return $scheme;
    }

    /**
     * Prevent circular inheritance
     *
     * @param  string              $area
     * @param  string              $package
     * @param  string              $theme
     * @throws Mage_Core_Exception
     */
    protected function _checkVisited($area, $package, $theme)
    {
        $path = $area . '/' . $package . '/' . $theme;
        if (in_array($path, $this->_visited)) {
            throw new Mage_Core_Exception(
                'Circular inheritance in theme ' . $package . '/' . $theme,
            );
        }

        $this->_visited[] = $path;
    }

    /**
     * Get fallback scheme when inheritance is not defined (backward compatibility)
     *
     * @return array<int, array<string, string>|mixed[]>
     * @throws Mage_Core_Model_Store_Exception
     */
    protected function _getLegacyFallbackScheme()
    {
        return [
            [],
            ['_theme' => $this->_getFallbackTheme()],
            ['_theme' => Mage_Core_Model_Design_Package::DEFAULT_THEME],
        ];
    }

    /**
     * Default theme getter
     *
     * @return string
     * @throws Mage_Core_Model_Store_Exception
     */
    protected function _getFallbackTheme()
    {
        return $this->getStore()->getConfig('design/theme/default');
    }
}
