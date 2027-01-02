<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Rule
 */

/**
 * Abstract Rule entity data model
 *
 * @package    Mage_Rule
 *
 * @method string getActionsSerialized()
 * @method string getConditionsSerialized()
 * @method array  getCustomerGroupIds()
 * @method float  getDiscountAmount()
 * @method bool   hasActionsSerialized()
 * @method bool   hasConditionsSerialized()
 * @method bool   hasCustomerGroupIds()
 * @method bool   hasDiscountAmount()
 * @method bool   hasWebsiteIds()
 * @method $this  setActionsSerialized(string $value)
 * @method $this  setConditionsSerialized(string $value)
 * @method $this  setCustomerGroupIds(array $value)
 * @method $this  setStoreTexts(array<int, array{name?: string, description?: string}> $texts)
 * @method $this  setWebsiteIds(array $value)
 * @method $this  unsActions()
 * @method $this  unsActionsSerialized()
 * @method $this  unsConditions()
 * @method $this  unsConditionsSerialized()
 */
abstract class Mage_Rule_Model_Abstract extends Mage_Core_Model_Abstract
{
    /** @var null|array<int, array{name: ?string, description: ?string}> */
    private ?array $storedTexts = null;

    public function getStoreName(null|int|Mage_Core_Model_Store|string $store = null): string
    {
        return $this->getStoreText('name', $store);
    }

    public function getStoreDescription(null|int|Mage_Core_Model_Store|string $store = null): string
    {
        return $this->getStoreText('description', $store);
    }

    private function getStoreText(string $field, null|int|Mage_Core_Model_Store|string $store): string
    {
        $storeId = (int) Mage::app()->getStore($store)->getId();
        $default = (string) $this->getData($field);
        if ($storeId === Mage_Core_Model_App::ADMIN_STORE_ID) {
            return $default;
        }

        if ((int) $this->getData('text_store_id') === $storeId && !$this->hasData('store_texts')) {
            return $this->getData('store_' . $field) ?? $default;
        }

        $value = $this->getStoreTexts()[$storeId][$field] ?? '';
        return !is_string($value) || trim($value) === '' ? $default : $value;
    }

    /**
     * Return only overrides. Reading a translation must not mark it for saving.
     *
     * @return array<int, array{name?: ?string, description?: ?string}>
     */
    public function getStoreTexts(): array
    {
        if ($this->storedTexts === null) {
            /** @var Mage_Rule_Model_Resource_Abstract $resource */
            $resource = $this->getResource();
            $this->storedTexts = $this->getId() !== null ? $resource->getStoreTexts((int) $this->getId()) : [];
        }

        $changes = $this->getData('store_texts');
        if (!is_array($changes)) {
            return $this->storedTexts;
        }

        return array_replace_recursive($this->storedTexts, $changes);
    }

    #[Override]
    protected function _afterLoad()
    {
        $this->storedTexts = null;
        return parent::_afterLoad();
    }

    #[Override]
    protected function _afterSave()
    {
        if ($this->hasData('store_texts')) {
            $this->storedTexts = null;
            $this->unsetData('store_texts');
            $this->unsetData('text_store_id');
        }

        return parent::_afterSave();
    }

    private function validateStoreTexts(Varien_Object $data): ?string
    {
        if (!$data->hasData('store_texts')) {
            return null;
        }

        $texts = $data->getData('store_texts');
        if (!is_array($texts) || $this->isReadonly()) {
            return Mage::helper('rule')->__('Invalid rule translations.');
        }

        $stores = Mage::app()->getStores();
        $error = null;
        foreach ($texts as $storeId => $fields) {
            $error = isset($stores[$storeId]) && is_array($fields)
                ? $this->validateStoreFields($fields)
                : Mage::helper('rule')->__('Invalid rule translations.');
            if ($error !== null) {
                break;
            }
        }

        return $error;
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    private function validateStoreFields(array $fields): ?string
    {
        $helper = Mage::helper('rule');
        foreach ($fields as $field => $value) {
            if (!in_array($field, ['name', 'description'], true) || !is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
                return $helper->__('Invalid rule translations.');
            }

            $error = match (true) {
                $field === 'name' && mb_strlen($value, 'UTF-8') > 255 => $helper->__('The translated rule name cannot exceed 255 characters.'),
                $field === 'description' && strlen($value) > 65535 => $helper->__('The translated description cannot exceed 65535 bytes.'),
                default => null,
            };
            if ($error !== null) {
                return $error;
            }
        }

        return null;
    }

    /**
     * Store rule combine conditions model
     *
     * @var Mage_Rule_Model_Condition_Combine
     */
    protected $_conditions;

    /**
     * Store rule actions model
     *
     * @var Mage_Rule_Model_Action_Collection
     */
    protected $_actions;

    /**
     * Store rule form instance
     *
     * @var Varien_Data_Form
     */
    protected $_form;

    /**
     * Is model can be deleted flag
     *
     * @var bool
     */
    protected $_isDeleteable = true;

    /**
     * Is model readonly
     *
     * @var bool
     */
    protected $_isReadonly = false;

    /**
     * Getter for rule combine conditions instance
     *
     * @return Mage_Rule_Model_Condition_Combine
     */
    abstract public function getConditionsInstance();

    /**
     * Getter for rule actions collection instance
     *
     * @return Mage_Rule_Model_Action_Collection
     */
    abstract public function getActionsInstance();

    /**
     * Prepare select for condition
     *
     * @param  int              $storeId
     * @return Varien_Db_Select
     */
    public function getProductFlatSelect($storeId)
    {
        /** @var Mage_Rule_Model_Resource_Abstract $resource */
        $resource = $this->getResource();

        return $resource->getProductFlatSelect($storeId, $this->getConditions());
    }

    /**
     * Prepare data before saving
     *
     * @return $this
     */
    #[Override]
    protected function _beforeSave()
    {
        $error = $this->validateStoreTexts($this);
        if ($error !== null) {
            Mage::throwException($error);
        }

        // Check if discount amount not negative
        if ($this->hasDiscountAmount() && (int) $this->getDiscountAmount() < 0) {
            Mage::throwException(Mage::helper('rule')->__('Invalid discount amount.'));
        }

        // Serialize conditions
        if ($this->getConditions()) {
            $this->setConditionsSerialized(serialize($this->getConditions()->asArray()));
            $this->unsConditions();
        }

        // Serialize actions
        if ($this->getActions()) {
            $this->setActionsSerialized(serialize($this->getActions()->asArray()));
            $this->unsActions();
        }

        /**
         * Prepare website Ids if applicable and if they were set as string in comma separated format.
         * Backwards compatibility.
         */
        if ($this->hasWebsiteIds()) {
            $websiteIds = $this->getWebsiteIds();
            if (is_string($websiteIds) && $websiteIds !== '') {
                $this->setWebsiteIds(explode(',', $websiteIds));
            }
        }

        /**
         * Prepare customer group Ids if applicable and if they were set as string in comma separated format.
         * Backwards compatibility.
         */
        if ($this->hasCustomerGroupIds()) {
            $groupIds = $this->getCustomerGroupIds();
            if (is_string($groupIds) && $groupIds !== '') {
                $this->setCustomerGroupIds(explode(',', $groupIds));
            }
        }

        parent::_beforeSave();
        return $this;
    }

    /**
     * Set rule combine conditions model
     *
     * @param Mage_Rule_Model_Condition_Combine $conditions
     *
     * @return $this
     */
    public function setConditions($conditions)
    {
        $this->_conditions = $conditions;
        return $this;
    }

    /**
     * Retrieve rule combine conditions model
     *
     * @return Mage_Rule_Model_Condition_Combine
     */
    public function getConditions()
    {
        if (is_null($this->_conditions)) {
            $this->_resetConditions();
        }

        // Load rule conditions if it is applicable
        if ($this->hasConditionsSerialized()) {
            $conditions = $this->getConditionsSerialized();
            if (!empty($conditions)) {
                $conditions = Mage::helper('core/unserializeArray')->unserialize($conditions);
                if (is_array($conditions) && $conditions !== []) {
                    $this->_conditions->loadArray($conditions);
                }
            }

            $this->unsConditionsSerialized();
        }

        return $this->_conditions;
    }

    /**
     * Set rule actions model
     *
     * @param Mage_Rule_Model_Action_Collection $actions
     *
     * @return $this
     */
    public function setActions($actions)
    {
        $this->_actions = $actions;
        return $this;
    }

    /**
     * Retrieve rule actions model
     *
     * @return Mage_Rule_Model_Action_Collection
     */
    public function getActions()
    {
        if (!$this->_actions) {
            $this->_resetActions();
        }

        // Load rule actions if it is applicable
        if ($this->hasActionsSerialized()) {
            $actions = $this->getActionsSerialized();
            if (!empty($actions)) {
                $actions = Mage::helper('core/unserializeArray')->unserialize($actions);
                if (is_array($actions) && $actions !== []) {
                    $this->_actions->loadArray($actions);
                }
            }

            $this->unsActionsSerialized();
        }

        return $this->_actions;
    }

    /**
     * Reset rule combine conditions
     *
     * @param null|Mage_Rule_Model_Condition_Combine $conditions
     *
     * @return $this
     */
    protected function _resetConditions($conditions = null)
    {
        $conditions ??= $this->getConditionsInstance();

        $conditions->setRule($this)->setId('1')->setPrefix('conditions');
        $this->setConditions($conditions);

        return $this;
    }

    /**
     * Reset rule actions
     *
     * @param null|Mage_Rule_Model_Action_Collection $actions
     *
     * @return $this
     */
    protected function _resetActions($actions = null)
    {
        $actions ??= $this->getActionsInstance();

        $actions->setRule($this)->setId('1')->setPrefix('actions');
        $this->setActions($actions);

        return $this;
    }

    /**
     * Rule form getter
     *
     * @return Varien_Data_Form
     */
    public function getForm()
    {
        if (!$this->_form) {
            $this->_form = new Varien_Data_Form();
        }

        return $this->_form;
    }

    /**
     * Initialize rule model data from array
     *
     * The condition and action trees are built only from the posted trees, never from posted serialized values,
     * and each condition must be a rule condition whose attribute is one the condition offers. An attribute the
     * condition no longer offers is kept when the rule already had it, so that a rule can still be saved after
     * an attribute stops being available for promo rule conditions.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function loadPost(array $data)
    {
        unset($data['conditions_serialized'], $data['actions_serialized']);
        $storedAttributes = $this->_getStoredConditionAttributes();

        $arr = $this->_convertFlatToRecursive($data);
        if (isset($arr['conditions'])) {
            $this->getConditions()->setConditions([])->loadArray($arr['conditions'][1]);
            $this->_validateConditionTree($this->getConditions(), $storedAttributes);
        }

        if (isset($arr['actions'])) {
            $this->getActions()->setActions([])->loadArray($arr['actions'][1], 'actions');
            $this->_validateConditionTree($this->getActions(), $storedAttributes);
        }

        return $this;
    }

    /**
     * Get the attributes of the conditions and actions the rule has before a post is loaded, by condition type
     *
     * @return array<string, array<string, true>>
     */
    protected function _getStoredConditionAttributes(): array
    {
        $trees = [];
        foreach (['conditions' => $this->_conditions, 'actions' => $this->_actions] as $key => $model) {
            if ($model instanceof Mage_Rule_Model_Condition_Abstract || $model instanceof Mage_Rule_Model_Action_Collection) {
                $trees[] = $model->asArray();
            }

            $serialized = $this->getData($key . '_serialized');
            if (is_string($serialized) && $serialized !== '') {
                try {
                    $trees[] = Mage::helper('core/unserializeArray')->unserialize($serialized);
                } catch (Exception) {
                    // A stored value that cannot be read grants nothing.
                }
            }
        }

        $attributes = [];
        while ($trees !== []) {
            $node = array_pop($trees);
            if (!is_array($node)) {
                continue;
            }

            if (isset($node['type'], $node['attribute']) && is_string($node['type']) && is_string($node['attribute'])) {
                $attributes[$node['type']][$node['attribute']] = true;
            }

            foreach (['conditions', 'actions'] as $childKey) {
                if (isset($node[$childKey]) && is_array($node[$childKey])) {
                    array_push($trees, ...array_values($node[$childKey]));
                }
            }
        }

        return $attributes;
    }

    /**
     * Refuse a posted condition or action tree with a node that is not a rule condition (or, under an action
     * collection, a rule action), or with an attribute its condition does not offer
     *
     * @param  Mage_Rule_Model_Action_Abstract|Mage_Rule_Model_Condition_Abstract $node
     * @param  array<string, array<string, true>>                                 $storedAttributes from _getStoredConditionAttributes()
     * @throws Mage_Core_Exception
     */
    protected function _validateConditionTree($node, array $storedAttributes): void
    {
        $this->_validateConditionAttribute($node, $storedAttributes);

        if ($node instanceof Mage_Rule_Model_Condition_Combine) {
            $children = $node->getConditions();
            $childClass = Mage_Rule_Model_Condition_Abstract::class;
        } elseif ($node instanceof Mage_Rule_Model_Action_Collection) {
            $children = $node->getActions();
            $childClass = Mage_Rule_Model_Action_Abstract::class;
        } else {
            return;
        }

        foreach (is_array($children) ? $children : [] as $child) {
            if (!$child instanceof $childClass || $child instanceof Mage_Rule_Model_Action_Collection) {
                Mage::throwException(Mage::helper('rule')->__('The rule condition is not valid.'));
            }

            $this->_validateConditionTree($child, $storedAttributes);
        }
    }

    /**
     * Refuse a condition or action whose attribute is not one of its attribute options
     *
     * A condition without attribute options (such as a combination) has nothing to check. An attribute the
     * rule already had for the same condition type is accepted when it is a plain attribute code.
     *
     * @param  Mage_Rule_Model_Action_Abstract|Mage_Rule_Model_Condition_Abstract $node
     * @param  array<string, array<string, true>>                                 $storedAttributes
     * @throws Mage_Core_Exception
     */
    protected function _validateConditionAttribute($node, array $storedAttributes): void
    {
        $options = $node->getAttributeOption();
        if (!is_array($options) || $options === []) {
            return;
        }

        $attribute = $node->getAttribute();
        if ((is_string($attribute) || is_int($attribute)) && array_key_exists($attribute, $options)) {
            return;
        }

        $type = $node->getType();
        if (is_string($attribute)
            && is_string($type)
            && isset($storedAttributes[$type][$attribute])
            && preg_match('/^[A-Za-z0-9_]+$/D', $attribute) === 1
        ) {
            return;
        }

        Mage::throwException(Mage::helper('rule')->__(
            'The condition attribute "%s" is not available. Remove the condition and save the rule again.',
            Mage::helper('core')->escapeHtml(is_scalar($attribute) ? (string) $attribute : ''),
        ));
    }

    /**
     * Set specified data to current rule.
     * Set conditions and actions recursively.
     * Convert dates into Zend_Date.
     *
     * @return array<void>|array{mixed, mixed}
     */
    protected function _convertFlatToRecursive(array $data)
    {
        $arr = [];
        foreach ($data as $key => $value) {
            if (($key === 'conditions' || $key === 'actions') && is_array($value)) {
                foreach ($value as $id => $data) {
                    $path = explode('--', $id);
                    $node = & $arr;
                    for ($i = 0, $l = count($path); $i < $l; $i++) {
                        $node = & $node[$key][$path[$i]] ?? [];
                    }

                    foreach ($data as $index => $val) {
                        $node[$index] = $val;
                    }
                }
            } else {
                /**
                 * Convert dates into Zend_Date
                 */
                if (in_array($key, ['from_date', 'to_date'], true) && $value) {
                    $value = Mage::app()->getLocale()->date(
                        $value,
                        Varien_Date::DATE_INTERNAL_FORMAT,
                        null,
                        false,
                    );
                }

                $this->setData($key, $value);
            }
        }

        return $arr;
    }

    /**
     * Validate rule conditions to determine if rule can run
     *
     * @return bool
     */
    public function validate(Varien_Object $object)
    {
        return $this->getConditions()->validate($object);
    }

    /**
     * Validate rule data
     *
     * @return array|bool - return true if validation passed successfully. Array with errors description otherwise
     */
    public function validateData(Varien_Object $object)
    {
        $result   = [];
        $error = $this->validateStoreTexts($object);
        if ($error !== null) {
            $result[] = $error;
        }

        $fromDate = null;
        $toDate = null;

        if ($object->hasFromDate() && $object->hasToDate()) {
            $fromDate = $object->getFromDate();
            $toDate = $object->getToDate();
        }

        if ($fromDate && $toDate) {
            $fromDate = new Zend_Date($fromDate, Varien_Date::DATE_INTERNAL_FORMAT);
            $toDate = new Zend_Date($toDate, Varien_Date::DATE_INTERNAL_FORMAT);

            if ($fromDate->compare($toDate) === 1) {
                $result[] = Mage::helper('rule')->__('End Date must be greater than Start Date.');
            }
        }

        if ($object->hasWebsiteIds()) {
            $websiteIds = $object->getWebsiteIds();
            if (empty($websiteIds)) {
                $result[] = Mage::helper('rule')->__('Websites must be specified.');
            }
        }

        if ($object->hasCustomerGroupIds()) {
            $customerGroupIds = $object->getCustomerGroupIds();
            if (empty($customerGroupIds)) {
                $result[] = Mage::helper('rule')->__('Customer Groups must be specified.');
            }
        }

        return $result === [] ? true : $result;
    }

    /**
     * Check availability to delete rule
     *
     * @return bool
     */
    public function isDeleteable()
    {
        return $this->_isDeleteable;
    }

    /**
     * Set is rule can be deleted flag
     *
     * @param bool $value
     *
     * @return $this
     */
    public function setIsDeleteable($value)
    {
        $this->_isDeleteable = (bool) $value;
        return $this;
    }

    /**
     * Check if rule is readonly
     *
     * @return bool
     */
    public function isReadonly()
    {
        return $this->_isReadonly;
    }

    /**
     * Set is readonly flag to rule
     *
     * @param bool $value
     *
     * @return $this
     */
    public function setIsReadonly($value)
    {
        $this->_isReadonly = (bool) $value;
        return $this;
    }

    /**
     * Get rule associated website Ids
     *
     * @return array
     */
    public function getWebsiteIds()
    {
        if (!$this->hasWebsiteIds()) {
            $websiteIds = $this->_getResource()->getWebsiteIds($this->getId());
            $this->setData('website_ids', (array) $websiteIds);
        }

        return $this->_getData('website_ids');
    }

    /**
     * @param string $format
     *
     * @return string
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_7_0_0)]
    public function asString($format = '')
    {
        return '';
    }

    /**
     * @return string
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_7_0_0)]
    public function asHtml()
    {
        return '';
    }

    /**
     * Returns rule as an array for admin interface
     *
     * @return array<void>
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_7_0_0)]
    public function asArray(array $arrAttributes = [])
    {
        return [];
    }

    /**
     * Combine website ids to string
     *
     * @return $this
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_7_0_0)]
    protected function _prepareWebsiteIds()
    {
        return $this;
    }
}
