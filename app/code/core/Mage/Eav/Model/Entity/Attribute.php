<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Eav
 */
/**
 * EAV Entity attribute model
 *
 * @package    Mage_Eav
 *
 * @method Mage_Eav_Model_Resource_Entity_Attribute            _getResource()
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Collection getCollection()
 * @method Mage_Eav_Model_Resource_Entity_Attribute            getResource()
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Collection getResourceCollection()
 * @method $this                                               setDefaultValue(int $value)
 * @method $this                                               setEntityAttributeId(int $value)
 * @method $this                                               setFrontendLabel(string $value)
 * @method $this                                               setIsFilterable(int $value)
 * @method $this                                               unsIsVisible()
 */
class Mage_Eav_Model_Entity_Attribute extends Mage_Eav_Model_Entity_Attribute_Abstract
{
    /**
     * Prefix of model events names
     *
     * @var string
     */
    protected $_eventPrefix                         = 'eav_entity_attribute';

    public const ATTRIBUTE_CODE_MAX_LENGTH                 = 30;

    /**
     * Format of a new or renamed attribute code
     *
     * Static attribute codes are used as column names in SQL, so a code may contain only identifier characters.
     * The admin attribute editor and the API are stricter and accept only lowercase codes.
     */
    public const ATTRIBUTE_CODE_PATTERN = '/^[a-zA-Z][a-zA-Z0-9_]*$/D';

    /**
     * Parameter name in event
     *
     * In observe method you can use $observer->getEvent()->getAttribute() in this case
     *
     * @var string
     */
    protected $_eventObject = 'attribute';

    public const CACHE_TAG         = 'EAV_ATTRIBUTE';

    protected $_cacheTag    = 'EAV_ATTRIBUTE';

    /**
     * Retrieve default attribute backend model by attribute code
     *
     * @return string
     */
    #[Override]
    protected function _getDefaultBackendModel()
    {
        return match ($this->getAttributeCode()) {
            'created_at' => 'eav/entity_attribute_backend_time_created',
            'updated_at' => 'eav/entity_attribute_backend_time_updated',
            'store_id' => 'eav/entity_attribute_backend_store',
            'increment_id' => 'eav/entity_attribute_backend_increment',
            default => parent::_getDefaultBackendModel(),
        };
    }

    /**
     * Retrieve default attribute frontend model
     *
     * @return string
     */
    #[Override]
    protected function _getDefaultFrontendModel()
    {
        return parent::_getDefaultFrontendModel();
    }

    /**
     * Retrieve default attribute source model
     *
     * @return string
     */
    #[Override]
    protected function _getDefaultSourceModel()
    {
        if ($this->getAttributeCode() == 'store_id') {
            return 'eav/entity_attribute_source_store';
        }

        return parent::_getDefaultSourceModel();
    }

    /**
     * Delete entity
     *
     * @return Mage_Eav_Model_Resource_Entity_Attribute
     */
    public function deleteEntity()
    {
        return $this->_getResource()->deleteEntity($this);
    }

    /**
     * Load entity_attribute_id into $this by $this->attribute_set_id
     *
     * @return $this
     */
    public function loadEntityAttributeIdBySet()
    {
        // load attributes collection filtered by attribute_id and attribute_set_id
        $filteredAttributes = $this->getResourceCollection()
            ->setAttributeSetFilter($this->getAttributeSetId())
            ->addFieldToFilter('entity_attribute.attribute_id', $this->getId())
            ->load();
        if (count($filteredAttributes) > 0) {
            // getFirstItem() can be used as we can have one or zero records in the collection
            $this->setEntityAttributeId($filteredAttributes->getFirstItem()->getEntityAttributeId());
        }

        return $this;
    }

    /**
     * Prepare data for save
     *
     * @inheritDoc
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        /*
         * Check for maximum attribute_code length
         */
        $validator = $this->getValidationHelper();
        if (isset($this->_data['attribute_code'])
            && $validator->validateLength(
                value: $this->_data['attribute_code'],
                max: self::ATTRIBUTE_CODE_MAX_LENGTH,
            )->count() > 0
        ) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Maximum length of attribute code must be less then %s symbols', self::ATTRIBUTE_CODE_MAX_LENGTH));
        }

        /*
         * Check the format of a new or changed attribute_code; codes already stored are not checked again
         */
        if (isset($this->_data['attribute_code']) && $this->_isAttributeCodeChanged()
            && (!is_string($this->_data['attribute_code'])
                || preg_match(self::ATTRIBUTE_CODE_PATTERN, $this->_data['attribute_code']) !== 1)
        ) {
            throw Mage::exception('Mage_Eav', Mage::helper('core')->__('Please use only letters (a-z or A-Z), numbers (0-9) or underscore(_) in this field, first character should be a letter.'));
        }

        $defaultValue   = $this->getDefaultValue();
        $hasDefaultValue = ((string) $defaultValue !== '');

        if ($this->getBackendType() == 'decimal' && $hasDefaultValue) {
            $locale = Mage::app()->getLocale()->getLocaleCode();
            if (!Zend_Locale_Format::isNumber($defaultValue, ['locale' => $locale])) {
                throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid default decimal value'));
            }

            try {
                $filter = new Zend_Filter_LocalizedToNormalized(
                    ['locale' => Mage::app()->getLocale()->getLocaleCode()],
                );
                $this->setDefaultValue($filter->filter($defaultValue));
            } catch (Exception) {
                throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid default decimal value'));
            }
        }

        if ($this->getBackendType() == 'datetime') {
            if (!$this->getBackendModel()) {
                $this->setBackendModel('eav/entity_attribute_backend_datetime');
            }

            if (!$this->getFrontendModel()) {
                $this->setFrontendModel('eav/entity_attribute_frontend_datetime');
            }

            // save default date value as timestamp
            if ($hasDefaultValue) {
                $format = Mage::app()->getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
                try {
                    $defaultValue = Mage::app()->getLocale()->date($defaultValue, $format, null, false)->toValue();
                    $this->setDefaultValue($defaultValue);
                } catch (Exception) {
                    throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid default date'));
                }
            }
        }

        if ($this->getBackendType() == 'gallery' && !$this->getBackendModel()) {
            $this->setBackendModel('eav/entity_attribute_backend_media');
        }

        return parent::_beforeSave();
    }

    /**
     * Whether the attribute is new or its loaded attribute_code was changed
     */
    protected function _isAttributeCodeChanged(): bool
    {
        if ($this->isObjectNew()) {
            return true;
        }

        $origCode = $this->getOrigData('attribute_code');
        return $origCode !== null && $origCode !== $this->_getData('attribute_code');
    }

    /**
     * Save additional data
     *
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave()
    {
        $this->_getResource()->saveInSetIncluding($this);
        return parent::_afterSave();
    }

    /**
     * Detect backend storage type using frontend input type
     *
     * @param  string $type frontend_input field value
     * @return string backend_type field value
     */
    public function getBackendTypeByInput($type)
    {
        $field = null;

        return match ($type) {
            'text', 'gallery', 'media_image' => 'varchar',
            'image', 'textarea', 'multiselect' => 'text',
            'date' => 'datetime',
            'select', 'boolean' => 'int',
            'price' => 'decimal',
            default => $field,
        };
    }

    /**
     * Detect default value using frontend input type
     *
     * @param  string $type frontend_input field name
     * @return string default_value field value
     */
    public function getDefaultValueByInput($type)
    {
        $field = '';
        switch ($type) {
            case 'select':
            case 'gallery':
            case 'media_image':
                break;
            case 'multiselect':
                $field = null;
                break;

            case 'text':
            case 'price':
            case 'image':
            case 'weight':
                $field = 'default_value_text';
                break;

            case 'textarea':
                $field = 'default_value_textarea';
                break;

            case 'date':
                $field = 'default_value_date';
                break;

            case 'boolean':
                $field = 'default_value_yesno';
                break;
        }

        return $field;
    }

    /**
     * Retrieve attribute codes by frontend type
     *
     * @param  string $type
     * @return array
     */
    public function getAttributeCodesByFrontendType($type)
    {
        return $this->getResource()->getAttributeCodesByFrontendType($type);
    }

    /**
     * Return array of labels of stores
     *
     * @return array
     */
    public function getStoreLabels()
    {
        if (!$this->getDataByKey('store_labels')) {
            $storeLabel = $this->getResource()->getStoreLabelsByAttributeId($this->getId());
            $this->setData('store_labels', $storeLabel);
        }

        return $this->getDataByKey('store_labels');
    }

    /**
     * Return store label of attribute
     *
     * @param  int                             $storeId
     * @return string
     * @throws Mage_Core_Model_Store_Exception
     */
    public function getStoreLabel($storeId = null)
    {
        if ($this->hasData('store_label')) {
            return $this->getDataByKey('store_label');
        }

        $store = Mage::app()->getStore($storeId);
        if (!$store->isAdmin()) {
            $labels = $this->getStoreLabels();
            if (isset($labels[$store->getId()])) {
                return $labels[$store->getId()];
            }
        }

        return $this->getFrontendLabel();
    }
    /**
     * @return null|int
     */
    public function getAttributeGroupId()
    {
        return $this->getDataByKey('attribute_group_id');
    }
    /**
     * @return null|int
     */
    public function getEntityAttributeId()
    {
        return $this->getDataByKey('entity_attribute_id');
    }
    /**
     * @return null|array
     */
    public function getFilterOptions()
    {
        return $this->getDataByKey('filter_options');
    }
}
