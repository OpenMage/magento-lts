<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Rule
 */

/**
 * Abstract Rule entity resource collection model
 *
 * @package    Mage_Rule
 *
 * @template T of Mage_Rule_Model_Abstract
 * @extends Mage_Core_Model_Resource_Db_Collection_Abstract<T>
 */
abstract class Mage_Rule_Model_Resource_Rule_Collection_Abstract extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * Store associated with rule entities information map
     *
     * Example:
     * array(
     *    'entity_type1' => array(
     *        'associations_table' => 'table_name',
     *        'rule_id_field'      => 'rule_id',
     *        'entity_id_field'    => 'entity_id'
     *    ),
     *    'entity_type2' => array(
     *        'associations_table' => 'table_name',
     *        'rule_id_field'      => 'rule_id',
     *        'entity_id_field'    => 'entity_id'
     *    )
     *    ....
     * )
     *
     * @var array
     */
    protected $_associatedEntitiesMap = [];

    /**
     * Quote rule environment
     *
     * @deprecated after 1.6.1.0
     *
     * @var Mage_Rule_Model_Environment
     */
    protected $_env;

    /**
     * Include the requested view without replacing the global rule fields.
     */
    public function addStoreTexts(int $storeId): static
    {
        $joined = $this->getFlag('text_store_id');
        if ($joined !== null) {
            if ($joined !== $storeId) {
                Mage::throwException(Mage::helper('rule')->__('Cannot load translations for different store views on the same collection.'));
            }

            return $this;
        }

        /** @var Mage_Rule_Model_Resource_Abstract $resource */
        $resource = $this->getResource();
        foreach (['rule_id', 'name', 'description'] as $field) {
            $this->_map['fields'][$field] ??= 'main_table.' . $field;
        }

        $this->getSelect()->joinLeft(
            ['rule_text' => $resource->getStoreTextTable()],
            $this->getConnection()->quoteInto('main_table.rule_id = rule_text.rule_id AND rule_text.store_id = ?', $storeId),
            [
                'text_store_id' => new Zend_Db_Expr((string) $storeId),
                'store_name' => 'name',
                'store_description' => 'description',
            ],
        );
        $this->setFlag('text_store_id', $storeId);

        return $this;
    }

    /**
     * Add website ids to rules data
     *
     * @return $this
     */
    #[Override]
    protected function _afterLoad()
    {
        parent::_afterLoad();
        if ($this->getFlag('add_websites_to_result') && $this->_items) {
            foreach ($this->_items as $item) {
                $item->afterLoad();
            }
        }

        return $this;
    }

    /**
     * Init flag for adding rule website ids to collection result
     *
     * @param null|bool $flag
     *
     * @return $this
     */
    public function addWebsitesToResult($flag = null)
    {
        $flag ??= true;
        $this->setFlag('add_websites_to_result', $flag);
        return $this;
    }

    /**
     * Limit rules collection by specific websites
     *
     * @param array|int|Mage_Core_Model_Website $websiteId
     *
     * @return $this
     */
    public function addWebsiteFilter($websiteId)
    {
        $entityInfo = $this->_getAssociatedEntityInfo('website');
        if (!$this->getFlag('is_website_table_joined')) {
            $this->setFlag('is_website_table_joined', true);
            if ($websiteId instanceof Mage_Core_Model_Website) {
                $websiteId = $websiteId->getId();
            }

            $subSelect = $this->getConnection()->select()
                ->from(['website' => $this->getTable($entityInfo['associations_table'])], '')
                ->where('website.' . $entityInfo['entity_id_field'] . ' IN (?)', $websiteId);
            $this->getSelect()->exists(
                $subSelect,
                'main_table.' . $entityInfo['rule_id_field'] . ' = website.' . $entityInfo['rule_id_field'],
            );
        }

        return $this;
    }

    /**
     * Provide support for website id filter
     *
     * @param string $field
     * @param mixed  $condition
     *
     * @return Mage_Rule_Model_Resource_Rule_Collection_Abstract
     */
    #[Override]
    public function addFieldToFilter($field, $condition = null)
    {
        if ($field == 'website_ids') {
            return $this->addWebsiteFilter($condition);
        }

        parent::addFieldToFilter($field, $condition);
        return $this;
    }

    /**
     * Filter collection to only active or inactive rules
     *
     * @param int $isActive
     *
     * @return $this
     */
    public function addIsActiveFilter($isActive = 1)
    {
        if (!$this->getFlag('is_active_filter')) {
            $this->addFieldToFilter('is_active', (int) $isActive ? 1 : 0);
            $this->setFlag('is_active_filter', true);
        }

        return $this;
    }

    /**
     * Retrieve correspondent entity information (associations table name, columns names)
     * of rule's associated entity by specified entity type
     *
     * @param string $entityType
     *
     * @return array
     */
    protected function _getAssociatedEntityInfo($entityType)
    {
        if (isset($this->_associatedEntitiesMap[$entityType])) {
            return $this->_associatedEntitiesMap[$entityType];
        }

        throw Mage::exception(
            'Mage_Core',
            Mage::helper('rule')->__('There is no information about associated entity type "%s".', $entityType),
        );
    }

    /**
     * Set environment for all rules in collection
     *
     * @return $this
     */
    #[Deprecated(message: 'after 1.6.2.0')]
    public function setEnv(?Mage_Rule_Model_Environment $env = null)
    {
        $this->_env = $env;
        return $this;
    }

    /**
     * Retrieve environment for the rules in collection
     *
     * @return Mage_Rule_Model_Environment
     */
    #[Deprecated(message: 'after 1.6.2.0')]
    public function getEnv()
    {
        return $this->_env;
    }

    /**
     * Set filter for the collection based on the environment
     *
     * @return $this
     */
    #[Deprecated(message: 'after 1.6.2.0')]
    public function setActiveFilter()
    {
        return $this;
    }

    /**
     * Process the quote with all the rules in collection
     *
     * @return $this
     */
    #[Deprecated(message: 'after 1.6.2.0')]
    public function process()
    {
        return $this;
    }
}
