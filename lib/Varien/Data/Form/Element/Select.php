<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Varien_Data
 */
/**
 * Form select element
 *
 * @package    Varien_Data
 */
class Varien_Data_Form_Element_Select extends Varien_Data_Form_Element_Abstract
{
    /**
     * Varien_Data_Form_Element_Select constructor.
     * @param array $attributes
     */
    public function __construct($attributes = [])
    {
        parent::__construct($attributes);
        $this->setType('select');
        $this->setExtType('combobox');
        $this->_prepareOptions();
    }

    /**
     * @return string
     */
    #[Override]
    public function getElementHtml()
    {
        $this->addClass('select');
        $html = '<select id="' . $this->getHtmlId() . '"
            name="' . $this->getName() . '"
            data-test="' . $this->getTestId() . '"
            ' . $this->serialize($this->getHtmlAttributes()) . '
            >'
            . "\n";

        $value = $this->getValue();
        if (!is_array($value)) {
            $value = [$value];
        }

        if ($values = $this->getValues()) {
            foreach ($values as $key => $option) {
                if (!is_array($option)) {
                    $html .= $this->_optionToHtml(
                        [
                            'value' => $key,
                            'label' => $option,
                        ],
                        $value,
                    );
                } elseif (is_array($option['value'])) {
                    $html .= '<optgroup label="' . $this->_escapeAttribute($option['label']) . '">' . "\n";
                    foreach ($option['value'] as $groupItem) {
                        $html .= $this->_optionToHtml($groupItem, $value);
                    }

                    $html .= '</optgroup>' . "\n";
                } else {
                    $html .= $this->_optionToHtml($option, $value);
                }
            }
        }

        $html .= '</select>' . "\n";
        return $html . $this->getAfterElementHtml();
    }

    /**
     * @param  array        $option
     * @param  array|string $selected
     * @return string
     */
    protected function _optionToHtml($option, $selected)
    {
        if (is_array($option['value'])) {
            $html = '<optgroup label="' . $this->_escapeAttribute($option['label']) . '">' . "\n";
            foreach ($option['value'] as $groupItem) {
                $html .= $this->_optionToHtml($groupItem, $selected);
            }

            $html .= '</optgroup>' . "\n";
        } else {
            $html = '<option value="' . $this->_escape($option['value']) . '"';
            $html .= isset($option['title']) ? 'title="' . $this->_escape($option['title']) . '"' : '';
            $html .= isset($option['style']) ? 'style="' . $this->_escapeAttribute($option['style']) . '"' : '';
            if (in_array($option['value'], $selected)) {
                $html .= ' selected="selected"';
            }

            $html .= '>' . $this->_escape($option['label']) . '</option>' . "\n";
        }

        return $html;
    }

    protected function _prepareOptions()
    {
        $values = $this->getValues();
        if (empty($values)) {
            $options = $this->getOptions();
            if (is_array($options)) {
                $values = [];
                foreach ($options as $value => $label) {
                    $values[] = ['value' => $value, 'label' => $label];
                }
            } elseif (is_string($options)) {
                $values = [['value' => $options, 'label' => $options]];
            }

            $this->setValues($values);
        }
    }

    /**
     * @return array<int, string>
     */
    #[Override]
    public function getHtmlAttributes()
    {
        return ['title', 'class', 'style', 'onclick', 'onchange', 'disabled', 'readonly', 'tabindex'];
    }
    /**
     * @return array|null
     */
    public function getOptions()
    {
        return $this->getDataByKey('options');
    }
}
