<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_CatalogRule
 */

use Carbon\Carbon;

/**
 * Catalog Rule data model
 *
 * @package    Mage_CatalogRule
 *
 * @method Mage_CatalogRule_Model_Resource_Rule            _getResource()
 * @method Mage_CatalogRule_Model_Resource_Rule_Collection getCollection()
 * @method Mage_CatalogRule_Model_Resource_Rule            getResource()
 * @method Mage_CatalogRule_Model_Resource_Rule_Collection getResourceCollection()
 * @method $this                                           setCollectedAttributes(array $value)
 * @method $this                                           setDescription(string $value)
 * @method $this                                           setDiscountAmount(float $value)
 * @method $this                                           setFromDate(string $value)
 * @method $this                                           setIsActive(int $value)
 * @method $this                                           setName(string $value)
 * @method $this                                           setSimpleAction(string $value)
 * @method $this                                           setSortOrder(int $value)
 * @method $this                                           setStopRulesProcessing(int $value)
 * @method $this                                           setToDate(string $value)
 */
class Mage_CatalogRule_Model_Rule extends Mage_Rule_Model_Abstract
{
    /**
     * Related cache types config path
     */
    public const XML_NODE_RELATED_CACHE = 'global/catalogrule/related_cache_types';

    /**
     * Prefix of model events names
     *
     * @var string
     */
    protected $_eventPrefix = 'catalogrule_rule';

    /**
     * Parameter name in event
     *
     * In observe method you can use $observer->getEvent()->getRule() in this case
     *
     * @var string
     */
    protected $_eventObject = 'rule';

    /**
     * Store matched product Ids
     *
     * @var null|array
     */
    protected $_productIds;

    /**
     * Limitation for products collection
     *
     * @var null|array|int
     */
    protected $_productsFilter = null;

    /**
     * Store current date at "Y-m-d H:i:s" format
     *
     * @var string
     */
    protected $_now;

    /**
     * Cached data of prices calculated by price rules
     *
     * @var array
     */
    protected static $_priceRulesData = [];

    /**
     * Factory instance
     *
     * @var Mage_Core_Model_Factory
     */
    protected $_factory = null;

    /**
     * Configuration object
     *
     * @var Mage_Core_Model_Config
     */
    protected $_config = null;

    /**
     * Configuration object
     *
     * @var Mage_Core_Model_App
     */
    protected $_app = null;

    /**
     * Constructor with parameters
     * Array of arguments with keys
     *  - 'factory' Mage_Core_Model_Factory
     *  - 'config' Mage_Core_Model_Config
     *  - 'app' Mage_Core_Model_App
     */
    public function __construct(array $args = [])
    {
        $this->_factory = empty($args['factory']) ? Mage::getSingleton('core/factory') : $args['factory'];
        $this->_config  = empty($args['config']) ? Mage::getConfig() : $args['config'];
        $this->_app     = empty($args['app']) ? Mage::app() : $args['app'];

        parent::__construct();
    }

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->_init('catalogrule/rule');
        $this->setIdFieldName('rule_id');
    }

    /**
     * Getter for rule conditions collection
     *
     * @return Mage_CatalogRule_Model_Rule_Condition_Combine
     */
    public function getConditionsInstance()
    {
        return Mage::getModel('catalogrule/rule_condition_combine');
    }

    /**
     * Getter for rule actions collection
     *
     * @return Mage_CatalogRule_Model_Rule_Action_Collection
     */
    public function getActionsInstance()
    {
        return Mage::getModel('catalogrule/rule_action_collection');
    }

    /**
     * Price actions a rule can apply, as code => label
     *
     * The Actions tab offers these for the action and the subproduct action, validateData() and _beforeSave() accept
     * only these codes, and the resource model skips a rule whose stored action is not one of them. An extension that
     * adds a code must also teach Mage_CatalogRule_Helper_Data::calcPriceRule() and the rule indexer to apply it.
     *
     * @return array<string, string>
     */
    public function getActionOperators()
    {
        $helper = Mage::helper('catalogrule');

        return [
            'by_percent' => $helper->__('By Percentage of the Original Price'),
            'by_fixed'   => $helper->__('By Fixed Amount'),
            'to_percent' => $helper->__('To Percentage of the Original Price'),
            'to_fixed'   => $helper->__('To Fixed Amount'),
        ];
    }

    /**
     * Whether the value is one of the price action codes of getActionOperators()
     *
     * @param mixed $operator
     */
    public function isValidActionOperator($operator): bool
    {
        return is_string($operator) && array_key_exists($operator, $this->getActionOperators());
    }

    /**
     * Validate rule data, including the price action and the subproduct price action
     *
     * As in the parent, a field is checked only when the data has it. The subproduct action may be empty while the
     * subproduct discount is disabled.
     *
     * @return array<int, string>|true - true if validation passed, otherwise an array of error messages
     */
    #[Override]
    public function validateData(Varien_Object $object)
    {
        $result = parent::validateData($object);
        $errors = is_array($result) ? $result : [];

        if ($object->hasSimpleAction() && !$this->isValidActionOperator($object->getSimpleAction())) {
            $errors[] = Mage::helper('catalogrule')->__('Invalid price action.');
        }

        if ($object->hasSubSimpleAction() || $object->hasSubIsEnable()) {
            $subAction = $object->hasSubSimpleAction() ? $object->getSubSimpleAction() : $this->getSubSimpleAction();
            $subIsEnable = $object->hasSubIsEnable() ? $object->getSubIsEnable() : $this->getSubIsEnable();
            if (!$this->_isValidSubActionOperator($subAction, (bool) $subIsEnable)) {
                $errors[] = Mage::helper('catalogrule')->__('Invalid subproduct price action.');
            }
        }

        return $errors === [] ? true : $errors;
    }

    /**
     * Refuse to save a price action that is not one of getActionOperators()
     *
     * Only a new rule or a changed value is checked, so a rule stored with an unknown action before this check
     * existed can still be saved, for example to disable it. The resource model does not apply such a rule.
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        $isNew = $this->isObjectNew();
        if (($isNew || $this->dataHasChangedFor('simple_action'))
            && !$this->isValidActionOperator($this->getSimpleAction())
        ) {
            Mage::throwException(Mage::helper('catalogrule')->__('Invalid price action.'));
        }

        if (($isNew || $this->dataHasChangedFor('sub_simple_action') || $this->dataHasChangedFor('sub_is_enable'))
            && !$this->_isValidSubActionOperator($this->getSubSimpleAction(), (bool) $this->getSubIsEnable())
        ) {
            Mage::throwException(Mage::helper('catalogrule')->__('Invalid subproduct price action.'));
        }

        return parent::_beforeSave();
    }

    /**
     * Whether the subproduct price action is valid: a known code, or empty while the subproduct discount is disabled
     *
     * @param mixed $operator
     */
    protected function _isValidSubActionOperator($operator, bool $isEnabled): bool
    {
        if ($operator === null || $operator === '') {
            return !$isEnabled;
        }

        return $this->isValidActionOperator($operator);
    }

    /**
     * Get catalog rule customer group Ids
     *
     * @return array
     */
    public function getCustomerGroupIds()
    {
        if (!$this->hasCustomerGroupIds()) {
            $customerGroupIds = $this->_getResource()->getCustomerGroupIds($this->getId());
            $this->setData('customer_group_ids', (array) $customerGroupIds);
        }

        return $this->_getData('customer_group_ids');
    }

    /**
     * Retrieve current date for current rule
     *
     * @return string
     */
    public function getNow()
    {
        if (!$this->_now) {
            return Varien_Date::now();
        }

        return $this->_now;
    }

    /**
     * Set current date for current rule
     *
     * @param string $now
     */
    public function setNow($now)
    {
        $this->_now = $now;
    }

    /**
     * Get array of product ids which are matched by rule
     *
     * @return array
     */
    public function getMatchingProductIds()
    {
        if (is_null($this->_productIds)) {
            $this->_productIds = [];
            $this->setCollectedAttributes([]);

            if ($this->getWebsiteIds()) {
                $productCollection = Mage::getResourceModel('catalog/product_collection');
                $productCollection->addWebsiteFilter($this->getWebsiteIds());
                if ($this->_productsFilter) {
                    $productCollection->addIdFilter($this->_productsFilter);
                }

                $this->getConditions()->collectValidatedAttributes($productCollection);

                Mage::getSingleton('core/resource_iterator')->walk(
                    $productCollection->getSelect(),
                    [$this->callbackValidateProduct(...)],
                    [
                        'attributes' => $this->getCollectedAttributes(),
                        'product'    => Mage::getModel('catalog/product'),
                    ],
                );
            }
        }

        return $this->_productIds;
    }

    /**
     * Callback function for product matching
     *
     * @param array $args
     */
    public function callbackValidateProduct($args)
    {
        $product = clone $args['product'];
        $product->setData($args['row']);

        $results = [];
        foreach ($this->_getWebsitesMap() as $websiteId => $defaultStoreId) {
            $product->setStoreId($defaultStoreId);
            $results[$websiteId] = (int) $this->getConditions()->validate($product);
        }

        $this->_productIds[$product->getId()] = $results;
    }

    /**
     * Prepare website to default assigned store map
     *
     * @return array
     */
    protected function _getWebsitesMap()
    {
        $map = [];
        foreach ($this->_app->getWebsites(true) as $website) {
            if ($website->getDefaultStore()) {
                $map[$website->getId()] = $website->getDefaultStore()->getId();
            }
        }

        return $map;
    }

    /**
     * Apply rule to product
     *
     * @param int|Mage_Catalog_Model_Product $product
     * @param null|array                     $websiteIds
     */
    public function applyToProduct($product, $websiteIds = null)
    {
        if (is_numeric($product)) {
            $product = $this->_factory->getModel('catalog/product')->load($product);
        }

        $websiteIds ??= $this->getWebsiteIds();

        $this->getResource()->applyToProduct($this, $product, $websiteIds);
        $this->getResource()->applyAllRules($product);
        $this->_invalidateCache();
    }

    /**
     * Apply all price rules, invalidate related cache and refresh price index
     *
     * @throws Exception
     */
    public function applyAll()
    {
        $this->getResourceCollection()->walk([$this->_getResource(), 'updateRuleProductData']);
        $this->_getResource()->applyAllRules();
        $this->_invalidateCache();
        $indexProcess = Mage::getSingleton('index/indexer')->getProcessByCode('catalog_product_price');
        if ($indexProcess) {
            $indexProcess->changeStatus(Mage_Index_Model_Process::STATUS_REQUIRE_REINDEX);
            $indexProcess->reindexAll();
        }
    }

    /**
     * Apply all price rules to product
     *
     * @param  int|Mage_Catalog_Model_Product $product
     * @return $this
     */
    public function applyAllRulesToProduct($product)
    {
        if (is_numeric($product)) {
            /** @var Mage_Catalog_Model_Product $product */
            $product = Mage::getModel('catalog/product')->load($product);
        }

        $productWebsiteIds = $product->getWebsiteIds();

        /** @var Mage_CatalogRule_Model_Resource_Rule_Collection $rules */
        $rules = Mage::getModel('catalogrule/rule')->getCollection()
            ->addFieldToFilter('is_active', 1);
        if ($rules->count() === 0) {
            return $this;
        }

        foreach ($rules as $rule) {
            $websiteIds = array_intersect($productWebsiteIds, $rule->getWebsiteIds());
            $this->getResource()->applyToProduct($rule, $product, $websiteIds);
        }

        $this->getResource()->applyAllRules($product);
        $this->_invalidateCache();

        Mage::getSingleton('index/indexer')->processEntityAction(
            new Varien_Object(['id' => $product->getId()]),
            Mage_Catalog_Model_Product::ENTITY,
            Mage_Catalog_Model_Product_Indexer_Price::EVENT_TYPE_REINDEX_PRICE,
        );

        return $this;
    }

    /**
     * Calculate price using catalog price rule of product
     *
     * @param  float      $price
     * @return null|float
     */
    public function calcProductPriceRule(Mage_Catalog_Model_Product $product, $price)
    {
        $priceRules = null;
        $productId  = $product->getId();
        $storeId    = $product->getStoreId();
        $websiteId  = Mage::app()->getStore($storeId)->getWebsiteId();
        if ($product->hasCustomerGroupId()) {
            $customerGroupId = $product->getCustomerGroupId();
        } else {
            $customerGroupId = Mage::getSingleton('customer/session')->getCustomerGroupId();
        }

        $dateTs     = Mage::app()->getLocale()->date()->getTimestamp();
        $cacheKey   = Carbon::createFromTimestamp($dateTs, 'UTC')->format('Y-m-d') . "|{$websiteId}|{$customerGroupId}|{$productId}|{$price}";

        if (!array_key_exists($cacheKey, self::$_priceRulesData)) {
            $rulesData = $this->_getResource()->getRulesFromProduct($dateTs, $websiteId, $customerGroupId, $productId);
            if ($rulesData) {
                foreach ($rulesData as $ruleData) {
                    if ($product->getParentId()) {
                        if (!empty($ruleData['sub_simple_action'])) {
                            $priceRules = Mage::helper('catalogrule')->calcPriceRule(
                                $ruleData['sub_simple_action'],
                                $ruleData['sub_discount_amount'],
                                $priceRules ? $priceRules : $price,
                            );
                        } else {
                            $priceRules = ($priceRules ? $priceRules : $price);
                        }

                        if ($ruleData['action_stop']) {
                            break;
                        }
                    } else {
                        $priceRules = Mage::helper('catalogrule')->calcPriceRule(
                            $ruleData['action_operator'],
                            $ruleData['action_amount'],
                            $priceRules ? $priceRules : $price,
                        );
                        if ($ruleData['action_stop']) {
                            break;
                        }
                    }
                }

                return self::$_priceRulesData[$cacheKey] = $priceRules;
            }

            self::$_priceRulesData[$cacheKey] = null;
        } else {
            return self::$_priceRulesData[$cacheKey];
        }

        return null;
    }

    /**
     * Filtering products that must be checked for matching with rule
     *
     * @param array|int $productIds
     */
    public function setProductsFilter($productIds)
    {
        $this->_productsFilter = $productIds;
    }

    /**
     * Returns products filter
     *
     * @return null|array|int
     */
    public function getProductsFilter()
    {
        return $this->_productsFilter;
    }

    /**
     * Invalidate related cache types
     *
     * @return $this
     */
    protected function _invalidateCache()
    {
        $types = $this->_config->getNode(self::XML_NODE_RELATED_CACHE);
        if ($types) {
            $types = $types->asArray();
            $this->_app->getCacheInstance()->invalidateType(array_keys($types));
        }

        return $this;
    }

    /**
     * @param string $format
     *
     * @return string
     */
    #[Override]
    #[Deprecated(message: 'after 1.11.2.0')]
    public function toString($format = '')
    {
        return '';
    }

    /**
     * Returns rule as an array for admin interface
     *
     * @param array $arrAttributes
     *
     * Output example:
     * array(
     *   'name'=>'Example rule',
     *   'conditions'=>{condition_combine::toArray}
     *   'actions'=>{action_collection::toArray}
     * )
     *
     * @return array
     */
    #[Override]
    #[Deprecated(message: 'after 1.11.2.0')]
    public function toArray(array $arrAttributes = [])
    {
        return parent::toArray($arrAttributes);
    }

    /**
     * Load matched product rules to the product
     *
     * @return $this
     */
    public function loadProductRules(Mage_Catalog_Model_Product $product)
    {
        if (!$product->hasData('matched_rules')) {
            $product->setMatchedRules($this->getResource()->getProductRuleIds($product->getId()));
        }

        return $this;
    }
    /**
     * @return null|array
     */
    public function getCollectedAttributes()
    {
        return $this->getDataByKey('collected_attributes');
    }
    /**
     * @return null|string
     */
    public function getDescription()
    {
        return $this->getDataByKey('description');
    }
    /**
     * @return null|string
     */
    public function getFromDate()
    {
        return $this->getDataByKey('from_date');
    }
    /**
     * @return null|int
     */
    public function getIsActive()
    {
        return $this->getDataByKey('is_active');
    }
    /**
     * @return null|string
     */
    public function getName()
    {
        return $this->getDataByKey('name');
    }
    /**
     * @return null|int
     */
    public function getRuleId()
    {
        return $this->getDataByKey('rule_id');
    }
    /**
     * @return null|string
     */
    public function getSimpleAction()
    {
        return $this->getDataByKey('simple_action');
    }
    /**
     * @return null|int
     */
    public function getSortOrder()
    {
        return $this->getDataByKey('sort_order');
    }
    /**
     * @return null|int
     */
    public function getStopRulesProcessing()
    {
        return $this->getDataByKey('stop_rules_processing');
    }
    /**
     * @return null|float
     */
    public function getSubDiscountAmount()
    {
        return $this->getDataByKey('sub_discount_amount');
    }
    /**
     * @return null|bool
     */
    public function getSubIsEnable()
    {
        return $this->getDataByKey('sub_is_enable');
    }
    /**
     * @return null|string
     */
    public function getSubSimpleAction()
    {
        return $this->getDataByKey('sub_simple_action');
    }
    /**
     * @return null|string
     */
    public function getToDate()
    {
        return $this->getDataByKey('to_date');
    }
}
