<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Catalog product option select type
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Product_Option_Type_Select extends Mage_Catalog_Model_Product_Option_Type_Default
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
        $valueIds = $this->_normalizeValueIds($this->getUserValue());
        if ($valueIds === null) {
            $this->setIsValid(false);
            Mage::throwException(Mage::helper('catalog')->__('Please specify the product required option <em>%s</em>.', $option->getTitle()));
        }

        if ($valueIds === [] && $option->getIsRequire() && !$this->getSkipCheckRequiredOption()) {
            $this->setIsValid(false);
            Mage::throwException(Mage::helper('catalog')->__('Please specify the product required option <em>%s</em>.', $option->getTitle()));
        }

        if ($valueIds !== []) {
            // Every id must be a distinct value of this option
            $valuesCollection = $option->getOptionValuesByOptionId($valueIds, $this->getProduct()->getStoreId())
                ->load();
            if ($valuesCollection->count() !== count($valueIds)) {
                $this->setIsValid(false);
                Mage::throwException(Mage::helper('catalog')->__('Please specify the product required option <em>%s</em>.', $option->getTitle()));
            }
        }

        if ($this->getIsValid()) {
            if ($this->_isSingleSelection()) {
                $this->setUserValue($valueIds === [] ? null : reset($valueIds));
            } else {
                $this->setUserValue($valueIds);
            }
        }

        return $this;
    }

    /**
     * Validate the submitted value ids of this option
     *
     * Ids must be plain positive integers, and a checkbox or multiple select option must not repeat one.
     * MySQL compares '5x' or '5,5' with an integer column as 5, so a malformed id would pass the lookup
     * above, while the price is calculated from the stored string.
     *
     * A multiple selection takes an array of ids, or the comma-separated form it is stored in.
     * Empty elements are ignored.
     *
     * @param  mixed      $value
     * @return null|int[] null when the value is malformed
     */
    protected function _normalizeValueIds($value)
    {
        if (in_array($value, [null, '', '0', 0, []], true)) {
            return [];
        }

        if ($this->_isSingleSelection()) {
            if (!is_scalar($value)) {
                return null;
            }

            $values = [$value];
        } elseif (is_array($value)) {
            $values = $value;
        } elseif (is_string($value)) {
            $values = explode(',', $value);
        } elseif (is_int($value)) {
            $values = [$value];
        } else {
            return null;
        }

        $ids = [];
        foreach ($values as $element) {
            if (in_array($element, ['', null, '0', 0], true)) {
                continue;
            }

            if (is_string($element) && ctype_digit($element)) {
                $element = (int) $element;
            }

            if (!is_int($element) || $element <= 0 || in_array($element, $ids, true)) {
                return null;
            }

            $ids[] = $element;
        }

        return $ids;
    }

    /**
     * Split a stored multiple selection value into its value ids
     *
     * A repeated id was stored before value ids were validated. It is priced once, and the
     * listener error keeps the item from being ordered until the customer reconfigures it.
     *
     * @param  string   $optionValue
     * @return string[]
     */
    protected function _getStoredValueIds($optionValue)
    {
        $values = explode(',', (string) $optionValue);
        $uniqueValues = array_unique($values);
        if (count($uniqueValues) !== count($values) && $this->getListener()) {
            $this->getListener()
                ->setHasError(true)
                ->setMessage(
                    $this->_getWrongConfigurationMessage(),
                );
        }

        return $uniqueValues;
    }

    /**
     * Prepare option value for cart
     *
     * @return null|int|string Prepared option value
     */
    #[Override]
    public function prepareForCart()
    {
        if ($this->getIsValid() && $this->getUserValue()) {
            return is_array($this->getUserValue()) ? implode(',', $this->getUserValue()) : $this->getUserValue();
        }

        return null;
    }

    /**
     * Return formatted option value for quote option
     *
     * @param  string $optionValue Prepared for cart option value
     * @return string
     */
    #[Override]
    public function getFormattedOptionValue($optionValue)
    {
        $this->_formattedOptionValue ??= Mage::helper('core')->escapeHtml(
            $this->getEditableOptionValue($optionValue),
        );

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
     * Return currently unavailable product configuration message
     *
     * @return string
     */
    protected function _getWrongConfigurationMessage()
    {
        return Mage::helper('catalog')->__('Some of the selected item options are not currently available.');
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
        $option = $this->getOption();
        $result = '';
        if (!$this->_isSingleSelection()) {
            foreach ($this->_getStoredValueIds($optionValue) as $value) {
                $_result = $option->getValueById($value);
                if (!is_null($_result)) {
                    $result .= $_result->getTitle() . ', ';
                } elseif ($this->getListener()) {
                    $this->getListener()
                            ->setHasError(true)
                            ->setMessage(
                                $this->_getWrongConfigurationMessage(),
                            );
                    $result = '';
                    break;
                }
            }

            $result = Mage::helper('core/string')->substr($result, 0, -2);
        } elseif ($this->_isSingleSelection()) {
            $_result = $option->getValueById($optionValue);
            if (!is_null($_result)) {
                $result = $_result->getTitle();
            } elseif ($this->getListener()) {
                $this->getListener()
                        ->setHasError(true)
                        ->setMessage(
                            $this->_getWrongConfigurationMessage(),
                        );
            }
        } else {
            $result = $optionValue;
        }

        return $result;
    }

    /**
     * Parse user input value and return cart prepared value, i.e. "one, two" => "1,2"
     *
     * @param  string      $optionValue
     * @param  array       $productOptionValues Values for product option
     * @return null|string
     */
    #[Override]
    public function parseOptionValue($optionValue, $productOptionValues)
    {
        $_values = [];
        if (!$this->_isSingleSelection()) {
            foreach (explode(',', $optionValue) as $value) {
                $value = trim($value);
                if (array_key_exists($value, $productOptionValues)) {
                    $_values[] = $productOptionValues[$value];
                }
            }
        } elseif ($this->_isSingleSelection() && array_key_exists($optionValue, $productOptionValues)) {
            $_values[] = $productOptionValues[$optionValue];
        }

        if ($_values !== []) {
            return implode(',', $_values);
        }

        return null;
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
        if (!$this->_isSingleSelection()) {
            return explode(',', $optionValue);
        }

        return $optionValue;
    }

    /**
     * Return Price for selected option
     *
     * @param  string $optionValue Prepared for cart option value
     * @param  float  $basePrice
     * @return float
     */
    #[Override]
    public function getOptionPrice($optionValue, $basePrice)
    {
        $option = $this->getOption();
        $result = 0;

        if (!$this->_isSingleSelection()) {
            foreach ($this->_getStoredValueIds($optionValue) as $value) {
                $_result = $option->getValueById($value);
                if (!is_null($_result)) {
                    $result += $this->_getChargableOptionPrice(
                        $_result->getPrice(),
                        $_result->getPriceType() == 'percent',
                        $basePrice,
                    );
                } elseif ($this->getListener()) {
                    $this->getListener()
                            ->setHasError(true)
                            ->setMessage(
                                $this->_getWrongConfigurationMessage(),
                            );
                    break;
                }
            }
        } elseif ($this->_isSingleSelection()) {
            $_result = $option->getValueById($optionValue);
            if (!is_null($_result)) {
                $result = $this->_getChargableOptionPrice(
                    $_result->getPrice(),
                    $_result->getPriceType() == 'percent',
                    $basePrice,
                );
            } elseif ($this->getListener()) {
                $this->getListener()
                        ->setHasError(true)
                        ->setMessage(
                            $this->_getWrongConfigurationMessage(),
                        );
            }
        }

        return $result;
    }

    /**
     * Return SKU for selected option
     *
     * @param  string $optionValue  Prepared for cart option value
     * @param  string $skuDelimiter Delimiter for Sku parts
     * @return string
     */
    #[Override]
    public function getOptionSku($optionValue, $skuDelimiter)
    {
        $option = $this->getOption();

        if (!$this->_isSingleSelection()) {
            $skus = [];
            foreach ($this->_getStoredValueIds($optionValue) as $value) {
                $optionSku = $option->getValueById($value);
                if (!is_null($optionSku)) {
                    $skus[] = $optionSku->getSku();
                } elseif ($this->getListener()) {
                    $this->getListener()
                            ->setHasError(true)
                            ->setMessage(
                                $this->_getWrongConfigurationMessage(),
                            );
                    break;
                }
            }

            $result = implode($skuDelimiter, $skus);
        } elseif ($this->_isSingleSelection()) {
            $optionSku = $option->getValueById($optionValue);
            if (!is_null($optionSku)) {
                return $optionSku->getSku();
            }

            if ($this->getListener()) {
                $this->getListener()
                        ->setHasError(true)
                        ->setMessage(
                            $this->_getWrongConfigurationMessage(),
                        );
            }

            return '';
        } else {
            $result = parent::getOptionSku($optionValue, $skuDelimiter);
        }

        return $result;
    }

    /**
     * Check if option has single or multiple values selection
     *
     * @return bool
     */
    protected function _isSingleSelection()
    {
        $_single = [
            Mage_Catalog_Model_Product_Option::OPTION_TYPE_DROP_DOWN,
            Mage_Catalog_Model_Product_Option::OPTION_TYPE_RADIO,
        ];
        return in_array($this->getOption()->getType(), $_single);
    }
}
