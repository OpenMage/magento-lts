<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Product attribute add/edit form options tab
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Catalog_Product_Attribute_Edit_Tab_Options extends Mage_Eav_Block_Adminhtml_Attribute_Edit_Options_Abstract
{
    #[Override]
    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        if ($this->isModuleEnabled('Mage_ConfigurableSwatches')) {
            $this->setChild('option_visuals', $this->getLayout()->createBlock('core/template')
                ->setTemplate('eav/attribute/visual.phtml')
                ->setData('attribute', $this->getAttributeObject()));
        }
        return $this;
    }
}
