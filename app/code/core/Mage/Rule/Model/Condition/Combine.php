<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Rule
 */
/**
 * @package    Mage_Rule
 *
 * @method $this  setActions(array $value)
 * @method $this  setAggregator(string $value)
 * @method $this  setAggregatorOption(array $value)
 * @method $this  setValueOption(array $value)
 */
class Mage_Rule_Model_Condition_Combine extends Mage_Rule_Model_Condition_Abstract
{
    /**
     * Store all used condition models
     *
     * @var array
     */
    protected static $_conditionModels = [];

    /**
     * Prepare sql where by condition
     *
     * @return string
     */
    #[Override]
    public function prepareConditionSql()
    {
        $wheres = [];
        foreach ($this->getConditions() as $condition) {
            $conditionSql = $condition->prepareConditionSql();
            if ($conditionSql !== '') {
                $wheres[] = '(' . $conditionSql . ')';
            }
        }

        if ($wheres === []) {
            return '';
        }

        $delimiter = $this->getAggregator() == 'all' ? ' AND ' : ' OR ';
        return ' (' . implode($delimiter, $wheres) . ') ';
    }

    /**
     * Retrieve new object for each requested model.
     * If model is requested first time, store it at static array.
     *
     * It's made by performance reasons to avoid initialization of same models each time when rules are being processed.
     *
     * @param  string                                  $modelClass
     * @return bool|Mage_Rule_Model_Condition_Abstract
     */
    protected function _getNewConditionModelInstance($modelClass)
    {
        if (empty($modelClass)) {
            return false;
        }

        if (!array_key_exists($modelClass, self::$_conditionModels)) {
            $model = Mage::getModel($modelClass);
            self::$_conditionModels[$modelClass] = $model;
        } else {
            $model = self::$_conditionModels[$modelClass];
        }

        if (!$model) {
            return false;
        }

        return clone $model;
    }

    public function __construct()
    {
        parent::__construct();
        $this->setType('rule/condition_combine')
            ->setAggregator('all')
            ->setValue(true)
            ->setConditions([])
            ->setActions([]);

        $this->loadAggregatorOptions();
        if ($options = $this->getAggregatorOptions()) {
            foreach (array_keys($options) as $aggregator) {
                $this->setAggregator($aggregator);
                break;
            }
        }
    }

    /* start aggregator methods */
    /**
     * @return $this
     */
    public function loadAggregatorOptions()
    {
        $this->setAggregatorOption([
            'all' => static::$translate ? Mage::helper('rule')->__('ALL') : 'ALL',
            'any' => static::$translate ? Mage::helper('rule')->__('ANY') : 'ANY',
        ]);
        return $this;
    }

    /**
     * @return array
     */
    public function getAggregatorSelectOptions()
    {
        $opt = [];
        foreach ($this->getAggregatorOption() as $key => $value) {
            $opt[] = ['value' => $key, 'label' => $value];
        }

        return $opt;
    }

    /**
     * @return string
     */
    public function getAggregatorName()
    {
        return $this->getAggregatorOption($this->getAggregator());
    }

    /**
     * @return Varien_Data_Form_Element_Abstract
     */
    public function getAggregatorElement()
    {
        if (is_null($this->getAggregator())) {
            foreach (array_keys($this->getAggregatorOption()) as $key) {
                $this->setAggregator($key);
                break;
            }
        }

        $element = $this->getForm()->addField($this->getPrefix() . '__' . $this->getId() . '__aggregator', 'select', [
            'name' => 'rule[' . $this->getPrefix() . '][' . $this->getId() . '][aggregator]',
            'values' => $this->getAggregatorSelectOptions(),
            'value' => $this->getAggregator(),
            'value_name' => $this->getAggregatorName(),
        ]);

        $renderer = Mage::getBlockSingleton('rule/editable');
        if ($renderer instanceof Varien_Data_Form_Element_Renderer_Interface) {
            $element->setRenderer($renderer);
        }

        return $element;
    }

    /* end aggregator methods */

    /**
     * @return $this|Mage_Rule_Model_Condition_Abstract
     */
    #[Override]
    public function loadValueOptions()
    {
        $this->setValueOption([
            1 => static::$translate ? Mage::helper('rule')->__('TRUE') : 'TRUE',
            0 => static::$translate ? Mage::helper('rule')->__('FALSE') : 'FALSE',
        ]);
        return $this;
    }

    /**
     * @param  Mage_Rule_Model_Condition_Abstract $condition
     * @return $this
     */
    public function addCondition($condition)
    {
        $condition->setRule($this->getRule());
        $condition->setObject($this->getObject());
        $condition->setPrefix($this->getPrefix());

        $conditions = $this->getConditions();
        $conditions[] = $condition;

        if (!$condition->getId()) {
            $condition->setId($this->getId() . '--' . count($conditions));
        }

        $this->setData($this->getPrefix(), $conditions);
        return $this;
    }

    /**
     * @return string
     */
    #[Override]
    public function getValueElementType()
    {
        return 'select';
    }

    /**
     * Returns array containing conditions in the collection
     *
     * Output example:
     * array(
     *   'type'=>'combine',
     *   'operator'=>'ALL',
     *   'value'=>'TRUE',
     *   'conditions'=>array(
     *     {condition::asArray},
     *     {combine::asArray},
     *     {quote_item_combine::asArray}
     *   )
     * )
     *
     * @return array
     */
    #[Override]
    public function asArray(array $arrAttributes = [])
    {
        $out = parent::asArray();
        $out['aggregator'] = $this->getAggregator();

        foreach ($this->getConditions() as $condition) {
            $out['conditions'][] = $condition->asArray();
        }

        return $out;
    }

    /**
     * @param  string $containerKey
     * @param  string $itemKey
     * @return string
     */
    #[Override]
    public function asXml($containerKey = 'conditions', $itemKey = 'condition')
    {
        $xml = '<aggregator>' . $this->getAggregator() . '</aggregator>'
            . '<value>' . $this->getValue() . '</value>'
            . "<{$containerKey}>";
        foreach ($this->getConditions() as $condition) {
            $xml .= "<{$itemKey}>" . $condition->asXml() . "</{$itemKey}>";
        }

        return $xml . "</{$containerKey}>";
    }

    /**
     * @param  array|Mage_Rule_Model_Condition_Abstract $arr
     * @param  string                                   $key
     * @return $this
     */
    #[Override]
    public function loadArray($arr, $key = 'conditions')
    {
        $this->setAggregator($arr['aggregator'] ?? $arr['attribute'] ?? null)
            ->setValue($arr['value'] ?? $arr['operator'] ?? null);

        if (!empty($arr[$key]) && is_array($arr[$key])) {
            foreach ($arr[$key] as $condArr) {
                try {
                    $cond = $this->_getNewConditionModelInstance($condArr['type']);
                    if ($cond) {
                        $this->addCondition($cond);
                        $cond->loadArray($condArr, $key);
                    }
                } catch (Exception $exception) {
                    Mage::logException($exception);
                }
            }
        }

        return $this;
    }

    /**
     * @param  SimpleXMLElement|string $xml
     * @return $this
     */
    #[Override]
    public function loadXml($xml)
    {
        if (is_string($xml)) {
            $xml = simplexml_load_string($xml);
        }

        $arr = parent::loadXml($xml);
        foreach ($xml->conditions->children() as $condition) {
            $arr['conditions'] = parent::loadXml($condition);
        }

        $this->loadArray($arr);
        return $this;
    }

    /**
     * @return string
     * @throws Exception
     */
    #[Override]
    public function asHtml()
    {
        $html = $this->getTypeElement()->getHtml()
               . Mage::helper('rule')->__('If %s of these conditions are %s:', $this->getAggregatorElement()->getHtml(), $this->getValueElement()->getHtml());
        if ($this->getId() != '1') {
            $html .= $this->getRemoveLinkHtml();
        }

        return $html;
    }

    /**
     * @return Varien_Data_Form_Element_Abstract
     * @throws Exception
     */
    public function getNewChildElement()
    {
        $element = $this->getForm()->addField($this->getPrefix() . '__' . $this->getId() . '__new_child', 'select', [
            'name' => 'rule[' . $this->getPrefix() . '][' . $this->getId() . '][new_child]',
            'values' => $this->getNewChildSelectOptions(),
            'value_name' => $this->getNewChildName(),
        ]);

        $renderer = Mage::getBlockSingleton('rule/newchild');
        if ($renderer instanceof Varien_Data_Form_Element_Renderer_Interface) {
            $element->setRenderer($renderer);
        }

        return $element;
    }

    /**
     * @return string
     * @throws Exception
     */
    #[Override]
    public function asHtmlRecursive()
    {
        $html = $this->asHtml() . '<ul id="' . $this->getPrefix() . '__' . $this->getId() . '__children" class="rule-param-children">';
        foreach ($this->getConditions() as $cond) {
            $html .= '<li>' . $cond->asHtmlRecursive() . '</li>';
        }

        return $html . ('<li>' . $this->getNewChildElement()->getHtml() . '</li></ul>');
    }

    /**
     * @param  string $format
     * @return string
     */
    #[Override]
    public function asString($format = '')
    {
        return Mage::helper('rule')->__('If %s of these conditions are %s:', $this->getAggregatorName(), $this->getValueName());
    }

    /**
     * @param  int    $level
     * @return string
     */
    #[Override]
    public function asStringRecursive($level = 0)
    {
        $str = parent::asStringRecursive($level);
        foreach ($this->getConditions() as $cond) {
            $str .= "\n" . $cond->asStringRecursive($level + 1);
        }

        return $str;
    }

    /**
     * @return bool
     */
    #[Override]
    public function validate(Varien_Object $object)
    {
        if (!$this->getConditions()) {
            return true;
        }

        $all    = $this->getAggregator() === 'all';
        $true   = (bool) $this->getValue();

        foreach ($this->getConditions() as $cond) {
            $validated = $cond->validate($object);
            if ($all && $validated !== $true) {
                return false;
            }

            if (!$all && $validated === $true) {
                return true;
            }
        }

        return $all;
    }

    /**
     * @param  string $form
     * @return $this
     */
    public function setJsFormObject($form)
    {
        $this->setData('js_form_object', $form);
        foreach ($this->getConditions() as $condition) {
            $condition->setJsFormObject($form);
        }

        return $this;
    }

    /**
     * Get conditions, if current prefix is undefined use 'conditions' key
     *
     * @return Mage_Rule_Model_Condition_Product_Abstract[]
     */
    public function getConditions()
    {
        $key = $this->getPrefix() ? $this->getPrefix() : 'conditions';
        return $this->getData($key);
    }

    /**
     * Set conditions, if current prefix is undefined use 'conditions' key
     *
     * @param  Mage_Rule_Model_Condition_Product_Abstract[] $conditions
     * @return $this
     */
    public function setConditions($conditions)
    {
        $key = $this->getPrefix() ? $this->getPrefix() : 'conditions';
        return $this->setData($key, $conditions);
    }

    /**
     * Getter for "Conditions Combination" select option for recursive combines
     * @return array<string, bool|string>
     */
    protected function _getRecursiveChildSelectOption()
    {
        return ['value' => $this->getType(), 'label' => Mage::helper('rule')->__('Conditions Combination')];
    }
    /**
     * @return string|null
     */
    public function getAggregator()
    {
        return $this->getDataByKey('aggregator');
    }
    /**
     * @return string|null
     */
    public function getAggregatorOption()
    {
        return $this->getDataByKey('aggregator_option');
    }
    /**
     * @return array|null
     */
    public function getAggregatorOptions()
    {
        return $this->getDataByKey('aggregator_options');
    }
    /**
     * @return string|null
     */
    public function getPrefix()
    {
        return $this->getDataByKey('prefix');
    }
}
