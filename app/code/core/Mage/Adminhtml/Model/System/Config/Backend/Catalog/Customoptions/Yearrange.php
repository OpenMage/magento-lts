<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Year range of Date & Time custom options: a four-digit start and end year, either of which may be empty
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Model_System_Config_Backend_Catalog_Customoptions_Yearrange extends Mage_Core_Model_Config_Data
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

        $years = is_array($value) ? array_values($value) : explode(',', (string) $value);
        $isValid = count($years) <= 2;
        foreach ($years as $index => $year) {
            $years[$index] = is_scalar($year) ? trim((string) $year) : '';
            $isValid = $isValid && is_scalar($year) && preg_match('/^(\d{4})?$/D', $years[$index]) === 1;
        }

        if (!$isValid) {
            Mage::throwException(Mage::helper('adminhtml')->__('Year Range must use four-digit years.'));
        }

        $start = $years[0] ?? '';
        $end = $years[1] ?? '';
        if ($start !== '' && $end !== '' && (int) $start > (int) $end) {
            Mage::throwException(Mage::helper('adminhtml')->__('The start of the Year Range must not be after its end.'));
        }

        $this->setValue($start . ',' . $end);

        return parent::_beforeSave();
    }
}
