<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Varien_Data
 */
/**
 * Data form abstract class
 *
 * @package    Varien_Data
 *
 * @method $this  setAfterElementHtml(string $value)
 * @method $this  setClass(string $value)
 * @method $this  setContainer(Varien_Data_Form $value)
 * @method $this  setExtType(string $value)
 * @method $this  setLabel(string $value)
 * @method $this  setName(string $value)
 * @method $this  setValues(array|int|string $value)
 * @method $this  unsCanUseDefaultValue()
 * @method $this  unsCanUseWebsiteValue()
 * @method $this  unsScope()
 */
abstract class Varien_Data_Form_Element_Abstract extends Varien_Data_Form_Abstract
{
    protected $_id;

    protected $_type;

    protected $_form;

    protected $_elements;

    /**
     * @var Varien_Data_Form_Element_Renderer_Interface
     */
    protected $_renderer;

    /**
     * Varien_Data_Form_Element_Abstract constructor.
     * @param array $attributes
     */
    public function __construct($attributes = [])
    {
        parent::__construct($attributes);
        $this->_renderer = Varien_Data_Form::getElementRenderer();
    }

    /**
     * Add form element
     *
     * @param  false|string $after
     * @return $this
     */
    #[Override]
    public function addElement(Varien_Data_Form_Element_Abstract $element, $after = false)
    {
        if ($this->getForm()) {
            $this->getForm()->checkElementId($element->getId());
            $this->getForm()->addElementToCollection($element);
        }

        parent::addElement($element, $after);
        return $this;
    }

    /**
     * @return string
     */
    #[Override]
    public function getId()
    {
        return $this->_id;
    }

    /**
     * @return string
     */
    public function getType()
    {
        return $this->_type;
    }

    /**
     * @return Varien_Data_Form
     */
    public function getForm()
    {
        return $this->_form;
    }

    /**
     * @param  string $id
     * @return $this
     */
    #[Override]
    public function setId($id)
    {
        $this->_id = $id;
        $this->setData('html_id', $id);
        return $this;
    }

    /**
     * @return string
     */
    public function getHtmlId()
    {
        return $this->getForm()->getHtmlIdPrefix() . $this->getDataByKey('html_id') . $this->getForm()->getHtmlIdSuffix();
    }

    /**
     * @return string
     */
    public function getName()
    {
        $name = $this->getDataByKey('name');
        if ($suffix = $this->getForm()->getFieldNameSuffix()) {
            return $this->getForm()->addSuffixToName($name, $suffix);
        }

        return $name;
    }

    /**
     * @param  string $type
     * @return $this
     */
    public function setType($type)
    {
        $this->_type = $type;
        $this->setData('type', $type);
        return $this;
    }

    /**
     * @param  Varien_Data_Form_Abstract $form
     * @return $this
     */
    public function setForm($form)
    {
        $this->_form = $form;
        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function removeField($elementId)
    {
        $this->getForm()->removeField($elementId);
        return parent::removeField($elementId);
    }

    /**
     * @return array<int, string>
     */
    public function getHtmlAttributes()
    {
        return ['type', 'title', 'class', 'style', 'onclick', 'onchange', 'disabled', 'readonly', 'tabindex'];
    }

    /**
     * @param  string $class
     * @return $this
     */
    public function addClass($class)
    {
        $oldClass = $this->getClass();
        $this->setClass($oldClass . ' ' . $class);
        return $this;
    }

    /**
     * Remove CSS class
     *
     * @param  string $class
     * @return $this
     */
    public function removeClass($class)
    {
        $classes = array_unique(explode(' ', $this->getClass()));
        $key = array_search($class, $classes);
        if ($key !== false) {
            unset($classes[$key]);
        }

        $this->setClass(implode(' ', $classes));
        return $this;
    }

    /**
     * @param  string $string
     * @return string
     */
    protected function _escape($string)
    {
        return htmlspecialchars((string) $string, ENT_COMPAT);
    }

    /**
     * Escape a value for use inside a quoted HTML attribute
     *
     * Quotes are escaped. Existing entities are not encoded again, like Varien_Object::serialize().
     *
     * @param  mixed  $value
     * @return string
     */
    protected function _escapeAttribute($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    /**
     * @param  null|string $index
     * @return string
     */
    public function getEscapedValue($index = null)
    {
        $value = $this->getValue($index);

        if ($filter = $this->getValueFilter()) {
            $value = $filter->filter($value);
        }

        return $this->_escape((string) $value);
    }

    /**
     * @return $this
     */
    public function setRenderer(Varien_Data_Form_Element_Renderer_Interface $renderer)
    {
        $this->_renderer = $renderer;
        return $this;
    }

    /**
     * @return Varien_Data_Form_Element_Renderer_Interface
     */
    public function getRenderer()
    {
        return $this->_renderer;
    }

    final public function getTestId(): string
    {
        return 'input-' . str_replace('_', '-', $this->getHtmlId());
    }

    /**
     * @return string
     */
    public function getElementHtml()
    {
        $html = '<input id="' . $this->getHtmlId() . '"
            name="' . $this->getName() . '"
            value="' . $this->getEscapedValue() . '"
            data-test="' . $this->getTestId() . '"
            ' . $this->serialize($this->getHtmlAttributes()) . '
            />'
            . "\n";
        return $html . $this->getAfterElementHtml();
    }

    /**
     * @return string
     */
    public function getAfterElementHtml()
    {
        return $this->getDataByKey('after_element_html');
    }

    /**
     * Render HTML for element's label
     *
     * @param  string $idSuffix
     * @return string
     */
    public function getLabelHtml($idSuffix = '')
    {
        if (!is_null($this->getLabel())) {
            return '<label for="' . $this->getHtmlId() . $idSuffix . '">' . $this->_escape($this->getLabel())
                  . ($this->getRequired() ? ' <span class="required">*</span>' : '') . '</label>' . "\n";
        }

        return '';
    }

    /**
     * @return string
     */
    public function getDefaultHtml()
    {
        $html = $this->getDataByKey('default_html');
        if (is_null($html)) {
            $html = ($this->getNoSpan() === true) ? '' : '<span class="field-row">' . "\n";
            $html .= $this->getLabelHtml();
            $html .= $this->getElementHtml();
            $html .= ($this->getNoSpan() === true) ? '' : '</span>' . "\n";
        }

        return $html;
    }

    /**
     * @return string
     */
    public function getHtml()
    {
        if ($this->getRequired()) {
            $this->addClass('required-entry');
        }

        if ($this->_renderer) {
            return $this->_renderer->render($this);
        }

        return $this->getDefaultHtml();
    }

    /**
     * @return string
     */
    public function toHtml()
    {
        return $this->getHtml();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function serialize($attributes = [], $valueSeparator = '=', $fieldSeparator = ' ', $quote = '"')
    {
        if (in_array('disabled', $attributes) && !empty($this->_data['disabled'])) {
            $this->_data['disabled'] = 'disabled';
        } else {
            unset($this->_data['disabled']);
        }

        if (in_array('checked', $attributes) && !empty($this->_data['checked'])) {
            $this->_data['checked'] = 'checked';
        } else {
            unset($this->_data['checked']);
        }

        return parent::serialize($attributes, $valueSeparator, $fieldSeparator, $quote);
    }

    /**
     * @return bool
     */
    public function getReadonly()
    {
        if ($this->hasData('readonly_disabled')) {
            return $this->_getData('readonly_disabled');
        }

        return $this->_getData('readonly');
    }

    /**
     * @return string
     */
    public function getHtmlContainerId()
    {
        if ($this->hasData('container_id')) {
            return $this->getDataByKey('container_id');
        }

        if ($idPrefix = $this->getForm()->getFieldContainerIdPrefix()) {
            return $idPrefix . $this->getId();
        }

        return '';
    }

    /**
     * Add specified values to element values
     *
     * @param  array|int|string $values
     * @param  bool             $overwrite
     * @return $this
     */
    public function addElementValues($values, $overwrite = false)
    {
        if (empty($values) || (is_string($values) && trim($values) === '')) {
            return $this;
        }

        if (!is_array($values)) {
            $values = Mage::helper('core')->escapeHtml(trim($values));
            $values = [$values => $values];
        }

        $elementValues = $this->getValues();
        if (!empty($elementValues)) {
            foreach ($values as $key => $value) {
                if ((isset($elementValues[$key]) && $overwrite) || !isset($elementValues[$key])) {
                    $elementValues[$key] = Mage::helper('core')->escapeHtml($value);
                }
            }

            $values = $elementValues;
        }

        $this->setValues($values);

        return $this;
    }
    /**
     * @return string|null
     */
    public function getClass()
    {
        return $this->getDataByKey('class');
    }
    /**
     * @return string|null
     */
    public function getLabel()
    {
        return $this->getDataByKey('label');
    }
    /**
     * @return bool|null
     */
    public function getNoSpan()
    {
        return $this->getDataByKey('no_span');
    }
    /**
     * @return bool|null
     */
    public function getRequired()
    {
        return $this->getDataByKey('required');
    }
    /**
     * @return string|null
     */
    public function getValue()
    {
        return $this->getDataByKey('value');
    }
    /**
     * @return array|null
     */
    public function getValues()
    {
        return $this->getDataByKey('values');
    }
}
