<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Captcha
 */
/**
 * Captcha block
 *
 * @package    Mage_Captcha
 */
class Mage_Captcha_Block_Captcha_Zend extends Mage_Core_Block_Template
{
    protected $_template = 'captcha/zend.phtml';

    /**
     * @var string
     */
    protected $_captcha;

    /**
     * Returns template path
     *
     * @return string
     */
    #[Override]
    public function getTemplate()
    {
        return $this->getIsAjax() ? '' : $this->_template;
    }

    /**
     * Returns URL to controller action which returns new captcha image
     *
     * @return string
     */
    public function getRefreshUrl()
    {
        return Mage::getUrl(
            Mage::app()->getStore()->isAdmin() ? 'adminhtml/refresh/refresh' : 'captcha/refresh',
            ['_secure' => Mage::app()->isCurrentlySecure()],
        );
    }

    /**
     * Renders captcha HTML (if required)
     *
     * @return string
     */
    #[Override]
    protected function _toHtml()
    {
        if (Mage::helper('captcha')->isEnabled() && $this->getCaptchaModel()->isRequired()) {
            if ($this->hasData('img_width')) {
                $this->getCaptchaModel()->setWidth($this->getDataByKey('img_width'));
            }

            if ($this->hasData('img_height')) {
                $this->getCaptchaModel()->setHeight($this->getDataByKey('img_height'));
            }

            if ($this->hasData('font_size')) {
                $this->getCaptchaModel()->setFontSize($this->getDataByKey('font_size'));
            }

            $this->getCaptchaModel()->generate();
            return parent::_toHtml();
        }

        return '';
    }

    /**
     * Returns captcha model
     *
     * @return Mage_Captcha_Model_Zend
     */
    public function getCaptchaModel()
    {
        return Mage::helper('captcha')->getCaptcha($this->getFormId());
    }
    /**
     * @return string|null
     */
    public function getFormId()
    {
        return $this->getDataByKey('form_id');
    }
    /**
     * @return bool|null
     */
    public function getIsAjax()
    {
        return $this->getDataByKey('is_ajax');
    }
}
