<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

use Carbon\Carbon;

/**
 * Adminhtml customers wishlist grid renderer for the days an item has been in the wishlist
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Customer_Edit_Tab_Wishlist_Grid_Renderer_Days extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    #[Override]
    public function render(Varien_Object $row)
    {
        $addedAt = $row->getData($this->getColumn()->getIndex());
        if (!is_string($addedAt) || $addedAt === '') {
            return '';
        }

        $date = Mage::getSingleton('core/date');
        $added = Carbon::parse($addedAt, 'UTC')->addSeconds((int) $date->getGmtOffset())->startOfDay();
        $today = Carbon::parse($date->date(), 'UTC')->startOfDay();

        return (string) $added->diffInDays($today, false);
    }
}
