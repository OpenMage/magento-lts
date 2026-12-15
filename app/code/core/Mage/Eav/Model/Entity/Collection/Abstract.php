<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Eav
 */

/**
 * Entity/Attribute/Model - collection abstract
 *
 * @package    Mage_Eav
 * @template T of Mage_Core_Model_Abstract
 * @extends Varien_Data_Collection_Db<T>
 */
abstract class Mage_Eav_Model_Entity_Collection_Abstract extends Varien_Data_Collection_Db
{
    /**
     * Array of items with item id key
     *
     * @var array
     */
    protected $_itemsById                  = [];

    /**
     * Entity static fields
     *
     * @var array
     */
    protected $_staticFields               = [];

    /**
     * Entity object to define collection's attributes
     *
     * @var Mage_Eav_Model_Entity_Abstract
     */
    protected $_entity;

    /**
     * Entity types to be fetched for objects in collection
     *
     * @var array
     */
    protected $_selectEntityTypes         = [];

    /**
     * Attributes to be fetched for objects in collection
     *
     * @var array
     */
    protected $_selectAttributes          = [];

    /**
     * Attribute ID lookup, refreshed for each attribute load
     *
     * @var array<int|string, string>
     */
    protected $_selectedAttributeCodes = [];

    /**
     * Entity ID field used by the current attribute load
     *
     * @var null|string
     */
    protected $_attributeValueIdField;

    /**
     * Attributes to be filtered order sorted by
     *
     * @var array
     */
    protected $_filterAttributes          = [];

    /**
     * Joined entities
     *
     * @var array
     */
    protected $_joinEntities              = [];

    /**
     * Joined attributes
     *
     * @var array
     */
    protected $_joinAttributes            = [];

    /**
     * Joined fields data
     *
     * @var array
     */
    protected $_joinFields                = [];

    /**
     * Use analytic function flag
     * If true - allows to prepare final select with analytic functions
     *
     * @var bool
     */
    protected $_useAnalyticFunction         = false;

    /**
     * Cast map for attribute order
     *
     * @var array
     */
    protected $_castToIntMap = [
        'validate-digits',
    ];

    /**
     * Collection constructor
     *
     * @param  Mage_Core_Model_Resource_Abstract|Varien_Db_Adapter_Interface $resource
     * @throws Mage_Core_Exception
     * @throws Zend_Exception
     * @phpstan-ignore constructor.unusedParameter
     */
    public function __construct($resource = null)
    {
        parent::__construct();
        $this->_construct();
        $this->setConnection($this->getEntity()->getReadConnection());
        $this->_prepareStaticFields();
        $this->_initSelect();
    }

    /**
     * Collection initialization
     *
     * @return void
     */
    protected function _construct() {}

    /**
     * Retrieve table name
     *
     * @param  string              $table
     * @return string
     * @throws Mage_Core_Exception
     */
    public function getTable($table)
    {
        return $this->getResource()->getTable($table);
    }

    /**
     * Prepare static entity fields
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _prepareStaticFields()
    {
        foreach ($this->getEntity()->getDefaultAttributes() as $field) {
            $this->_staticFields[$field] = $field;
        }

        return $this;
    }

    /**
     * Init select
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    protected function _initSelect()
    {
        $this->getSelect()->from(['e' => $this->getEntity()->getEntityTable()]);

        if ($this->getEntity()->getEntityTable() === Mage_Eav_Model_Entity::DEFAULT_ENTITY_TABLE && $this->getEntity()->getTypeId()) {
            $this->addAttributeToFilter('entity_type_id', $this->getEntity()->getTypeId());
        }

        return $this;
    }

    /**
     * Standard resource collection initialization
     *
     * @param  string      $model
     * @param  null|string $entityModel
     * @return $this
     */
    protected function _init($model, $entityModel = null)
    {
        $this->setItemObjectClass(Mage::getConfig()->getModelClassName($model));
        $entityModel ??= $model;

        /** @var Mage_Eav_Model_Entity_Abstract $entity */
        $entity = Mage::getResourceSingleton($entityModel);
        $this->setEntity($entity);

        return $this;
    }

    /**
     * Set entity to use for attributes
     *
     * @param  Mage_Eav_Model_Entity_Abstract $entity
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Exception
     * @SuppressWarnings("PHPMD.DevelopmentCodeFragment")
     */
    public function setEntity($entity)
    {
        if ($entity instanceof Mage_Eav_Model_Entity_Abstract) {
            $this->_entity = $entity;
        } elseif (is_string($entity) || $entity instanceof Mage_Core_Model_Config_Element) {
            $this->_entity = Mage::getModel('eav/entity')->setType($entity);
        } else {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid entity supplied: %s', print_r($entity, true)));
        }

        return $this;
    }

    /**
     * Get collection's entity object
     *
     * @return Mage_Eav_Model_Entity_Abstract
     * @throws Mage_Core_Exception
     */
    public function getEntity()
    {
        if (is_null($this->_entity)) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Entity is not initialized'));
        }

        return $this->_entity;
    }

    /**
     * Get resource instance
     *
     * @return Mage_Eav_Model_Entity_Abstract
     * @throws Mage_Core_Exception
     */
    public function getResource()
    {
        return $this->getEntity();
    }

    /**
     * Set template object for the collection
     *
     * @param  string|Varien_Object $object
     * @return $this
     */
    public function setObject($object = null)
    {
        if (is_object($object)) {
            $this->setItemObjectClass($object::class);
        } else {
            $this->setItemObjectClass($object);
        }

        return $this;
    }

    /**
     * Add an object to the collection
     *
     * @inheritDoc
     */
    #[Override]
    public function addItem(Varien_Object $item)
    {
        if ($item::class !== $this->_itemObjectClass) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Attempt to add an invalid object'));
        }

        return parent::addItem($item);
    }

    /**
     * Retrieve entity attribute
     *
     * @param  string                                   $attributeCode
     * @return Mage_Eav_Model_Entity_Attribute_Abstract
     * @throws Mage_Core_Exception
     */
    public function getAttribute($attributeCode)
    {
        if (isset($this->_joinAttributes[$attributeCode])) {
            return $this->_joinAttributes[$attributeCode]['attribute'];
        }

        return $this->getEntity()->getAttribute($attributeCode);
    }

    /**
     * Add attribute filter to collection
     *
     * If $attribute is an array will add OR condition with following format:
     * array(
     *     array('attribute'=>'firstname', 'like'=>'test%'),
     *     array('attribute'=>'lastname', 'like'=>'test%'),
     * )
     *
     * @param  array|int|Mage_Eav_Model_Entity_Attribute_Interface|string $attribute
     * @param  null|array|int|string                                      $condition
     * @param  string                                                     $joinType
     * @return $this
     * @throws Mage_Core_Exception
     * @see self::_getConditionSql for $condition
     */
    public function addAttributeToFilter($attribute, $condition = null, $joinType = 'inner')
    {
        if ($attribute === null) {
            $this->getSelect();
            return $this;
        }

        if (is_numeric($attribute)) {
            $attribute = $this->getEntity()->getAttribute($attribute)->getAttributeCode();
        } elseif ($attribute instanceof Mage_Eav_Model_Entity_Attribute_Interface) {
            $attribute = $attribute->getAttributeCode();
        }

        if (is_array($attribute)) {
            $sqlArr = [];
            foreach ($attribute as $condition) {
                $sqlArr[] = $this->_getAttributeConditionSql($condition['attribute'], $condition, $joinType);
            }

            $conditionSql = '(' . implode(') OR (', $sqlArr) . ')';
        } elseif (is_string($attribute)) {
            $condition ??= '';
            $conditionSql = $this->_getAttributeConditionSql($attribute, $condition, $joinType);
        }

        if (!empty($conditionSql)) {
            $this->getSelect()->where($conditionSql, null, Varien_Db_Select::TYPE_CONDITION);
        } else {
            Mage::throwException('Invalid attribute identifier for filter (' . $attribute::class . ')');
        }

        return $this;
    }

    /**
     * Wrapper for compatibility with Varien_Data_Collection_Db
     *
     * @inheritDoc
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function addFieldToFilter($field, $condition = null)
    {
        return $this->addAttributeToFilter($field, $condition);
    }

    /**
     * Order the select by a field, which can be the SQL expression of a joined attribute
     *
     * Zend_Db_Select::order() requires a Zend_Db_Expr for SQL functions. The direction is limited to ASC or DESC
     * because an expression is not quoted.
     *
     * @param  string|Zend_Db_Expr      $field
     * @param  string                   $dir
     * @return $this
     * @throws Zend_Db_Select_Exception
     */
    protected function _addFieldOrder($field, $dir)
    {
        if ($field instanceof Zend_Db_Expr) {
            $direction = strtoupper(trim((string) $dir)) === self::SORT_ORDER_DESC ? self::SORT_ORDER_DESC : self::SORT_ORDER_ASC;
            $this->getSelect()->order(new Zend_Db_Expr($field . ' ' . $direction));
        } else {
            $this->getSelect()->order($field . ' ' . $dir);
        }

        return $this;
    }

    /**
     * Add attribute to sort order
     *
     * @param  string                   $attribute
     * @param  string                   $dir
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Zend_Db_Select_Exception
     */
    public function addAttributeToSort($attribute, $dir = self::SORT_ORDER_ASC)
    {
        if (isset($this->_joinFields[$attribute])) {
            return $this->_addFieldOrder($this->_getAttributeFieldName($attribute), $dir);
        }

        if (isset($this->_staticFields[$attribute])) {
            $this->getSelect()->order("e.{$attribute} {$dir}");
            return $this;
        }

        if (isset($this->_joinAttributes[$attribute])) {
            $attrInstance = $this->_joinAttributes[$attribute]['attribute'];
            $entityField = $this->_getAttributeTableAlias($attribute) . '.' . $attrInstance->getAttributeCode();
        } else {
            $attrInstance = $this->getEntity()->getAttribute($attribute);
            $entityField = 'e.' . $attribute;
        }

        if ($attrInstance) {
            if ($attrInstance->getBackend()->isStatic()) {
                $orderExpr = $entityField;
            } else {
                $this->_addAttributeJoin($attribute, 'left');
                if (isset($this->_joinAttributes[$attribute]) || isset($this->_joinFields[$attribute])) {
                    $orderExpr = $attribute;
                } else {
                    $orderExpr = $this->_getAttributeTableAlias($attribute) . '.value';
                }
            }

            if (in_array($attrInstance->getFrontendClass(), $this->_castToIntMap)) {
                /** @var Mage_Eav_Model_Resource_Helper_Mysql4 $helper */
                $helper = Mage::getResourceHelper('eav');
                $orderExpr = $helper->getCastToIntExpression($this->_prepareOrderExpression($orderExpr));
                $direction = strtoupper($dir) === self::SORT_ORDER_DESC ? self::SORT_ORDER_DESC : self::SORT_ORDER_ASC;
                $this->getSelect()->order(new Zend_Db_Expr($orderExpr . ' ' . $direction));
            } else {
                $this->getSelect()->order($orderExpr . ' ' . $dir);
            }
        }

        return $this;
    }

    /**
     * Retrieve attribute expression by specified column
     *
     * @param  string                   $field
     * @return string|Zend_Db_Expr
     * @throws Zend_Db_Select_Exception
     */
    protected function _prepareOrderExpression($field)
    {
        foreach ($this->getSelect()->getPart(Zend_Db_Select::COLUMNS) as $columnEntry) {
            if ($columnEntry[2] != $field) {
                continue;
            }

            if ($columnEntry[1] instanceof Zend_Db_Expr) {
                return $columnEntry[1];
            }
        }

        return $field;
    }

    /**
     * Add attribute to entities in collection
     *
     * If $attribute=='*' select all attributes
     *
     * @param  array|int|Mage_Core_Model_Config_Element|string $attribute
     * @param  bool|string                                     $joinType  flag for joining attribute
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addAttributeToSelect($attribute, $joinType = false)
    {
        if (is_array($attribute)) {
            foreach ($attribute as $value) {
                $this->addAttributeToSelect($value, $joinType);
            }

            return $this;
        }

        if ($joinType !== false && !$this->getEntity()->getAttribute($attribute)->isStatic()) {
            $this->_addAttributeJoin($attribute, $joinType);
        } elseif ($attribute === '*') {
            $entity = clone $this->getEntity();
            $attributes = $entity
                ->loadAllAttributes()
                ->getAttributesByCode();
            foreach ($attributes as $attrCode => $attr) {
                $this->_selectAttributes[$attrCode] = $attr->getId();
            }
        } else {
            if (isset($this->_joinAttributes[$attribute])) {
                $attrInstance = $this->_joinAttributes[$attribute]['attribute'];
            } else {
                $attrInstance = Mage::getSingleton('eav/config')
                    ->getAttribute($this->getEntity()->getType(), $attribute);
                // failure to resolve an attribute from the eav config implies it does not exist
                if (empty($attrInstance) || !$attrInstance->getId()) {
                    return $this;
                }
            }

            if (empty($attrInstance)) {
                throw Mage::exception(
                    'Mage_Eav',
                    Mage::helper('eav')->__('Invalid attribute requested: %s', (string) $attribute),
                );
            }

            $this->_selectAttributes[$attrInstance->getAttributeCode()] = $attrInstance->getId();
        }

        return $this;
    }

    /**
     * @param  string $entityType
     * @param  string $prefix
     * @return $this
     */
    public function addEntityTypeToSelect($entityType, $prefix)
    {
        $this->_selectEntityTypes[$entityType] = [
            'prefix' => $prefix,
        ];
        return $this;
    }

    /**
     * Add field to static
     *
     * @param  string $field
     * @return $this
     */
    public function addStaticField($field)
    {
        $this->_staticFields[$field] ??= $field;

        return $this;
    }

    /**
     * Add attribute expression (SUM, COUNT, etc)
     *
     * Example: ('sub_total', 'SUM({{attribute}})', 'revenue')
     * Example: ('sub_total', 'SUM({{revenue}})', 'revenue')
     *
     * For some functions like SUM use groupByAttribute.
     *
     * @param  string              $alias
     * @param  string|Zend_Db_Expr $expression
     * @param  array|string        $attribute
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addExpressionAttributeToSelect($alias, $expression, $attribute)
    {
        // validate alias
        if (isset($this->_joinFields[$alias])) {
            throw Mage::exception(
                'Mage_Eav',
                Mage::helper('eav')->__('Joint field or attribute expression with this alias is already declared'),
            );
        }

        if (!is_array($attribute)) {
            $attribute = [$attribute];
        }

        $fullExpression = $expression;
        // Replacing multiple attributes
        foreach ($attribute as $attributeItem) {
            if (isset($this->_staticFields[$attributeItem])) {
                $attrField = sprintf('e.%s', $attributeItem);
            } else {
                $attributeInstance = $this->getAttribute($attributeItem);

                if ($attributeInstance->getBackend()->isStatic()) {
                    $attrField = 'e.' . $attributeItem;
                } else {
                    $this->_addAttributeJoin($attributeItem, 'left');
                    $attrField = $this->_getAttributeFieldName($attributeItem);
                }
            }

            $fullExpression = str_replace('{{attribute}}', $attrField, (string) $fullExpression);
            $fullExpression = str_replace('{{' . $attributeItem . '}}', $attrField, $fullExpression);
        }

        $this->getSelect()->columns([$alias => $fullExpression]);

        // Reuse the selected expression for sorting and grouping while keeping column names quotable.
        $column = $this->_prepareOrderExpression($alias);
        $this->_joinFields[$alias] = [
            'table' => false,
            'field' => $column instanceof Zend_Db_Expr ? $column : $fullExpression,
        ];

        return $this;
    }

    /**
     * Groups results by specified attribute
     *
     * @param  array|string        $attribute
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function groupByAttribute($attribute)
    {
        if (is_array($attribute)) {
            foreach ($attribute as $attributeItem) {
                $this->groupByAttribute($attributeItem);
            }
        } else {
            if (isset($this->_joinFields[$attribute])) {
                $this->getSelect()->group($this->_getAttributeFieldName($attribute));
                return $this;
            }

            if (isset($this->_staticFields[$attribute])) {
                $this->getSelect()->group(sprintf('e.%s', $attribute));
                return $this;
            }

            if (isset($this->_joinAttributes[$attribute])) {
                $attrInstance = $this->_joinAttributes[$attribute]['attribute'];
                $entityField = $this->_getAttributeTableAlias($attribute) . '.' . $attrInstance->getAttributeCode();
            } else {
                $attrInstance = $this->getEntity()->getAttribute($attribute);
                $entityField = 'e.' . $attribute;
            }

            if ($attrInstance->getBackend()->isStatic()) {
                $this->getSelect()->group($entityField);
            } else {
                $this->_addAttributeJoin($attribute);
                $this->getSelect()->group($this->_getAttributeTableAlias($attribute) . '.value');
            }
        }

        return $this;
    }

    /**
     * Add attribute from joined entity to select
     *
     * Examples:
     * ('billing_firstname', 'customer_address/firstname', 'default_billing')
     * ('billing_lastname', 'customer_address/lastname', 'default_billing')
     * ('shipping_lastname', 'customer_address/lastname', 'default_billing')
     * ('shipping_postalcode', 'customer_address/postalcode', 'default_shipping')
     * ('shipping_city', $cityAttribute, 'default_shipping')
     *
     * Developer is encouraged to use existing instances of attributes and entities
     * After first use of string entity name it will be cached in the collection
     *
     * @param  string                                          $alias     alias for the joined attribute
     * @param  Mage_Eav_Model_Entity_Attribute_Abstract|string $attribute
     * @param  string                                          $bind      attribute of the main entity to link with joined $filter
     * @param  string                                          $filter    primary key for the joined entity (entity_id default)
     * @param  string                                          $joinType  inner|left
     * @param  int                                             $storeId
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Exception
     * @todo connect between joined attributes of same entity
     */
    public function joinAttribute($alias, $attribute, $bind, $filter = null, $joinType = 'inner', $storeId = null)
    {
        // validate alias
        if (isset($this->_joinAttributes[$alias])) {
            throw Mage::exception(
                'Mage_Eav',
                Mage::helper('eav')->__('Invalid alias, already exists in joint attributes'),
            );
        }

        // validate bind attribute
        if (is_string($bind)) {
            $bindAttribute = $this->getAttribute($bind);
        }

        if (!isset($bindAttribute) || (!$bindAttribute->isStatic() && !$bindAttribute->getId())) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid foreign key'));
        }

        // try to explode combined entity/attribute if supplied
        if (is_string($attribute)) {
            $attrArr = explode('/', $attribute);
            if (isset($attrArr[1])) {
                $entity    = $attrArr[0];
                $attribute = $attrArr[1];
            }
        }

        // validate entity
        if (empty($entity) && $attribute instanceof Mage_Eav_Model_Entity_Attribute_Abstract) {
            $entity = $attribute->getEntity();
        } elseif (isset($entity, $attrArr)) {
            // retrieve cached entity if possible
            $entity = $this->_joinEntities[$entity] ?? Mage::getModel('eav/entity')->setType($attrArr[0]);
        }

        if (isset($entity) && (!$entity || !$entity->getTypeId())) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid entity type'));
        }

        // cache entity
        if (isset($entity) && !isset($this->_joinEntities[$entity->getType()])) {
            $this->_joinEntities[$entity->getType()] = $entity;
        }

        // validate attribute
        if (isset($entity) && is_string($attribute)) {
            $attribute = $entity->getAttribute($attribute);
        }

        if (!$attribute) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid attribute type'));
        }

        if (isset($entity) && empty($filter)) {
            $filter = $entity->getEntityIdField();
        }

        // add joined attribute
        $this->_joinAttributes[$alias] = [
            'bind'          => $bind,
            'bindAttribute' => $bindAttribute,
            'attribute'     => $attribute,
            'filter'        => $filter,
            'store_id'      => $storeId,
        ];

        $this->_addAttributeJoin($alias, $joinType);

        return $this;
    }

    /**
     * Join regular table field and use an attribute as fk
     *
     * Examples:
     * ('country_name', 'directory/country_name', 'name', 'country_id=shipping_country',
     *      "{{table}}.language_code='en'", 'left')
     *
     * @param  string              $alias    'country_name'
     * @param  string              $table    'directory/country_name'
     * @param  string              $field    'name'
     * @param  string              $bind     'PK(country_id)=FK(shipping_country_id)'
     * @param  array|string        $cond     "{{table}}.language_code='en'" OR array('language_code'=>'en')
     * @param  string              $joinType 'left'
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function joinField($alias, $table, $field, $bind, $cond = null, $joinType = 'inner')
    {
        // validate alias
        if (isset($this->_joinFields[$alias])) {
            throw Mage::exception(
                'Mage_Eav',
                Mage::helper('eav')->__('Joined field with this alias is already declared'),
            );
        }

        // validate table
        if (str_contains($table, '/')) {
            $table = Mage::getSingleton('core/resource')->getTableName($table);
        }

        $tableAlias = $this->_getAttributeTableAlias($alias);

        // validate bind
        [$privateKey, $foreignKey] = explode('=', $bind);
        $privateKey = $this->getSelect()->getAdapter()->quoteColumnAs(trim($privateKey), null);
        $bindCond = $tableAlias . '.' . trim($privateKey) . '=' . $this->_getAttributeFieldName(trim($foreignKey));

        // process join type
        $joinMethod = match ($joinType) {
            'left' => 'joinLeft',
            default => 'join',
        };
        $condArr = [$bindCond];

        // add where condition if needed
        if ($cond !== null) {
            if (is_array($cond)) {
                foreach ($cond as $key => $value) {
                    $condArr[] = $this->_getConditionSql($tableAlias . '.' . $key, $value);
                }
            } else {
                $condArr[] = str_replace('{{table}}', $tableAlias, $cond);
            }
        }

        $cond = '(' . implode(') AND (', $condArr) . ')';

        // join table
        $this->getSelect()
            ->$joinMethod([$tableAlias => $table], $cond, ($field ? [$alias => $field] : []));

        // save joined attribute
        $this->_joinFields[$alias] = [
            'table' => $tableAlias,
            'field' => $field,
        ];

        return $this;
    }

    /**
     * Join a table
     *
     * @param  array|string|Zend_Db_Expr $table
     * @param  string                    $bind
     * @param  array|string              $fields
     * @param  null|array|string         $cond
     * @param  string                    $joinType
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function joinTable($table, $bind, $fields = null, $cond = null, $joinType = 'inner')
    {
        $tableAlias = null;
        if (is_array($table)) {
            $tableAlias = key($table);
            $tableName = current($table);
        } else {
            $tableName = $table;
        }

        // validate table
        if (is_string($tableName) && str_contains($tableName, '/')) {
            $tableName = Mage::getSingleton('core/resource')->getTableName($tableName);
        }

        if (empty($tableAlias)) {
            $tableAlias = $tableName;
        }

        // validate fields and aliases
        if (!$fields) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid joint fields'));
        }

        foreach ($fields as $alias => $field) {
            if (isset($this->_joinFields[$alias])) {
                throw Mage::exception(
                    'Mage_Eav',
                    Mage::helper('eav')->__('A joint field with this alias (%s) is already declared', $alias),
                );
            }

            $this->_joinFields[$alias] = [
                'table' => $tableAlias,
                'field' => $field,
            ];
        }

        // validate bind
        [$privateKey, $foreignKey] = explode('=', $bind);
        $bindCond = $tableAlias . '.' . $privateKey . '=' . $this->_getAttributeFieldName($foreignKey);

        // process join type
        $joinMethod = match ($joinType) {
            'left' => 'joinLeft',
            default => 'join',
        };
        $condArr = [$bindCond];

        // add where condition if needed
        if ($cond !== null) {
            if (is_array($cond)) {
                foreach ($cond as $key => $value) {
                    $condArr[] = $this->_getConditionSql($tableAlias . '.' . $key, $value);
                }
            } else {
                $condArr[] = str_replace('{{table}}', (string) $tableAlias, $cond);
            }
        }

        $cond = '(' . implode(') AND (', $condArr) . ')';

        // join table
        $this->getSelect()->$joinMethod([$tableAlias => $tableName], $cond, $fields);

        return $this;
    }

    /**
     * Remove an attribute from selection list
     *
     * @param  string $attribute
     * @return $this
     */
    public function removeAttributeToSelect($attribute = null)
    {
        if ($attribute === null) {
            $this->_selectAttributes = [];
        } else {
            unset($this->_selectAttributes[$attribute]);
        }

        return $this;
    }

    /**
     * Set collection page start and records to show
     *
     * @param  int   $pageNum
     * @param  int   $pageSize
     * @return $this
     */
    public function setPage($pageNum, $pageSize)
    {
        $this->setCurPage($pageNum)
            ->setPageSize($pageSize);
        return $this;
    }

    /**
     * Load collection data into object items
     *
     * @param  bool                 $printQuery
     * @param  bool                 $logQuery
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Exception
     * @throws Zend_Cache_Exception
     */
    #[Override]
    public function load($printQuery = false, $logQuery = false)
    {
        if ($this->isLoaded()) {
            return $this;
        }

        Varien_Profiler::start('__EAV_COLLECTION_BEFORE_LOAD__');
        Mage::dispatchEvent('eav_collection_abstract_load_before', ['collection' => $this]);
        $this->_beforeLoad();
        Varien_Profiler::stop('__EAV_COLLECTION_BEFORE_LOAD__');

        $this->_renderFilters();
        $this->_renderOrders();

        Varien_Profiler::start('__EAV_COLLECTION_LOAD_ENT__');
        $this->_loadEntities($printQuery, $logQuery);
        Varien_Profiler::stop('__EAV_COLLECTION_LOAD_ENT__');
        Varien_Profiler::start('__EAV_COLLECTION_LOAD_ATTR__');
        $this->_loadAttributes($printQuery, $logQuery);
        Varien_Profiler::stop('__EAV_COLLECTION_LOAD_ATTR__');

        Varien_Profiler::start('__EAV_COLLECTION_ORIG_DATA__');
        foreach ($this->_items as $item) {
            $item->setOrigData();
        }

        Varien_Profiler::stop('__EAV_COLLECTION_ORIG_DATA__');

        $this->_setIsLoaded();
        Varien_Profiler::start('__EAV_COLLECTION_AFTER_LOAD__');
        $this->_afterLoad();
        Varien_Profiler::stop('__EAV_COLLECTION_AFTER_LOAD__');
        return $this;
    }

    /**
     * Clone and reset collection
     *
     * @param  int                 $limit
     * @param  int                 $offset
     * @return Varien_Db_Select
     * @throws Mage_Core_Exception
     */
    protected function _getAllIdsSelect($limit = null, $offset = null)
    {
        $idsSelect = clone $this->getSelect();
        $idsSelect->reset(Zend_Db_Select::ORDER);
        $idsSelect->reset(Zend_Db_Select::LIMIT_COUNT);
        $idsSelect->reset(Zend_Db_Select::LIMIT_OFFSET);
        $idsSelect->reset(Zend_Db_Select::COLUMNS);
        $idsSelect->columns('e.' . $this->getEntity()->getIdFieldName());
        $idsSelect->limit($limit, $offset);

        return $idsSelect;
    }

    /**
     * Retrieve all ids for collection
     *
     * @param  int                 $limit
     * @param  int                 $offset
     * @return array
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function getAllIds($limit = null, $offset = null)
    {
        return $this->getConnection()->fetchCol($this->_getAllIdsSelect($limit, $offset), $this->_bindParams);
    }

    /**
     * Retrieve all ids sql
     *
     * @return Varien_Db_Select
     * @throws Mage_Core_Exception
     */
    #[Deprecated]
    public function getAllIdsSql()
    {
        $idsSelect = clone $this->getSelect();
        $idsSelect->reset(Zend_Db_Select::ORDER);
        $idsSelect->reset(Zend_Db_Select::LIMIT_COUNT);
        $idsSelect->reset(Zend_Db_Select::LIMIT_OFFSET);
        $idsSelect->reset(Zend_Db_Select::COLUMNS);
        $idsSelect->reset(Zend_Db_Select::GROUP);
        $idsSelect->columns('e.' . $this->getEntity()->getIdFieldName());

        return $idsSelect;
    }

    /**
     * Save all the entities in the collection
     *
     * @todo make batch save directly from collection
     */
    public function save()
    {
        foreach ($this->getItems() as $item) {
            // phpcs:ignore Ecg.Performance.Loop.ModelLSD
            $item->save();
        }

        return $this;
    }

    /**
     * Delete all the entities in the collection
     *
     * @throws Exception
     * @throws Mage_Core_Exception
     * @todo make batch delete directly from collection
     */
    public function delete()
    {
        foreach ($this->getItems() as $key => $item) {
            // phpcs:ignore Ecg.Performance.Loop.ModelLSD
            $this->getEntity()->delete($item);
            unset($this->_items[$key]);
        }

        return $this;
    }

    /**
     * Import 2D array into collection as objects
     *
     * If the imported items already exist, update the data for existing objects
     *
     * @param  array               $arr
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function importFromArray($arr)
    {
        $entityIdField = $this->getEntity()->getEntityIdField();
        foreach ($arr as $row) {
            $entityId = $row[$entityIdField];
            if (!isset($this->_items[$entityId])) {
                $this->_items[$entityId] = $this->getNewEmptyItem();
                $this->_items[$entityId]->setData($row);
            } else {
                $this->_items[$entityId]->addData($row);
            }
        }

        return $this;
    }

    /**
     * Get collection data as a 2D array
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function exportToArray()
    {
        $result = [];
        $entityIdField = $this->getEntity()->getEntityIdField();
        foreach ($this->getItems() as $item) {
            $result[$item->getData($entityIdField)] = $item->getData();
        }

        return $result;
    }

    /**
     * Retrieve row id field name
     *
     * @return string
     * @throws Mage_Core_Exception
     */
    public function getRowIdFieldName()
    {
        if ($this->_idFieldName === null) {
            $this->_setIdFieldName($this->getEntity()->getIdFieldName());
        }

        return $this->getIdFieldName();
    }

    /**
     * Set row id field name
     * @param  string $fieldName
     * @return $this
     */
    public function setRowIdFieldName($fieldName)
    {
        return $this->_setIdFieldName($fieldName);
    }

    /**
     * Load entities records into items
     *
     * @param  bool                 $printQuery
     * @param  bool                 $logQuery
     * @return $this
     * @throws Exception
     * @throws Zend_Cache_Exception
     */
    public function _loadEntities($printQuery = false, $logQuery = false)
    {
        if ($this->_pageSize) {
            $this->getSelect()->limitPage($this->getCurPage(), $this->_pageSize);
        }

        $this->printLogQuery($printQuery, $logQuery);
        $query = '';

        try {
            /*
             * Prepare select query
             */
            $query = $this->_prepareSelect($this->getSelect());
            $rows = $this->_fetchAll($query);
        } catch (Exception $exception) {
            Mage::printException($exception, $query);
            $this->printLogQuery(true, true, $query);
            throw $exception;
        }

        foreach ($rows as $row) {
            $object = $this->getNewEmptyItem()
                ->setData($row);
            $this->addItem($object);
            // rows without an entity id (aggregated reports) were always keyed '' by PHP's null offset coercion
            $entityId = $object->getId() ?? '';
            if (isset($this->_itemsById[$entityId])) {
                $this->_itemsById[$entityId][] = $object;
            } else {
                $this->_itemsById[$entityId] = [$object];
            }
        }

        return $this;
    }

    /**
     * Load attributes into loaded entities
     *
     * @param  bool                $printQuery
     * @param  bool                $logQuery
     * @return $this
     * @throws Exception
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Exception
     */
    public function _loadAttributes($printQuery = false, $logQuery = false)
    {
        if (empty($this->_items) || $this->_itemsById === [] || $this->_selectAttributes === []) {
            return $this;
        }

        $entity = $this->getEntity();
        $this->_attributeValueIdField = $entity->getEntityIdField();
        $this->_selectedAttributeCodes = [];
        foreach ($this->_selectAttributes as $attributeCode => $attributeId) {
            // Static attributes may have no ID; retain the first selected code.
            if (is_int($attributeId) || is_string($attributeId)) {
                $this->_selectedAttributeCodes[$attributeId] ??= $attributeCode;
            }
        }

        $tableAttributes = [];
        $attributeTypes  = [];
        foreach ($this->_selectAttributes as $attributeCode => $attributeId) {
            if (!$attributeId) {
                continue;
            }

            $attribute = Mage::getSingleton('eav/config')->getAttribute($entity->getType(), $attributeCode);
            if ($attribute && !$attribute->isStatic()) {
                $tableAttributes[$attribute->getBackendTable()][] = $attributeId;
                $attributeTypes[$attribute->getBackendTable()] ??= $attribute->getBackendType();
            }
        }

        $selects = [];
        $select = '';
        foreach ($tableAttributes as $table => $attributes) {
            $select = $this->_getLoadAttributesSelect($table, $attributes);
            $selects[$attributeTypes[$table]][] = $this->_addLoadAttributesSelectValues(
                $select,
                $table,
                $attributeTypes[$table],
            );
        }

        /** @var Mage_Eav_Model_Resource_Helper_Mysql4 $helper */
        $helper = Mage::getResourceHelper('eav');
        $selectGroups = $helper->getLoadAttributesSelectGroups($selects);
        foreach ($selectGroups as $selects) {
            if (!empty($selects)) {
                try {
                    $select = is_array($selects) ? implode(' UNION ALL ', $selects) : $selects;

                    $values = $this->getConnection()->fetchAll($select);
                } catch (Exception $exception) {
                    Mage::printException($exception, $select);
                    $this->printLogQuery(true, true, $select);
                    throw $exception;
                }

                foreach ($values as $value) {
                    $this->_setItemAttributeValue($value);
                }
            }
        }

        return $this;
    }

    /**
     * Retrieve attributes load select
     *
     * @param  string              $table
     * @param  array               $attributeIds
     * @return Varien_Db_Select
     * @throws Mage_Core_Exception
     */
    protected function _getLoadAttributesSelect($table, $attributeIds = [])
    {
        if (empty($attributeIds)) {
            $attributeIds = $this->_selectAttributes;
        }

        $entityIdField = $this->getEntity()->getEntityIdField();
        return $this->getConnection()->select()
            ->from($table, [$entityIdField, 'attribute_id'])
            ->where('entity_type_id =?', $this->getEntity()->getTypeId())
            ->where("{$entityIdField} IN (?)", array_keys($this->_itemsById))
            ->where('attribute_id IN (?)', $attributeIds);
    }

    /**
     * @param  Varien_Db_Select $select
     * @param  string           $table
     * @param  string           $type
     * @return Varien_Db_Select
     */
    protected function _addLoadAttributesSelectValues($select, $table, $type)
    {
        /** @var Mage_Eav_Model_Resource_Helper_Mysql4 $helper */
        $helper = Mage::getResourceHelper('eav');
        $select->columns([
            'value' => $helper->prepareEavAttributeValue($table . '.value', $type),
        ]);

        return $select;
    }

    /**
     * Initialize entity object property value
     *
     * $valueInfo is _getLoadAttributesSelect fetch result row
     *
     * @param  array               $valueInfo
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Exception
     */
    protected function _setItemAttributeValue($valueInfo)
    {
        $entityIdField  = $this->_attributeValueIdField ?? $this->getEntity()->getEntityIdField();
        $entityId       = $valueInfo[$entityIdField];
        if (!isset($this->_itemsById[$entityId])) {
            throw Mage::exception(
                'Mage_Eav',
                Mage::helper('eav')->__('Data integrity: No header row found for attribute'),
            );
        }

        $attributeCode = $this->_selectedAttributeCodes[$valueInfo['attribute_id']]
            ?? array_search($valueInfo['attribute_id'], $this->_selectAttributes);
        if (in_array($attributeCode, [false, '', '0', 0], true)) {
            $attribute = Mage::getSingleton('eav/config')->getAttribute(
                $this->getEntity()->getType(),
                $valueInfo['attribute_id'],
            );
            $attributeCode = $attribute->getAttributeCode();
        }

        foreach ($this->_itemsById[$entityId] as $object) {
            $object->setData($attributeCode, $valueInfo['value']);
        }

        return $this;
    }

    /**
     * Get alias for attribute value table
     *
     * @param  string $attributeCode
     * @return string
     */
    protected function _getAttributeTableAlias($attributeCode)
    {
        return 'at_' . $attributeCode;
    }

    /**
     * Retrieve attribute field name by attribute code
     *
     * @param  string              $attributeCode
     * @return string
     * @throws Mage_Core_Exception
     */
    protected function _getAttributeFieldName($attributeCode)
    {
        $attributeCode = trim($attributeCode);
        if (isset($this->_joinAttributes[$attributeCode]['condition_alias'])) {
            return $this->_joinAttributes[$attributeCode]['condition_alias'];
        }

        if (isset($this->_staticFields[$attributeCode])) {
            return sprintf('e.%s', $attributeCode);
        }

        if (isset($this->_joinFields[$attributeCode])) {
            $attr = $this->_joinFields[$attributeCode];
            return $attr['table'] ? $attr['table'] . '.' . $attr['field'] : $attr['field'];
        }

        $attribute = $this->getAttribute($attributeCode);
        if (!$attribute) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid attribute name: %s', $attributeCode));
        }

        if ($attribute->isStatic()) {
            if (isset($this->_joinAttributes[$attributeCode])) {
                $fieldName = $this->_getAttributeTableAlias($attributeCode) . '.' . $attributeCode;
            } else {
                $fieldName = 'e.' . $attributeCode;
            }
        } else {
            $fieldName = $this->_getAttributeTableAlias($attributeCode) . '.value';
        }

        return $fieldName;
    }

    /**
     * Add attribute value table to the join if it wasn't added previously
     *
     * @param  string              $attributeCode
     * @param  bool|string         $joinType      inner|left
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Exception
     */
    protected function _addAttributeJoin($attributeCode, $joinType = 'inner')
    {
        if (!empty($this->_filterAttributes[$attributeCode])) {
            return $this;
        }

        $adapter = $this->getConnection();

        $attrTable = $this->_getAttributeTableAlias($attributeCode);
        if (isset($this->_joinAttributes[$attributeCode])) {
            $attribute      = $this->_joinAttributes[$attributeCode]['attribute'];
            $fkName         = $this->_joinAttributes[$attributeCode]['bind'];
            $fkAttribute    = $this->_joinAttributes[$attributeCode]['bindAttribute'];
            $fkTable        = $this->_getAttributeTableAlias($fkName);

            if ($fkAttribute->getBackend()->isStatic()) {
                if (isset($this->_joinAttributes[$fkName])) {
                    $foreignKey = $fkTable . '.' . $fkAttribute->getAttributeCode();
                } else {
                    $foreignKey = 'e.' . $fkAttribute->getAttributeCode();
                }
            } else {
                $this->_addAttributeJoin($fkAttribute->getAttributeCode(), $joinType);
                $foreignKey = $fkTable . '.value';
            }

            $privateKey = $attrTable . '.' . $this->_joinAttributes[$attributeCode]['filter'];
        } else {
            $entity         = $this->getEntity();
            $entityIdField  = $entity->getEntityIdField();
            $attribute      = $entity->getAttribute($attributeCode);
            $foreignKey     = 'e.' . $entityIdField;
            $privateKey     = $attrTable . '.' . $entityIdField;
        }

        if (!$attribute) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('Invalid attribute name: %s', $attributeCode));
        }

        if ($attribute->getBackend()->isStatic()) {
            $attrFieldName = $attrTable . '.' . $attribute->getAttributeCode();
        } else {
            $attrFieldName = $attrTable . '.value';
        }

        $foreignKey = $adapter->quoteColumnAs($foreignKey, null);
        $privateKey = $adapter->quoteColumnAs($privateKey, null);

        $condArr = ["{$privateKey} = {$foreignKey}"];
        if (!$attribute->getBackend()->isStatic()) {
            $condArr[] = $this->getConnection()->quoteInto(
                $adapter->quoteColumnAs("{$attrTable}.attribute_id", null) . ' = ?',
                $attribute->getId(),
            );
        }

        /**
         * process join type
         */
        $joinMethod = ($joinType === true || $joinType === 'left') ? 'joinLeft' : 'join';

        $this->_joinAttributeToSelect($joinMethod, $attribute, $attrTable, $condArr, $attributeCode, $attrFieldName);

        $this->removeAttributeToSelect($attributeCode);
        $this->_filterAttributes[$attributeCode] = $attribute->getId();

        /**
         * Fix double join for using same as filter
         */
        $this->_joinFields[$attributeCode] = [
            'table' => '',
            'field' => $attrFieldName,
        ];

        return $this;
    }

    /**
     * Adding join statement to collection select instance
     *
     * @param  string $method
     * @param  object $attribute
     * @param  string $tableAlias
     * @param  array  $condition
     * @param  string $fieldCode
     * @param  string $fieldAlias
     * @return $this
     */
    protected function _joinAttributeToSelect($method, $attribute, $tableAlias, $condition, $fieldCode, $fieldAlias)
    {
        $this->getSelect()->$method(
            [$tableAlias => $attribute->getBackend()->getTable()],
            '(' . implode(') AND (', $condition) . ')',
            [$fieldCode => $fieldAlias],
        );
        return $this;
    }

    /**
     * Get condition sql for the attribute
     *
     * @param  string              $attribute
     * @param  mixed               $condition
     * @param  string              $joinType
     * @return string
     * @throws Mage_Core_Exception
     * @see self::_getConditionSql
     */
    protected function _getAttributeConditionSql($attribute, $condition, $joinType = 'inner')
    {
        if (isset($this->_joinFields[$attribute])) {
            return $this->_getConditionSql($this->_getAttributeFieldName($attribute), $condition);
        }

        if (isset($this->_staticFields[$attribute])) {
            return $this->_getConditionSql($this->getConnection()->quoteIdentifier('e.' . $attribute), $condition);
        }

        // process linked attribute
        $entity = isset($this->_joinAttributes[$attribute]) ? $this->getAttribute($attribute)->getEntity() : $this->getEntity();

        if ($entity->isAttributeStatic($attribute)) {
            return $this->_getConditionSql(
                $this->getConnection()->quoteIdentifier('e.' . $attribute),
                $condition,
            );
        }

        $this->_addAttributeJoin($attribute, $joinType);
        $field = $this->_joinAttributes[$attribute]['condition_alias'] ?? ($this->_getAttributeTableAlias($attribute) . '.value');

        return $this->_getConditionSql($field, $condition);
    }

    /**
     * Set sorting order
     *
     * $attribute can also be an array of attributes
     *
     * @inheritDoc
     */
    #[Override]
    public function setOrder($field, $dir = self::SORT_ORDER_ASC)
    {
        if (is_array($field)) {
            foreach ($field as $attr) {
                parent::setOrder($attr, $dir);
            }

            return $this;
        }

        return parent::setOrder($field, $dir);
    }

    /**
     * Retrieve array of attributes
     *
     * @param  array        $arrRequiredFields
     * @return array<mixed>
     * @phpstan-ignore method.childReturnType
     */
    #[Override]
    public function toArray($arrRequiredFields = [])
    {
        $arr = [];
        foreach ($this->_items as $key => $item) {
            $arr[$key] = $item->toArray($arrRequiredFields);
        }

        return $arr;
    }

    /**
     * Treat "order by" items as attributes to sort
     *
     * @return $this
     */
    #[Override]
    protected function _renderOrders()
    {
        if (!$this->_isOrdersRendered) {
            foreach ($this->_orders as $attribute => $direction) {
                $this->addAttributeToSort($attribute, $direction);
            }

            $this->_isOrdersRendered = true;
        }

        return $this;
    }

    /**
     * After load method
     *
     * @return $this
     */
    #[Override]
    protected function _afterLoad()
    {
        return $this;
    }

    /**
     * Reset collection
     *
     * @return $this
     */
    #[Override]
    protected function _reset()
    {
        parent::_reset();

        $this->_selectEntityTypes = [];
        $this->_selectAttributes  = [];
        $this->_filterAttributes  = [];
        $this->_joinEntities      = [];
        $this->_joinAttributes    = [];
        $this->_joinFields        = [];

        return $this;
    }

    /**
     * Returns already loaded element ids
     *
     * return array
     */
    public function getLoadedIds()
    {
        return array_keys($this->_items);
    }

    /**
     * Prepare select for load
     *
     * @param  Varien_Db_Select $select OPTIONAL
     * @return string
     */
    public function _prepareSelect(Varien_Db_Select $select)
    {
        if ($this->_useAnalyticFunction) {
            /** @var Mage_Core_Model_Resource_Helper_Mysql4 $helper */
            $helper = Mage::getResourceHelper('core');
            return $helper->getQueryUsingAnalyticFunction($select);
        }

        return (string) $select;
    }

    public function isModuleEnabled(string $moduleName, string $helperAlias = 'core'): bool
    {
        return Mage::helper($helperAlias)->isModuleEnabled($moduleName);
    }
}
