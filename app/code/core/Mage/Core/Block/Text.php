<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */
/**
 * Base html block
 *
 * @package    Mage_Core
 *
 * @method $this  setAfterText(string $value)
 * @method $this  setAParams(array $value)
 * @method $this  setInnerText(string $value)
 * @method $this  setLiParams(array $value)
 */
class Mage_Core_Block_Text extends Mage_Core_Block_Abstract
{
    /**
     * @param  string $text
     * @return $this
     */
    public function setText($text)
    {
        $this->setData('text', $text);
        return $this;
    }

    /**
     * @return string
     */
    public function getText()
    {
        return $this->getDataByKey('text');
    }

    /**
     * @param string $text
     * @param bool   $before
     */
    public function addText($text, $before = false)
    {
        if ($before) {
            $this->setText($text . $this->getText());
        } else {
            $this->setText($this->getText() . $text);
        }
    }

    /**
     * @return string
     */
    #[Override]
    protected function _toHtml()
    {
        if (!$this->_beforeToHtml()) {
            return '';
        }

        return $this->getText();
    }
    /**
     * @return string|null
     */
    public function getAfterText()
    {
        return $this->getDataByKey('after_text');
    }
    /**
     * @return array|null
     */
    public function getAParams()
    {
        return $this->getDataByKey('a_params');
    }
    /**
     * @return string|null
     */
    public function getInnerText()
    {
        return $this->getDataByKey('inner_text');
    }
    /**
     * @return array|null
     */
    public function getLiParams()
    {
        return $this->getDataByKey('li_params');
    }
}
