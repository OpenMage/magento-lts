<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

use Monolog\Level;

/**
 * Core Email Template Filter Model
 *
 * @package    Mage_Core
 */
class Mage_Core_Model_Email_Template_Filter extends Varien_Filter_Template
{
    /**
     * Config node listing the layout handles that the {{layout}} directive may render
     */
    public const XML_PATH_ALLOWED_LAYOUT_HANDLES = 'global/template/email_layout_handles';

    /**
     * Use absolute links flag
     *
     * @var bool
     */
    protected $_useAbsoluteLinks = false;

    /**
     * Whether to allow SID in store directive: NO
     *
     * @var bool
     */
    protected $_useSessionInUrl = false;

    /**
     * @deprecated after 1.4.0.0-alpha2
     * @var Mage_Core_Model_Url
     */
    protected static $_urlInstance;

    /**
     * Modifier Callbacks
     *
     * @var array
     */
    protected $_modifiers = ['nl2br'  => ''];

    protected $_storeId = null;

    protected $_plainTemplateMode = false;

    /**
     * @var bool|string
     */
    protected $_inlineCssFile = false;

    /** @var Mage_Admin_Model_Variable */
    protected $_permissionVariable;

    /** @var Mage_Admin_Model_Block */
    protected $_permissionBlock;

    /**
     * Setup callbacks for filters
     */
    public function __construct()
    {
        $this->_modifiers['escape'] = $this->modifierEscape(...);
        $this->_permissionVariable = Mage::getModel('admin/variable');
        $this->_permissionBlock = Mage::getModel('admin/block');
    }

    /**
     * Set use absolute links flag
     *
     * @param  bool  $flag
     * @return $this
     */
    public function setUseAbsoluteLinks($flag)
    {
        $this->_useAbsoluteLinks = $flag;
        return $this;
    }

    /**
     * Setter whether SID is allowed in store directive
     * Doesn't set anything intentionally, since SID is not allowed in any kind of emails
     *
     * @param  bool  $flag
     * @return $this
     */
    public function setUseSessionInUrl($flag)
    {
        $this->_useSessionInUrl = $flag;
        return $this;
    }

    /**
     * Setter
     *
     * @param  bool  $plainTemplateMode
     * @return $this
     */
    public function setPlainTemplateMode($plainTemplateMode)
    {
        $this->_plainTemplateMode = (bool) $plainTemplateMode;
        return $this;
    }

    /**
     * Getter
     *
     * @return bool
     */
    public function getPlainTemplateMode()
    {
        return $this->_plainTemplateMode;
    }

    /**
     * Setter
     *
     * @param  int|Mage_Core_Model_Store $storeId
     * @return $this
     */
    public function setStoreId($storeId)
    {
        $this->_storeId = $storeId;
        return $this;
    }

    /**
     * Getter
     * if $_storeId is null return Design store id
     *
     * @return null|int
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getStoreId()
    {
        $this->_storeId ??= Mage::app()->getStore()->getId();

        return $this->_storeId;
    }

    /**
     * Retrieve Block html directive
     *
     * @param  array               $construction
     * @return string
     * @throws Mage_Core_Exception
     */
    public function blockDirective($construction)
    {
        $skipParams = ['type', 'id', 'output'];
        $blockParameters = $this->_getIncludeParameters($construction[2]);
        $layout = Mage::app()->getLayout();
        $block = null;

        if (isset($blockParameters['type'])) {
            if ($this->_permissionBlock->isTypeAllowed($blockParameters['type'])) {
                $type = $blockParameters['type'];
                $block = $layout->createBlock($type, null, $blockParameters);
            } else {
                Mage::log('Security problem: ' . $blockParameters['type'] . ' has not been whitelisted.');
            }
        } elseif (isset($blockParameters['id'])) {
            $block = $layout->createBlock('cms/block');
            if ($block) {
                $block->setBlockId($blockParameters['id']);
            }
        }

        if ($block) {
            $block->setBlockParams($blockParameters);
            foreach ($blockParameters as $key => $value) {
                if (in_array($key, $skipParams)) {
                    continue;
                }

                $block->setDataUsingMethod($key, $value);
            }
        } else {
            return '';
        }

        if (isset($blockParameters['output'])) {
            $method = $blockParameters['output'];
        }

        if (!isset($method) || !is_string($method) || !method_exists($block, $method)) {
            $method = 'toHtml';
        } elseif (strcasecmp($method, 'toHtml') !== 0 && !$this->_isMethodCallAllowed($block, $method, [])) {
            // the same rule as for methods called by template variables: getters and declared methods only
            $this->_logDisallowedMethodCall($block, $method);
            $method = 'toHtml';
        }

        return $block->$method();
    }

    /**
     * Retrieve layout html directive
     *
     * @param  array               $construction
     * @return string
     * @throws Mage_Core_Exception
     */
    public function layoutDirective($construction)
    {
        $skipParams = ['handle', 'area'];

        $params = $this->_getIncludeParameters($construction[2]);
        $handle = isset($params['handle']) && is_string($params['handle']) ? $params['handle'] : '';
        if (!$this->isLayoutHandleAllowed($handle)) {
            Mage::log('Security problem: layout handle ' . $handle . ' has not been whitelisted.');
            return '';
        }

        $layout = Mage::getModel('core/layout');
        /** @var Mage_Core_Model_Layout $layout */
        if (isset($params['area'])) {
            $layout->setArea($params['area']);
        } else {
            $layout->setArea(Mage::app()->getLayout()->getArea());
        }

        $layout->getUpdate()->addHandle($handle);
        $layout->getUpdate()->load();

        $layout->generateXml();
        $layout->generateBlocks();

        /** @var Mage_Core_Block_Abstract $block */
        foreach ($layout->getAllBlocks() as $block) {
            foreach ($params as $key => $value) {
                if (in_array($key, $skipParams)) {
                    continue;
                }

                $block->setDataUsingMethod($key, $value);
            }
        }

        /**
         * Add output method for first block
         */
        $allBlocks = $layout->getAllBlocks();
        $firstBlock = reset($allBlocks);
        if ($firstBlock) {
            $layout->addOutputBlock($firstBlock->getNameInLayout());
        }

        $layout->setDirectOutput(false);
        return $layout->getOutput();
    }

    /**
     * Whether a layout handle may be rendered by the {{layout}} directive
     *
     * Template content can be edited by admin roles that are not trusted with arbitrary blocks (see the block
     * whitelist enforced by blockDirective()), so only handles declared under
     * global/template/email_layout_handles are rendered. Modules that ship email layout handles declare them there.
     */
    public function isLayoutHandleAllowed(string $handle): bool
    {
        if ($handle === '') {
            return false;
        }

        $config = Mage::getConfig();
        $allowed = $config instanceof Mage_Core_Model_Config ? $config->getNode(self::XML_PATH_ALLOWED_LAYOUT_HANDLES) : false;
        if (!$allowed instanceof Varien_Simplexml_Element) {
            return false;
        }

        foreach ($allowed->children() as $node) {
            if ($node->getName() === $handle) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retrieve block parameters
     *
     * @param  mixed $value
     * @return array
     */
    protected function _getBlockParameters($value)
    {
        $tokenizer = new Varien_Filter_Template_Tokenizer_Parameter();
        $tokenizer->setString($value);

        return $tokenizer->tokenize();
    }

    /**
     * Retrieve Skin URL directive
     *
     * @param  array     $construction
     * @return string
     * @throws Exception
     */
    public function skinDirective($construction)
    {
        $params = $this->_getIncludeParameters($construction[2]);
        $params['_absolute'] = $this->_useAbsoluteLinks;

        return Mage::getDesign()->getSkinUrl($params['url'], $params);
    }

    /**
     * Retrieve media file URL directive
     *
     * @param  array  $construction
     * @return string
     */
    public function mediaDirective($construction)
    {
        $params = $this->_getIncludeParameters($construction[2]);
        return Mage::getBaseUrl('media') . $params['url'];
    }

    /**
     * Retrieve store URL directive
     * Support url and direct_url properties
     *
     * @param  array                           $construction
     * @return string
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function storeDirective($construction)
    {
        $params = $this->_getIncludeParameters($construction[2]);
        $params['_query'] ??= [];

        foreach ($params as $key => $value) {
            if (str_starts_with($key, '_query_')) {
                $params['_query'][substr($key, 7)] = $value;
                unset($params[$key]);
            }
        }

        $params['_absolute'] = $this->_useAbsoluteLinks;

        if ($this->_useSessionInUrl === false) {
            $params['_nosid'] = true;
        }

        if (isset($params['direct_url'])) {
            $path = '';
            $params['_direct'] = $params['direct_url'];
            unset($params['direct_url']);
        } else {
            $path = $params['url'] ?? '';
            unset($params['url']);
        }

        return Mage::app()->getStore(Mage::getDesign()->getStore())->getUrl($path, $params);
    }

    /**
     * Directive for converting special characters to HTML entities
     * Supported options:
     *     allowed_tags - Comma separated html tags that have not to be converted
     *
     * @param  array  $construction
     * @return string
     */
    public function htmlescapeDirective($construction)
    {
        $params = $this->_getIncludeParameters($construction[2]);
        if (!isset($params['var'])) {
            return '';
        }

        $allowedTags = null;
        if (isset($params['allowed_tags'])) {
            $allowedTags = preg_split('/\s*\,\s*/', $params['allowed_tags'], 0, PREG_SPLIT_NO_EMPTY);
        }

        return Mage::helper('core')->escapeHtml($params['var'], $allowedTags);
    }

    /**
     * Var directive with modifiers support
     *
     * @param  array               $construction
     * @return null|string
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function varDirective($construction)
    {
        if (count($this->_templateVars) === 0) {
            // If template preprocessing
            return $construction[0];
        }

        $parts = explode('|', $construction[2], 2);
        if (count($parts) === 2) {
            [$variableName, $modifiersString] = $parts;
            return $this->_amplifyModifiers($this->_getVariable($variableName, ''), $modifiersString);
        }

        return $this->_getVariable($construction[2], '');
    }

    /**
     * Apply modifiers one by one, with specified params
     *
     * Modifier syntax: modifier1[:param1:param2:...][|modifier2:...]
     *
     * @param  null|string $value
     * @param  string      $modifiers
     * @return null|string
     */
    protected function _amplifyModifiers($value, $modifiers)
    {
        foreach (explode('|', $modifiers) as $part) {
            if (empty($part)) {
                continue;
            }

            $params   = explode(':', $part);
            $modifier = array_shift($params);
            if (isset($this->_modifiers[$modifier])) {
                $callback = $this->_modifiers[$modifier];
                if (!$callback) {
                    $callback = $modifier;
                }

                /** @var callable-string $callback */

                array_unshift($params, $value);
                $value = call_user_func_array($callback, $params);
            }
        }

        return $value;
    }

    /**
     * Escape specified string
     *
     * @param  string $value
     * @param  string $type
     * @return string
     */
    public function modifierEscape($value, $type = 'html')
    {
        return match ($type) {
            'html' => htmlspecialchars($value, ENT_QUOTES),
            'htmlentities' => htmlentities($value, ENT_QUOTES),
            'url' => rawurlencode($value),
            default => $value,
        };
    }

    /**
     * HTTP Protocol directive
     *
     * Using:
     * {{protocol}} - current protocol http or https
     * {{protocol url="www.domain.com/"}} domain URL with current protocol
     * {{protocol http="http://url" https="https://url"}
     * also allow additional parameter "store"
     *
     * @param  array                           $construction
     * @return string
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function protocolDirective($construction)
    {
        $params = $this->_getIncludeParameters($construction[2]);

        $isSecure = Mage::app()->isCurrentlySecure();
        $protocol = $isSecure ? 'https' : 'http';
        if (isset($params['url'])) {
            return $protocol . '://' . $params['url'];
        }

        if (isset($params['http']) && isset($params['https'])) {
            if ($isSecure) {
                return $params['https'];
            }

            return $params['http'];
        }

        return $protocol;
    }

    /**
     * Store config directive
     *
     * Prints a config value whose path is on the allow-list (System > Permissions > Variables). A path that
     * holds an encrypted value, or a group that contains one, is never printed, whatever the allow-list says:
     * the roles that edit the allow-list and templates may not be allowed to see those values.
     *
     * @param  array                           $construction
     * @return string
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function configDirective($construction)
    {
        $configValue = '';
        $params = $this->_getIncludeParameters($construction[2]);
        $storeId = $this->getStoreId();
        $path = $params['path'] ?? null;
        if (!is_string($path) || !$this->_permissionVariable->isPathAllowed($path)) {
            return $configValue;
        }

        if ($this->getEmailPathValidator()->isValid($path)) {
            Mage::log(
                sprintf(
                    'Security problem: config path %s is allowed, but holds an encrypted value.',
                    preg_replace('/[^-_a-zA-Z0-9\/]/', '?', $path),
                ),
                Level::Warning,
            );
            return $configValue;
        }

        // Read the value the way a template expression does, so that Mage_Core_Model_Store hides any node with an
        // encrypted backend model that the path check above does not know about
        self::$_variableProcessingDepth++;
        try {
            return Mage::getStoreConfig($path, $storeId);
        } finally {
            self::$_variableProcessingDepth--;
        }
    }

    /**
     * Custom Variable directive
     *
     * @param  array                           $construction
     * @return string
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function customvarDirective($construction)
    {
        $customVarValue = '';
        $params = $this->_getIncludeParameters($construction[2]);
        if (isset($params['code'])) {
            $variable = Mage::getModel('core/variable')
                ->setStoreId((int) $this->getStoreId())
                ->loadByCode($params['code']);
            $mode = $this->getPlainTemplateMode()
                ? Mage_Core_Model_Variable::TYPE_TEXT
                : Mage_Core_Model_Variable::TYPE_HTML;
            if ($value = $variable->getValue($mode)) {
                $customVarValue = $value;
            }
        }

        return $customVarValue;
    }

    /**
     * This directive will allow CSS files to be applied inline to the HTML in the email template.
     * Syntax: {{inlinecss file=""}}  If this directive is used, the file will be stored on this object so that
     * it can be retrieved later
     *
     * @param  array  $construction
     * @return string
     */
    public function inlinecssDirective($construction)
    {
        $params = $this->_getIncludeParameters($construction[2]);
        if (isset($params['file'])) {
            $this->_setInlineCssFile($params['file']);
        }

        return '';
    }

    /**
     * Set filename of CSS file to inline
     *
     * @param  string $filename
     * @return $this
     */
    protected function _setInlineCssFile($filename)
    {
        $this->_inlineCssFile = $filename;
        return $this;
    }

    /**
     * Get filename of CSS file to inline
     *
     * @return bool|string
     */
    public function getInlineCssFile()
    {
        return $this->_inlineCssFile;
    }

    /**
     * Filter the string as template.
     * Rewritten for logging exceptions
     *
     * @param  string $value
     * @return string
     */
    #[Override]
    public function filter($value)
    {
        try {
            $value = parent::filter($value);
        } catch (Exception $exception) {
            $value = '';
            Mage::logException($exception);
        }

        return $value;
    }

    /**
     * Return variable value for var construction
     *
     * @param  string              $value   raw parameters
     * @param  string              $default default value
     * @return null|string
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _getVariable($value, $default = '{no_value_defined}')
    {
        // Expressions nest (an address format() renders its own template), only the outermost one owns the flag
        $isOutermost = Mage::registry('varProcessing') === null;
        if ($isOutermost) {
            Mage::register('varProcessing', true);
        }

        try {
            $result = parent::_getVariable($value, $default);
        } catch (Exception $exception) {
            $result = '';
            Mage::logException($exception);
        } finally {
            if ($isOutermost) {
                Mage::unregister('varProcessing');
            }
        }

        return $result;
    }
}
