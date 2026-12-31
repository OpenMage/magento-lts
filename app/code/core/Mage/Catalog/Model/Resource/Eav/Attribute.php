<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */
/**
 * Catalog attribute model
 *
 * @package    Mage_Catalog
 *
 * @method Mage_Catalog_Model_Resource_Attribute _getResource()
 * @method Mage_Catalog_Model_Resource_Attribute getResource()
 * @method $this                                 setApplyTo(array|string $value)
 * @method $this                                 setFrontendInputRenderer(string $value)
 * @method $this                                 setIsComparable(int $value)
 * @method $this                                 setIsConfigurable(int $value)
 * @method $this                                 setIsFilterable(int $value)
 * @method $this                                 setIsFilterableInSearch(int $value)
 * @method $this                                 setIsGlobal(int $value)
 * @method $this                                 setIsHtmlAllowedOnFront(int $value)
 * @method $this                                 setIsSearchable(int $value)
 * @method $this                                 setIsUsedForCustomerSegment(int $value)
 * @method $this                                 setIsUsedForPriceRules(int $value)
 * @method $this                                 setIsUsedForPromoRules(int $value)
 * @method $this                                 setIsUsedForTargetRules(int $value)
 * @method $this                                 setIsVisible(int $value)
 * @method $this                                 setIsVisibleInAdvancedSearch(int $value)
 * @method $this                                 setIsVisibleOnFront(int $value)
 * @method $this                                 setIsWysiwygEnabled(int $value)
 * @method $this                                 setPosition(int $value)
 * @method $this                                 setSearchWeight(int $value)
 * @method $this                                 setUsedForSortBy(int $value)
 * @method $this                                 setUsedInProductListing(int $value)
 */
class Mage_Catalog_Model_Resource_Eav_Attribute extends Mage_Eav_Model_Entity_Attribute
{
    public const SCOPE_STORE                           = 0;

    public const SCOPE_GLOBAL                          = 1;

    public const SCOPE_WEBSITE                         = 2;

    public const MODULE_NAME                           = 'Mage_Catalog';

    public const ENTITY                                = 'catalog_eav_attribute';

    /**
     * Properties that request input (the admin attribute editor, the API) never sets directly: they identify the
     * attribute, choose where its values are stored, or name classes that are instantiated whenever products load
     * or save. The code and input type are taken from validated input when an attribute is created and are kept
     * as stored afterwards; the rest are derived from the input type or kept as stored.
     */
    public const PROTECTED_PROPERTIES = [
        'attribute_code',
        'attribute_id',
        'attribute_model',
        'backend_model',
        'backend_table',
        'backend_type',
        'entity_type_id',
        'frontend_input',
        'frontend_input_renderer',
        'frontend_model',
        'is_user_defined',
        'source_model',
    ];

    /**
     * @var string
     */
    protected $_eventPrefix                     = 'catalog_entity_attribute';

    /**
     * @var string
     */
    protected $_eventObject                     = 'attribute';

    /**
     * Array with labels
     *
     * @var null|array
     */
    protected static $_labels                   = null;

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _construct()
    {
        $this->_init('catalog/attribute');
    }

    /**
     * Give media image attributes without a backend model one that validates their file path
     *
     * The image, small_image and thumbnail attributes are installed without a backend model,
     * so the default is chosen here instead of in a data upgrade.
     *
     * @return string
     */
    #[Override]
    protected function _getDefaultBackendModel()
    {
        if ($this->getFrontendInput() === 'media_image') {
            return 'catalog/product_attribute_backend_image';
        }

        return parent::_getDefaultBackendModel();
    }

    /**
     * Processing object before save data
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        $this->_validateFrontendClass();
        $this->setData('modulePrefix', self::MODULE_NAME);
        if (isset($this->_origData['is_global'])) {
            $this->_data['is_global'] ??= self::SCOPE_GLOBAL;

            if (($this->_data['is_global'] != $this->_origData['is_global'])
                && $this->_getResource()->isUsedBySuperProducts($this)
            ) {
                Mage::throwException(Mage::helper('catalog')->__('Scope must not be changed, because the attribute is used in configurable products.'));
            }
        }

        if ($this->getFrontendInput() == 'price' && !$this->getBackendModel()) {
            $this->setBackendModel('catalog/product_attribute_backend_price');
        }

        if ($this->getFrontendInput() == 'textarea' && $this->getIsWysiwygEnabled()) {
            $this->setIsHtmlAllowedOnFront(1);
        }

        return parent::_beforeSave();
    }

    /**
     * Refuse an input validation class that the attribute form does not offer
     *
     * The value is printed as the CSS class of the attribute's input in the product
     * and category editors. The allowed classes are the ones the attribute form lists:
     * the defaults and those registered for the entity type under
     * global/eav_frontendclasses in config.xml. A value that is already stored is kept,
     * and setup scripts may install any value.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _validateFrontendClass()
    {
        $frontendClass = $this->getDataByKey('frontend_class');
        if ($frontendClass === null
            || $frontendClass === ''
            || $frontendClass === $this->getOrigData('frontend_class')
            || Mage::app()->getUpdateMode()
        ) {
            return $this;
        }

        /** @var Mage_Eav_Helper_Data $helper */
        $helper = Mage::helper('eav');
        $entityTypeCode = null;
        if ($this->getEntityTypeId() !== null) {
            $entityTypeCode = $this->getEntityType()->getEntityTypeCode();
        }

        $entityTypeCode ??= Mage_Catalog_Model_Product::ENTITY;
        $allowed = array_column($helper->getFrontendClasses($entityTypeCode), 'value');
        if (!is_string($frontendClass) || !in_array($frontendClass, $allowed, true)) {
            Mage::throwException(
                Mage::helper('catalog')->__('The selected input validation is not available for this attribute.'),
            );
        }

        return $this;
    }

    /**
     * Processing object after save data
     *
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave()
    {
        /**
         * Fix saving attribute in admin
         */
        Mage::getSingleton('eav/config')->clear();

        return parent::_afterSave();
    }

    /**
     * Register indexing event before delete catalog eav attribute
     *
     * @inheritDoc
     */
    #[Override]
    protected function _beforeDelete()
    {
        if ($this->_getResource()->isUsedBySuperProducts($this)) {
            Mage::throwException(Mage::helper('catalog')->__('This attribute is used in configurable products.'));
        }

        Mage::getSingleton('index/indexer')->logEvent(
            $this,
            self::ENTITY,
            Mage_Index_Model_Event::TYPE_DELETE,
        );
        return parent::_beforeDelete();
    }

    /**
     * Init indexing process after catalog eav attribute delete commit
     *
     * @return $this
     * @throws Exception
     */
    #[Override]
    protected function _afterDeleteCommit()
    {
        parent::_afterDeleteCommit();
        Mage::getSingleton('index/indexer')->indexEvents(
            self::ENTITY,
            Mage_Index_Model_Event::TYPE_DELETE,
        );
        return $this;
    }

    /**
     * Return is attribute global
     *
     * @return int
     */
    #[Override]
    public function getIsGlobal()
    {
        return $this->_getData('is_global');
    }

    /**
     * Retrieve attribute is global scope flag
     *
     * @return bool
     */
    public function isScopeGlobal()
    {
        return $this->getIsGlobal() == self::SCOPE_GLOBAL;
    }

    /**
     * Retrieve attribute is website scope website
     *
     * @return bool
     */
    public function isScopeWebsite()
    {
        return $this->getIsGlobal() == self::SCOPE_WEBSITE;
    }

    /**
     * Retrieve attribute is store scope flag
     *
     * @return bool
     */
    public function isScopeStore()
    {
        return !$this->isScopeGlobal() && !$this->isScopeWebsite();
    }

    /**
     * Add a sort using the attribute's value for the collection's store.
     * @param Mage_Catalog_Model_Resource_Product_Collection $collection
     * @param string                                         $dir
     */
    public function addValueSortToCollection($collection, $dir): void
    {
        $attributeCode = $this->getAttributeCode();
        $attributeId = $this->getId();
        $attributeTable = $this->getBackend()->getTable();
        $select = $collection->getSelect();

        if ($this->isScopeGlobal()) {
            $tableName = $attributeCode . '_t';
            $select->joinLeft(
                [$tableName => $attributeTable],
                "e.entity_id={$tableName}.entity_id"
                    . " AND {$tableName}.attribute_id='{$attributeId}'"
                    . " AND {$tableName}.store_id='0'",
                [],
            );
            $select->order($tableName . '.value ' . $dir);
            return;
        }

        $valueTable1 = $attributeCode . '_t1';
        $valueTable2 = $attributeCode . '_t2';
        $select
            ->joinLeft(
                [$valueTable1 => $attributeTable],
                "e.entity_id={$valueTable1}.entity_id"
                    . " AND {$valueTable1}.attribute_id='{$attributeId}'"
                    . " AND {$valueTable1}.store_id='0'",
                [],
            )
            ->joinLeft(
                [$valueTable2 => $attributeTable],
                "e.entity_id={$valueTable2}.entity_id"
                    . " AND {$valueTable2}.attribute_id='{$attributeId}'"
                    . " AND {$valueTable2}.store_id='{$collection->getStoreId()}'",
                [],
            );
        $valueExpr = $collection->getConnection()->getCheckSql(
            $valueTable2 . '.value_id > 0',
            $valueTable2 . '.value',
            $valueTable1 . '.value',
        );
        $direction = strtoupper($dir) === Varien_Db_Select::SQL_DESC
            ? Varien_Db_Select::SQL_DESC
            : Varien_Db_Select::SQL_ASC;
        $select->order(new Zend_Db_Expr($valueExpr . ' ' . $direction));
    }

    /**
     * Retrieve store id
     *
     * @return null|int
     */
    public function getStoreId()
    {
        $dataObject = $this->getDataObject();
        if ($dataObject) {
            return $dataObject->getStoreId();
        }

        $storeId = $this->getDataByKey('store_id');
        return is_null($storeId) ? null : (int) $storeId;
    }

    /**
     * Retrieve apply to products array
     * Return empty array if applied to all products
     *
     * @inheritDoc
     */
    #[Override]
    public function getApplyTo()
    {
        $applyTo = $this->getDataByKey('apply_to');

        if ($applyTo) {
            if (is_array($applyTo)) {
                return $applyTo;
            }

            return explode(',', $applyTo);
        }

        return [];
    }

    /**
     * Retrieve source model
     *
     * @return string
     */
    public function getSourceModel()
    {
        $model = $this->getDataByKey('source_model');
        if (empty($model)
            && ($this->getBackendType() == 'int' && $this->getFrontendInput() == 'select')
        ) {
            return $this->_getDefaultSourceModel();
        }

        return $model;
    }

    /**
     * Check is allow for rule condition
     *
     * @return bool
     */
    public function isAllowedForRuleCondition()
    {
        $allowedInputTypes = ['text', 'multiselect', 'textarea', 'date', 'datetime', 'select', 'boolean', 'price'];
        return $this->getIsVisible() && in_array($this->getFrontendInput(), $allowedInputTypes);
    }

    /**
     * Retrieve don't translated frontend label
     *
     * @return array|string
     */
    public function getFrontendLabel()
    {
        return $this->_getData('frontend_label');
    }

    /**
     * Retrieve is_filterable value
     * @return int
     */
    public function getIsFilterable()
    {
        return $this->_getData('is_filterable');
    }

    /**
     * Initialize store Labels for attributes
     *
     * @param int $storeId
     */
    #[Deprecated]
    public static function initLabels($storeId = null)
    {
        if (is_null(self::$_labels)) {
            $storeId ??= Mage::app()->getStore()->getId();

            $attributeLabels = [];
            $attributes = Mage::getResourceSingleton('catalog/product')->getAttributesByCode();
            foreach ($attributes as $attribute) {
                if ((string) $attribute->getDataByKey('frontend_label') !== '') {
                    $attributeLabels[] = $attribute->getDataByKey('frontend_label');
                }
            }

            self::$_labels = Mage::app()->getTranslator()->getResource()
                ->getTranslationArrayByStrings($attributeLabels, $storeId);
        }
    }

    /**
     * Get default attribute source model
     *
     * @return string
     */
    #[Override]
    protected function _getDefaultSourceModel()
    {
        return 'eav/entity_attribute_source_table';
    }

    public function getDefaultSourceModel(): string
    {
        return $this->_getDefaultSourceModel();
    }

    /**
     * Check is an attribute used in EAV index
     *
     * @return bool
     */
    public function isIndexable()
    {
        // exclude price attribute
        if ($this->getAttributeCode() == 'price') {
            return false;
        }

        if (!$this->getIsFilterableInSearch() && !$this->getIsVisibleInAdvancedSearch() && !$this->getIsFilterable()) {
            return false;
        }

        $backendType    = $this->getBackendType();
        $frontendInput  = $this->getFrontendInput();
        if ($backendType == 'int' && $frontendInput == 'select') {
            return true;
        }

        if (($backendType == 'varchar' || $backendType == 'text') && $frontendInput == 'multiselect') {
            return true;
        }

        return $backendType == 'decimal';
    }

    /**
     * Retrieve index type for indexable attribute
     *
     * @return false|string
     */
    public function getIndexType()
    {
        if (!$this->isIndexable()) {
            return false;
        }

        if ($this->getBackendType() == 'decimal') {
            return 'decimal';
        }

        return 'source';
    }

    /**
     * Callback function which called after transaction commit in resource model
     *
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Throwable
     */
    #[Override]
    public function afterCommitCallback()
    {
        parent::afterCommitCallback();

        /** @var Mage_Index_Model_Indexer $indexer */
        $indexer = Mage::getSingleton('index/indexer');
        $indexer->processEntityAction($this, self::ENTITY, Mage_Index_Model_Event::TYPE_SAVE);

        return $this;
    }
    /**
     * @return null|string
     */
    public function getFrontendInputRenderer()
    {
        return $this->getDataByKey('frontend_input_renderer');
    }
    /**
     * @return null|int
     */
    public function getIsComparable()
    {
        return $this->getDataByKey('is_comparable');
    }
    /**
     * @return null|int
     */
    public function getIsConfigurable()
    {
        return $this->getDataByKey('is_configurable');
    }
    /**
     * @return null|int
     */
    public function getIsFilterableInSearch()
    {
        return $this->getDataByKey('is_filterable_in_search');
    }
    /**
     * @return null|int
     */
    public function getIsHtmlAllowedOnFront()
    {
        return $this->getDataByKey('is_html_allowed_on_front');
    }
    /**
     * @return null|int
     */
    public function getIsSearchable()
    {
        return $this->getDataByKey('is_searchable');
    }
    /**
     * @return null|int
     */
    public function getIsUsedForCustomerSegment()
    {
        return $this->getDataByKey('is_used_for_customer_segment');
    }
    /**
     * @return null|int
     */
    public function getIsUsedForPriceRules()
    {
        return $this->getDataByKey('is_used_for_price_rules');
    }
    /**
     * @return null|int
     */
    public function getIsUsedForPromoRules()
    {
        return $this->getDataByKey('is_used_for_promo_rules');
    }
    /**
     * @return null|int
     */
    public function getIsUsedForTargetRules()
    {
        return $this->getDataByKey('is_used_for_target_rules');
    }
    /**
     * @return null|bool
     */
    public function getIsUserDefined()
    {
        return $this->getDataByKey('is_user_defined');
    }
    /**
     * @return null|int
     */
    public function getIsVisible()
    {
        return $this->getDataByKey('is_visible');
    }
    /**
     * @return null|int
     */
    public function getIsVisibleInAdvancedSearch()
    {
        return $this->getDataByKey('is_visible_in_advanced_search');
    }
    /**
     * @return null|int
     */
    public function getIsWysiwygEnabled()
    {
        return $this->getDataByKey('is_wysiwyg_enabled');
    }
    /**
     * @return null|int
     */
    public function getPosition()
    {
        return $this->getDataByKey('position');
    }
    /**
     * @return null|int
     */
    public function getSearchWeight()
    {
        return $this->getDataByKey('search_weight');
    }
    /**
     * @return null|int
     */
    public function getUsedForSortBy()
    {
        return $this->getDataByKey('used_for_sort_by');
    }
    /**
     * @return null|int
     */
    public function getUsedInProductListing()
    {
        return $this->getDataByKey('used_in_product_listing');
    }
}
