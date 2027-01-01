<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

use Carbon\Carbon;

/**
 * HTML select element block
 *
 * @package    Mage_Core
 *
 * @method $this  setClass(string $value)
 * @method $this  setExtraParams(string $value)
 * @method $this  setFormat(string $value)
 * @method $this  setImage(string $value)
 * @method $this  setName(string $value)
 * @method $this  setTime(string $value)
 * @method $this  setTitle(string $value)
 * @method $this  setValue(string $value)
 * @method $this  setYearsRange(string $value)
 */
class Mage_Core_Block_Html_Date extends Mage_Core_Block_Template
{
    /**
     * @return string
     */
    #[Override]
    protected function _toHtml()
    {
        $displayFormat = Varien_Date::convertZendToStrftime($this->getFormat(), true, (bool) $this->getTime());

        $id = (string) $this->getId();
        $html  = '<input type="text" name="' . $this->escapeHtml((string) $this->getName()) . '" id="' . $this->escapeHtml($id) . '" ';
        $html .= 'value="' . $this->escapeHtml($this->getValue()) . '" class="' . $this->escapeHtml((string) $this->getClass()) . '" ' . $this->getExtraParams() . '/> ';

        $html .= '<img src="' . $this->getImage() . '" alt="' . $this->helper('core')->__('Select Date') . '" class="v-middle" ';
        $html .= 'title="' . $this->helper('core')->__('Select Date') . '" id="' . $this->escapeHtml($id . '_trig') . '" />';

        $html
        .= '<script type="text/javascript">
        //<![CDATA[
            var calendarSetupObject = {
                inputField  : ' . $this->_jsString($id) . ',
                ifFormat    : "' . $displayFormat . '",
                showsTime   : ' . ($this->getTime() ? 'true' : 'false') . ',
                button      : ' . $this->_jsString($id . '_trig') . ',
                align       : "Bl",
                singleClick : true
            }';

        $calendarYearsRange = $this->_getJsYearsRange();
        if ($calendarYearsRange !== null) {
            $html .= '
                calendarSetupObject.range = ' . $calendarYearsRange . '
                ';
        }

        return $html . '
            Calendar.setup(calendarSetupObject);
        //]]>
        </script>';
    }

    /**
     * The years range as a JavaScript array of two integers, or null when it is not set or not in the "[1900, 2030]" form
     */
    protected function _getJsYearsRange(): ?string
    {
        $range = (string) $this->getYearsRange();
        if (preg_match('/^\s*\[\s*(\d{1,4})\s*,\s*(\d{1,4})\s*\]\s*$/D', $range, $matches) !== 1) {
            return null;
        }

        return '[' . (int) $matches[1] . ', ' . (int) $matches[2] . ']';
    }

    /**
     * Quote a value as a JavaScript string literal that cannot close the surrounding script element
     */
    protected function _jsString(string $value): string
    {
        return (string) json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  null   $index deprecated
     * @return string
     */
    public function getEscapedValue($index = null)
    {
        if ($this->getFormat() && $this->getValue()) {
            return Carbon::parse($this->getValue())->format($this->getFormat());
        }

        return htmlspecialchars($this->getValue());
    }

    /**
     * @return string
     */
    public function getHtml()
    {
        return $this->toHtml();
    }
    /**
     * @return string|null
     */
    public function getClass()
    {
        return $this->getDataByKey('class');
    }
    /**
     * @return string|null
     */
    public function getExtraParams()
    {
        return $this->getDataByKey('extra_params');
    }
    /**
     * @return string|null
     */
    public function getFormat()
    {
        return $this->getDataByKey('format');
    }
    /**
     * @return string|null
     */
    public function getImage()
    {
        return $this->getDataByKey('image');
    }
    /**
     * @return string|null
     */
    public function getName()
    {
        return $this->getDataByKey('name');
    }
    /**
     * @return string|null
     */
    public function getTime()
    {
        return $this->getDataByKey('time');
    }
    /**
     * @return string|null
     */
    public function getValue()
    {
        return $this->getDataByKey('value');
    }
    /**
     * @return string|null
     */
    public function getYearsRange()
    {
        return $this->getDataByKey('years_range');
    }
}
