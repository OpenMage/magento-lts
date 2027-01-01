<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */
/**
 * Button widget
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Widget_Button extends Mage_Adminhtml_Block_Widget
{
    public function getType()
    {
        return ($type = $this->getDataByKey('type')) ? $type : 'button';
    }

    public function getOnClick()
    {
        if (!$this->getDataByKey('on_click')) {
            return $this->getDataByKey('onclick');
        }

        return $this->getDataByKey('on_click');
    }

    #[Override]
    protected function _toHtml()
    {
        return $this->getBeforeHtml() . '<button '
            . ($this->getId() ? ' id="' . $this->getId() . '"' : '')
            . ($this->getElementName() ? ' name="' . $this->getElementName() . '"' : '')
            . ' title="'
            . Mage::helper('core')->quoteEscape($this->getTitle() ? $this->getTitle() : $this->getLabel())
            . '"'
            . ' type="' . $this->getType() . '"'
            . ' class="scalable ' . $this->getClass() . ($this->getDisabled() ? ' disabled' : '') . '"'
            . ' onclick="' . $this->getOnClick() . '"'
            . ' style="' . $this->getStyle() . '"'
            . ($this->getTestId() ? ' data-test="' . $this->getTestId() . '"' : '')
            . ($this->getValue() ? ' value="' . $this->getValue() . '"' : '')
            . ($this->getDisabled() ? ' disabled="disabled"' : '')
            . '><span><span><span>' . $this->getLabel() . '</span></span></span></button>' . $this->getAfterHtml();
    }
    /**
     * @return null|string
     */
    public function getAfterHtml()
    {
        return $this->getDataByKey('after_html');
    }
    /**
     * @return null|string
     */
    public function getBeforeHtml()
    {
        return $this->getDataByKey('before_html');
    }
    /**
     * @return null|string
     */
    public function getClass()
    {
        return $this->getDataByKey('class');
    }
    /**
     * @return null|bool
     */
    public function getDisabled()
    {
        return $this->getDataByKey('disabled');
    }
    /**
     * @return null|string
     */
    public function getElementName()
    {
        return $this->getDataByKey('element_name');
    }
    /**
     * @return null|string
     */
    public function getLabel()
    {
        return $this->getDataByKey('label');
    }
    /**
     * @return null|string
     */
    public function getStyle()
    {
        return $this->getDataByKey('style');
    }
    /**
     * @return null|string
     */
    public function getTitle()
    {
        return $this->getDataByKey('title');
    }
    /**
     * @return null|string
     */
    public function getValue()
    {
        return $this->getDataByKey('value');
    }
}
