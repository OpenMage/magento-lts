<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;

/**
 * Catalog product option date type
 *
 * @package    Mage_Catalog
 *
 * @method $this      setUserValue(null|array $userValue)
 */
class Mage_Catalog_Model_Product_Option_Type_Date extends Mage_Catalog_Model_Product_Option_Type_Default
{
    /**
     * Validate user input for option
     *
     * @param  array               $values All product option values, i.e. array (option_id => mixed, option_id => mixed...)
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function validateUserValue($values)
    {
        parent::validateUserValue($values);

        $option = $this->getOption();
        $value = $this->getUserValue();

        $dateValid = true;
        if ($this->_dateExists()) {
            if ($this->useCalendar()) {
                $dateValid = isset($value['date']) && preg_match('/^\d{1,4}.+\d{1,4}.+\d{1,4}$/', $value['date']);
            } else {
                $dateValid = isset($value['day']) && isset($value['month']) && isset($value['year'])
                    && $value['day'] > 0 && $value['month'] > 0 && $value['year'] > 0;
            }
        }

        $timeValid = true;
        if ($this->_timeExists()) {
            $timeValid = isset($value['hour']) && isset($value['minute'])
                && is_numeric($value['hour']) && is_numeric($value['minute']);
        }

        $isValid = $dateValid && $timeValid;

        if ($isValid) {
            $this->setUserValue(
                [
                    'date' => $value['date'] ?? '',
                    'year' => isset($value['year']) ? (int) $value['year'] : 0,
                    'month' => isset($value['month']) ? (int) $value['month'] : 0,
                    'day' => isset($value['day']) ? (int) $value['day'] : 0,
                    'hour' => isset($value['hour']) ? (int) $value['hour'] : 0,
                    'minute' => isset($value['minute']) ? (int) $value['minute'] : 0,
                    'day_part' => $value['day_part'] ?? '',
                    'date_internal' => $value['date_internal'] ?? '',
                ],
            );
        } elseif (!$isValid && $option->getIsRequire() && !$this->getSkipCheckRequiredOption()) {
            $this->setIsValid(false);
            if (!$dateValid) {
                Mage::throwException(Mage::helper('catalog')->__('Please specify date required option <em>%s</em>.', $option->getTitle()));
            } elseif (!$timeValid) {
                Mage::throwException(Mage::helper('catalog')->__('Please specify time required option <em>%s</em>.', $option->getTitle()));
            } else {
                Mage::throwException(Mage::helper('catalog')->__('Please specify the product required option <em>%s</em>.', $option->getTitle()));
            }
        } else {
            $this->setUserValue(null);
            return $this;
        }

        return $this;
    }

    /**
     * Prepare option value for cart
     *
     * @return mixed                 Prepared option value
     * @throws Mage_Core_Exception
     * @throws Zend_Date_Exception
     * @throws Zend_Locale_Exception
     */
    #[Override]
    public function prepareForCart()
    {
        if ($this->getIsValid() && $this->getUserValue() !== null) {
            $value = $this->getUserValue();

            if (isset($value['date_internal']) && $value['date_internal'] != '') {
                $this->_setInternalInRequest($value['date_internal']);
                return $value['date_internal'];
            }

            $timestamp = 0;

            if ($this->_dateExists()) {
                if ($this->useCalendar()) {
                    $format = Mage::app()->getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
                    $timestamp += Mage::app()->getLocale()->date($value['date'], $format, null, false)->getTimestamp();
                } else {
                    $timestamp += mktime(0, 0, 0, $value['month'], $value['day'], $value['year']);
                }
            } else {
                $now = Mage::helper('core/clock')->now();
                $timestamp += mktime(0, 0, 0, $now->format('m'), $now->format('d'), $now->format('Y'));
            }

            if ($this->_timeExists()) {
                // 24hr hour conversion
                if (!$this->is24hTimeFormat()) {
                    $pmDayPart = (strtolower($value['day_part']) === 'pm');
                    if ($value['hour'] == 12) {
                        $value['hour'] = $pmDayPart ? 12 : 0;
                    } elseif ($pmDayPart) {
                        $value['hour'] += 12;
                    }
                }

                $timestamp += 60 * 60 * $value['hour'] + 60 * $value['minute'];
            }

            $date = new Zend_Date($timestamp);
            $result = $date->toString(Varien_Date::DATETIME_INTERNAL_FORMAT);

            // Save date in internal format to avoid locale date bugs
            $this->_setInternalInRequest($result);

            return $result;
        }

        return null;
    }

    /**
     * Return formatted option value for quote option
     *
     * @param  string                $optionValue Prepared for cart option value
     * @return string
     * @throws Mage_Core_Exception
     * @throws Zend_Date_Exception
     * @throws Zend_Locale_Exception
     */
    #[Override]
    public function getFormattedOptionValue($optionValue)
    {
        if ($this->_formattedOptionValue === null) {
            if ($this->getOption()->getType() == Mage_Catalog_Model_Product_Option::OPTION_TYPE_DATE) {
                $format = Mage::app()->getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM);
                $result = Mage::app()->getLocale()->date($optionValue, Zend_Date::ISO_8601, null, false)
                    ->toString($format);
            } elseif ($this->getOption()->getType() == Mage_Catalog_Model_Product_Option::OPTION_TYPE_DATE_TIME) {
                $format = Mage::app()->getLocale()->getDateTimeFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
                $result = Mage::app()->getLocale()
                    ->date($optionValue, Varien_Date::DATETIME_INTERNAL_FORMAT, null, false)->toString($format);
            } elseif ($this->getOption()->getType() == Mage_Catalog_Model_Product_Option::OPTION_TYPE_TIME) {
                $date = new Zend_Date($optionValue);
                $result = Carbon::createFromTimestamp($date->getTimestamp(), 'UTC')->format($this->is24hTimeFormat() ? 'H:i' : 'h:i a');
            } else {
                $result = $optionValue;
            }

            $this->_formattedOptionValue = $result;
        }

        return $this->_formattedOptionValue;
    }

    /**
     * Return printable option value
     *
     * @param  string $optionValue Prepared for cart option value
     * @return string
     */
    #[Override]
    public function getPrintableOptionValue($optionValue)
    {
        return $this->getFormattedOptionValue($optionValue);
    }

    /**
     * Return formatted option value ready to edit, ready to parse
     *
     * @param  string $optionValue Prepared for cart option value
     * @return string
     */
    #[Override]
    public function getEditableOptionValue($optionValue)
    {
        return $this->getFormattedOptionValue($optionValue);
    }

    /**
     * Parse user input value and return cart prepared value
     *
     * @param  string              $optionValue
     * @param  array               $productOptionValues Values for product option
     * @return null|string
     * @throws Zend_Date_Exception
     */
    #[Override]
    public function parseOptionValue($optionValue, $productOptionValues)
    {
        try {
            $timestamp = Carbon::parse($optionValue)->getTimestamp();
        } catch (InvalidFormatException) {
            $timestamp = false;
        }

        if ($timestamp === false || $timestamp == -1) {
            return null;
        }

        $date = new Zend_Date($timestamp);
        return $date->toString(Varien_Date::DATETIME_INTERNAL_FORMAT);
    }

    /**
     * Prepare option value for info buy request
     *
     * @param  string $optionValue
     * @return mixed
     */
    #[Override]
    public function prepareOptionValueForRequest($optionValue)
    {
        $confItem = $this->getConfigurationItem();
        $infoBuyRequest = $confItem->getOptionByCode('info_buyRequest');
        try {
            $value = Mage::helper('core/unserializeArray')->unserialize($infoBuyRequest->getValue());
            if (is_array($value) && isset($value['options']) && isset($value['options'][$this->getOption()->getId()])) {
                return $value['options'][$this->getOption()->getId()];
            }

            return ['date_internal' => $optionValue];
        } catch (Exception) {
            return ['date_internal' => $optionValue];
        }
    }

    /**
     * Use Calendar on frontend or not
     *
     * @return bool
     */
    public function useCalendar()
    {
        return (bool) $this->getConfigData('use_calendar');
    }

    /**
     * Time Format
     *
     * @return bool
     */
    public function is24hTimeFormat()
    {
        return $this->getConfigData('time_format') === '24h';
    }

    /**
     * Order of the day, month and year drop-downs
     *
     * Returns the configured order only when it is a permutation of d, m and y, otherwise the default order.
     *
     * @return string[]
     */
    public function getDateFieldsOrder()
    {
        $default = ['m', 'd', 'y'];
        $order = array_map(trim(...), explode(',', (string) $this->getConfigData('date_fields_order')));
        $sorted = $order;
        sort($sorted);

        return $sorted === ['d', 'm', 'y'] ? $order : $default;
    }

    /**
     * Year range start
     *
     * @return int
     */
    public function getYearStart()
    {
        return $this->_getYearRangePart(0);
    }

    /**
     * Year range end
     *
     * @return int
     */
    public function getYearEnd()
    {
        return $this->_getYearRangePart(1);
    }

    /**
     * One year of the configured year range, or the current year when that part is empty or not a year
     *
     * @param int $index 0 for the start, 1 for the end
     */
    protected function _getYearRangePart(int $index): int
    {
        $range = explode(',', (string) $this->getConfigData('year_range'));
        $year = trim($range[$index] ?? '');
        if (preg_match('/^\d{1,4}$/', $year) && (int) $year > 0) {
            return (int) $year;
        }

        return (int) Mage::helper('core/clock')->format('Y');
    }

    /**
     * Save internal value of option in infoBuy_request
     *
     * @param  string              $internalValue Datetime value in internal format
     * @throws Mage_Core_Exception
     */
    protected function _setInternalInRequest($internalValue)
    {
        $requestOptions = $this->getRequest()->getOptions();
        $requestOptions[$this->getOption()->getId()] ??= [];

        $requestOptions[$this->getOption()->getId()]['date_internal'] = $internalValue;
        $this->getRequest()->setOptions($requestOptions);
    }

    /**
     * Does option have date?
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    protected function _dateExists()
    {
        return in_array($this->getOption()->getType(), [
            Mage_Catalog_Model_Product_Option::OPTION_TYPE_DATE,
            Mage_Catalog_Model_Product_Option::OPTION_TYPE_DATE_TIME,
        ]);
    }

    /**
     * Does option have time?
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    protected function _timeExists()
    {
        return in_array($this->getOption()->getType(), [
            Mage_Catalog_Model_Product_Option::OPTION_TYPE_DATE_TIME,
            Mage_Catalog_Model_Product_Option::OPTION_TYPE_TIME,
        ]);
    }
    /**
     * @return (null | array)|null
     */
    public function getUserValue()
    {
        return $this->getDataByKey('user_value');
    }
}
