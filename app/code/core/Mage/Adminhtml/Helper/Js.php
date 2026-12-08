<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml JavaScript helper
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Helper_Js extends Mage_Core_Helper_Js
{
    protected $_moduleName = 'Mage_Adminhtml';

    /**
     * Decode serialized grid data
     *
     * Ignores non-numeric array keys
     *
     * '1&2&3&4' will be decoded into:
     * array(1, 2, 3, 4);
     *
     * otherwise the following format is anticipated:
     * 1=<encoded string>&2=<encoded string>:
     * array (
     *   1 => array(...),
     *   2 => array(...),
     * )
     *
     * @param  string $encoded
     * @return array
     */
    public function decodeGridSerializedInput($encoded)
    {
        $isSimplified = !str_contains($encoded, '=');
        $result = [];
        parse_str($encoded, $decoded);
        foreach ($decoded as $key => $value) {
            if (is_numeric($key)) {
                if ($isSimplified) {
                    $result[] = $key;
                } else {
                    $result[$key] = null;
                    parse_str(base64_decode($value), $result[$key]);
                }
            }
        }

        return $result;
    }

    /**
     * Check that a name can be used as is in a "var <name> = ..." declaration of a script response
     *
     * Composite product and order-create responses declare a variable whose name the request supplies
     * (as_js_varname), so only a plain JavaScript identifier is accepted.
     *
     * @param mixed $name
     */
    public function isJsVarName($name): bool
    {
        return is_string($name) && preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*$/D', $name) === 1;
    }
}
