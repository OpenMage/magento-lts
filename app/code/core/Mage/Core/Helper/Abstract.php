<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

/**
 * Abstract helper
 *
 * @package    Mage_Core
 */
abstract class Mage_Core_Helper_Abstract
{
    /**
     * Helper module name
     *
     * @var string
     */
    protected $_moduleName;

    /**
     * Request object
     *
     * @var Mage_Core_Controller_Request_Http
     */
    protected $_request;

    /**
     * Layout model object
     *
     * @var Mage_Core_Model_Layout
     */
    protected $_layout;

    protected array $modulesDisabled = [];

    /**
     * Retrieve request object
     *
     * @return Mage_Core_Controller_Request_Http
     */
    protected function _getRequest()
    {
        if (!$this->_request) {
            $this->_request = Mage::app()->getRequest();
        }

        return $this->_request;
    }

    /**
     * Loading cache data
     *
     * @param  string       $id
     * @return false|string
     */
    protected function _loadCache($id)
    {
        return Mage::app()->loadCache($id);
    }

    /**
     * Saving cache
     *
     * @param  mixed          $data
     * @param  string         $id
     * @param  array          $tags
     * @param  null|false|int $lifeTime
     * @return $this
     */
    protected function _saveCache($data, $id, $tags = [], $lifeTime = false)
    {
        Mage::app()->saveCache($data, $id, $tags, $lifeTime);
        return $this;
    }

    /**
     * Removing cache
     *
     * @param  string $id
     * @return $this
     */
    protected function _removeCache($id)
    {
        Mage::app()->removeCache($id);
        return $this;
    }

    /**
     * Cleaning cache
     *
     * @param  array $tags
     * @return $this
     */
    protected function _cleanCache($tags = [])
    {
        Mage::app()->cleanCache($tags);
        return $this;
    }

    /**
     * Retrieve helper module name
     *
     * @return string
     */
    protected function _getModuleName()
    {
        if (!$this->_moduleName) {
            $class = static::class;
            $this->_moduleName = implode('_', array_slice(explode('_', $class), 0, 2));
        }

        return $this->_moduleName;
    }

    /**
     * Check whether the module output is enabled in Configuration
     *
     * @param  string $moduleName Full module name
     * @return bool
     */
    public function isModuleOutputEnabled($moduleName = null)
    {
        $moduleName ??= $this->_getModuleName();

        if (!$this->isModuleEnabled($moduleName)) {
            return false;
        }

        return !Mage::getStoreConfigFlag('advanced/modules_disable_output/' . $moduleName);
    }

    /**
     * Check is module exists and enabled in global config.
     *
     * @param  string $moduleName the full module name, example Mage_Core
     * @return bool
     */
    public function isModuleEnabled($moduleName = null)
    {
        $moduleName ??= $this->_getModuleName();

        if (array_key_exists($moduleName, $this->modulesDisabled)) {
            return $this->modulesDisabled[$moduleName];
        }

        if (!Mage::getConfig()->getNode('modules/' . $moduleName)) {
            return $this->modulesDisabled[$moduleName] = false;
        }

        $isActive = Mage::getConfig()->getNode('modules/' . $moduleName . '/active');
        if (!$isActive || !in_array((string) $isActive, ['true', '1'], true)) {
            return $this->modulesDisabled[$moduleName] = false;
        }

        return $this->modulesDisabled[$moduleName] = true;
    }

    /**
     * Translate
     *
     * @return string
     * @SuppressWarnings("PHPMD.CamelCaseMethodName")
     * @SuppressWarnings("PHPMD.ShortMethodName")
     */
    public function __()
    {
        $args = func_get_args();
        $expr = new Mage_Core_Model_Translate_Expr(array_shift($args), $this->_getModuleName());
        array_unshift($args, $expr);
        return Mage::app()->getTranslator()->translate($args);
    }

    /**
     * Escape html entities
     *
     * @template T of mixed|string|string[]
     * @param  T                                                                          $data
     * @param  null|string[]                                                              $allowedTags
     * @return (T is string[] ? string[] : (T is null|array|bool|int|string ? T : mixed))
     */
    public function escapeHtml($data, $allowedTags = null)
    {
        if (is_array($data)) {
            $result = [];
            foreach ($data as $item) {
                $result[] = $this->escapeHtml($item, $allowedTags);
            }
        } elseif (is_string($data) && strlen($data)) {
            // process single item
            if (is_array($allowedTags) && $allowedTags !== []) {
                $allowed = implode('|', $allowedTags);
                $result = preg_replace('/<([\/\s\r\n]*)(' . $allowed . ')([\/\s\r\n]*)>/si', '##$1$2$3##', $data);
                $result = htmlspecialchars($result, ENT_COMPAT, 'UTF-8', false);
                $result = preg_replace('/##([\/\s\r\n]*)(' . $allowed . ')([\/\s\r\n]*)##/si', '<$1$2$3>', $result);
            } else {
                $result = htmlspecialchars($data, ENT_COMPAT, 'UTF-8', false);
            }
        } else {
            $result = $data;
        }

        return $result;
    }

    /**
     * Remove html tags, but leave "<" and ">" signs
     *
     * The pass is repeated until the output no longer changes, because decoding the entities after
     * strip_tags() would otherwise turn entity-encoded markup such as "&lt;img ...&gt;" into tags.
     * Every pass that changes the string makes it shorter, so the loop ends.
     *
     * @param  string $html
     * @return string
     */
    public function removeTags($html)
    {
        $html = (string) $html;
        do {
            $previous = $html;
            $html = (string) preg_replace_callback(
                "# <(?![/a-z]) | (?<=\s)>(?![a-z]) #xi",
                function ($matches) {
                    return htmlentities($matches[0]);
                },
                $html,
            );
            $html = htmlspecialchars_decode(strip_tags($html));
        } while ($html !== $previous);

        return $html;
    }

    /**
     * Wrapper for standard strip_tags() function with extra functionality for html entities
     *
     * @param  string               $data
     * @param  null|string|string[] $allowableTags
     * @param  bool                 $escape
     * @return string
     */
    public function stripTags($data, $allowableTags = null, $escape = false)
    {
        if ($data === null) {
            return '';
        }

        $result = strip_tags($data, $allowableTags);
        return $escape ? $this->escapeHtml($result, $allowableTags) : $result;
    }

    /**
     * Escape html entities in url
     *
     * @param  string $data
     * @return string
     */
    public function escapeUrl($data)
    {
        return htmlspecialchars(
            $this->escapeScriptIdentifiers((string) $data),
            ENT_COMPAT | ENT_HTML5,
            'UTF-8',
        );
    }

    /**
     * Escape text for a JavaScript string literal inside an HTML event handler attribute, e.g. onclick="confirm('...')"
     *
     * The browser decodes HTML character references in the attribute before the script runs, so the text is
     * escaped for the string literal first (jsQuoteEscape()) and for the attribute last, where both quote
     * characters are encoded. Character references already in the text are encoded again: escapeHtml() and
     * quoteEscape() keep them as they are, and the browser would then hand the script a raw quote for "&#39;".
     *
     * @param string $quote the quote character that delimits the string literal
     */
    public function escapeJsStringForEventHandler(?string $text, string $quote = "'"): string
    {
        return htmlspecialchars(
            $this->jsQuoteEscape((string) $text, $quote),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
        );
    }

    /**
     * Escape a URL for a JavaScript string literal inside an HTML event handler attribute, e.g. onclick="setLocation('...')"
     *
     * Like escapeJsStringForEventHandler(), after removing script schemes from the URL (escapeScriptIdentifiers(),
     * as escapeUrl() does). URLs built with "_escape" (see Mage_Core_Model_Url::getUrl()) separate query parameters
     * with "&amp;"; it is turned back into "&" first, as the browser did when such a URL was printed into an
     * attribute, so the separator is encoded once.
     *
     * @param string $quote the quote character that delimits the string literal
     */
    public function escapeUrlForEventHandler(?string $url, string $quote = "'"): string
    {
        return $this->escapeJsStringForEventHandler(
            $this->escapeScriptIdentifiers(str_replace('&amp;', '&', (string) $url)),
            $quote,
        );
    }

    /**
     * Remove `\t`,`\n`,`\r`,`\0`,`\x0B:` symbols from the string.
     *
     * @param  string $data
     * @return string
     */
    public function escapeSpecial($data)
    {
        $specialSymbolsFiltrationPattern = '/[\t\n\r\0\x0B]+/';

        return (string) preg_replace($specialSymbolsFiltrationPattern, '', $data);
    }

    /**
     * Remove `javascript:`, `vbscript:`, `data:` words from the string.
     *
     * @param  string $data
     * @return string
     */
    public function escapeScriptIdentifiers($data)
    {
        $scripIdentifiersFiltrationPattern = '/((javascript(\\\\x3a|:|%3A))|(data(\\\\x3a|:|%3A))|(vbscript:))|'
            . '((\\\\x6A\\\\x61\\\\x76\\\\x61\\\\x73\\\\x63\\\\x72\\\\x69\\\\x70\\\\x74(\\\\x3a|:|%3A))|'
            . '(\\\\x64\\\\x61\\\\x74\\\\x61(\\\\x3a|:|%3A)))/i';

        $preFilteredData = $this->escapeSpecial($data);
        $filteredData = preg_replace($scripIdentifiersFiltrationPattern, ':', $preFilteredData) ?: '';
        if (preg_match($scripIdentifiersFiltrationPattern, $filteredData)) {
            return $this->escapeScriptIdentifiers($filteredData);
        }

        return $filteredData;
    }

    /**
     * Escape a value for use inside a JavaScript string literal delimited by $quote
     *
     * Escapes backslashes, the quote, CR, LF, U+2028, U+2029, "</" and "<!--", so the value can end neither
     * the string literal nor the surrounding script element. A backslash directly followed by "n", "r" or "t"
     * is kept, so translations can still use those escape sequences for line breaks and tabs.
     *
     * @param  string|string[]                      $data
     * @param  string                               $quote the quote character that delimits the string literal
     * @return ($data is array ? string[] : string)
     */
    public function jsQuoteEscape($data, $quote = "'")
    {
        if (is_array($data)) {
            $result = [];
            foreach ($data as $item) {
                $result[] = $this->escapeJsStringLiteral((string) $item, (string) $quote);
            }

            return $result;
        }

        return $this->escapeJsStringLiteral((string) $data, (string) $quote);
    }

    /**
     * @see jsQuoteEscape()
     */
    private function escapeJsStringLiteral(string $data, string $quote): string
    {
        // No /u modifier: U+2028 and U+2029 are matched as bytes, so a value with invalid UTF-8 is still escaped
        // (with /u, preg_replace_callback() would return null for it).
        $pattern = '#\\\\(?![nrt])|\r|\n|\xE2\x80\xA8|\xE2\x80\xA9|</|<!--';
        if ($quote !== '' && $quote !== '\\') {
            $pattern .= '|' . preg_quote($quote, '#');
        }

        return (string) preg_replace_callback(
            $pattern . '#',
            static fn(array $match): string => match ($match[0]) {
                '\\' => '\\\\',
                "\r" => '\r',
                "\n" => '\n',
                "\u{2028}" => '\u2028',
                "\u{2029}" => '\u2029',
                '</' => '<\/',
                '<!--' => '\u003C!--',
                default => '\\' . $match[0],
            },
            $data,
        );
    }

    /**
     * Escape quotes inside html attributes
     * Use $addSlashes = false for escaping js that inside html attribute (onClick, onSubmit etc)
     *
     * @param  string $data
     * @param  bool   $addSlashes
     * @return string
     */
    public function quoteEscape($data, $addSlashes = false)
    {
        if (!$data) {
            return $data;
        }

        if ($addSlashes === true) {
            $data = addslashes($data);
        }

        return htmlspecialchars($data, ENT_QUOTES, null, false);
    }

    /**
     * Retrieve url
     *
     * @param  string $route
     * @param  array  $params
     * @return string
     */
    protected function _getUrl($route, $params = [])
    {
        return Mage::getUrl($route, $params);
    }

    /**
     * Declare layout
     *
     * @param  Mage_Core_Model_Layout $layout
     * @return $this
     */
    public function setLayout($layout)
    {
        $this->_layout = $layout;
        return $this;
    }

    /**
     * Retrieve layout model object
     *
     * @return Mage_Core_Model_Layout
     */
    public function getLayout()
    {
        return $this->_layout;
    }

    /**
     *  base64_encode() for URLs encoding
     *
     * @param  string $url
     * @return string
     */
    public function urlEncode($url)
    {
        return strtr(base64_encode($url), '+/=', '-_,');
    }

    /**
     *  base64_decode() for URLs decoding
     *
     * @param  string $url
     * @return string
     */
    public function urlDecode($url)
    {
        $url = base64_decode(strtr($url, '-_,', '+/='));
        return Mage::getSingleton('core/url')->sessionUrlVar($url);
    }

    /**
     *  base64_decode() and escape quotes in url
     *
     * @param  string $url
     * @return string
     */
    public function urlDecodeAndEscape($url)
    {
        $url = $this->urlDecode($url);
        $quote = ["'", '"'];
        $replace = ['%27', '%22'];
        return str_replace($quote, $replace, $url);
    }

    /**
     *   Translate array
     *
     * @param  array $arr
     * @return array
     */
    public function translateArray($arr = [])
    {
        foreach ($arr as $key => $value) {
            if (is_array($value)) {
                $value = self::translateArray($value);
            } elseif ($key === 'label') {
                $value = self::__($value);
            }

            $arr[$key] = $value;
        }

        return $arr;
    }

    /**
     * Check for tags in multidimensional arrays
     *
     * @param  array|string $data
     * @param  array        $arrayKeys keys of the array being checked that are excluded and included in the check
     * @param  bool         $skipTags  skip transferred array keys, if false then check only them
     * @return bool
     */
    public function hasTags($data, array $arrayKeys = [], $skipTags = true)
    {
        if (is_array($data)) {
            foreach ($data as $key => $item) {
                if ($skipTags && in_array($key, $arrayKeys, true)) {
                    continue;
                }

                if (is_array($item)) {
                    if ($this->hasTags($item, $arrayKeys, $skipTags)) {
                        return true;
                    }
                } elseif ((bool) strcmp($item, $this->removeTags($item))
                    || (bool) strcmp($key, $this->removeTags($key))
                ) {
                    if (!$skipTags && !in_array($key, $arrayKeys, true)) {
                        continue;
                    }

                    return true;
                }
            }

            return false;
        }

        return is_string($data) && (bool) strcmp($data, $this->removeTags($data));
    }
}
