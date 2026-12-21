<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Date fields order of Date & Time custom options: day, month and year, each once
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Model_System_Config_Backend_Catalog_Customoptions_Datefieldsorder extends Mage_Core_Model_Config_Data
{
    /**
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        $value = $this->getValue();
        if ($value === null) {
            return parent::_beforeSave();
        }

        $fields = is_array($value) ? $value : explode(',', (string) $value);
        $fields = array_map(static fn($field): string => is_scalar($field) ? trim((string) $field) : '', $fields);

        $sorted = $fields;
        sort($sorted);
        if ($sorted !== ['d', 'm', 'y']) {
            Mage::throwException(
                Mage::helper('adminhtml')->__('Date Fields Order must contain the day, the month and the year once each.'),
            );
        }

        $this->setValue(implode(',', $fields));

        return parent::_beforeSave();
    }
}
