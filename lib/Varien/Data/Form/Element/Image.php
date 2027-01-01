<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Varien_Data
 */
/**
 * Category form input image element
 *
 * @package    Varien_Data
 */
class Varien_Data_Form_Element_Image extends Varien_Data_Form_Element_Abstract
{
    /**
     * Constructor
     *
     * @param array $data
     */
    public function __construct($data)
    {
        parent::__construct($data);
        $this->setType('file');
    }

    /**
     * Return element html code
     *
     * @return string
     */
    #[Override]
    public function getElementHtml()
    {
        $html = '';

        if ((string) $this->getValue()) {
            $url = (string) $this->_getUrl();

            if (!preg_match('/^https?:\/\//', $url)) {
                $url = Mage::getBaseUrl('media') . $url;
            }

            $url = $this->_escape($url);
            $value = $this->_escape($this->getValue());
            $html = '<a href="' . $url . '"'
                . ' onclick="imagePreview(\'' . $this->getHtmlId() . '_image\'); return false;">'
                . '<img src="' . $url . '" id="' . $this->getHtmlId() . '_image" title="' . $value . '"'
                . ' alt="' . $value . '" height="22" width="22" class="small-image-preview v-middle" />'
                . '</a> ';
        }

        $this->setClass('input-file');
        $html .= parent::getElementHtml();

        return $html . $this->_getDeleteCheckbox();
    }

    /**
     * Return html code of delete checkbox element
     *
     * @return string
     */
    protected function _getDeleteCheckbox()
    {
        $html = '';
        if ($this->getValue()) {
            $label = Mage::helper('core')->__('Delete Image');
            $html .= '<span class="delete-image">';
            $html .= '<input type="checkbox"'
                . ' name="' . parent::getName() . '[delete]" value="1" class="checkbox"'
                . ' id="' . $this->getHtmlId() . '_delete"' . ($this->getDisabled() ? ' disabled="disabled"' : '')
                . '/>';
            $html .= '<label for="' . $this->getHtmlId() . '_delete"'
                . ($this->getDisabled() ? ' class="disabled"' : '') . '> ' . $label . '</label>';
            $html .= $this->_getHiddenInput();
            $html .= '</span>';
        }

        return $html;
    }

    /**
     * Return html code of hidden element
     *
     * @return string
     */
    protected function _getHiddenInput()
    {
        return '<input type="hidden" name="' . parent::getName() . '[value]" value="' . $this->_escape($this->getValue()) . '" />';
    }

    /**
     * Get image preview url
     *
     * @return null|string
     */
    protected function _getUrl()
    {
        return $this->getValue();
    }

    /**
     * Return name
     *
     * @return string
     */
    #[Override]
    public function getName()
    {
        return  $this->getDataByKey('name');
    }
    /**
     * @return null|bool
     */
    public function getDisabled()
    {
        return $this->getDataByKey('disabled');
    }
}
