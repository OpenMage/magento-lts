<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */
/**
 * Label & link block
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Urlrewrite_Link extends Mage_Core_Block_Abstract
{
    /**
     * Render output
     *
     * @return string
     */
    #[Override]
    protected function _toHtml()
    {
        if ($this->getItem()) {
            return '<p>' . $this->getLabel() . ' <a href="' . $this->getItemUrl() . '">'
                . $this->escapeHtml($this->getItem()->getName()) . '</a></p>';
        }

        return '';
    }
    /**
     * @return null|Mage_Catalog_Model_Product
     */
    public function getItem()
    {
        return $this->getDataByKey('item');
    }
    /**
     * @return null|string
     */
    public function getItemUrl()
    {
        return $this->getDataByKey('item_url');
    }
    /**
     * @return null|string
     */
    public function getLabel()
    {
        return $this->getDataByKey('label');
    }
}
