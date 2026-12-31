<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_CatalogSearch
 */
/**
 * Catalog search query model
 *
 * @package    Mage_CatalogSearch
 *
 * @method Mage_CatalogSearch_Model_Resource_Query            _getResource()
 * @method Mage_CatalogSearch_Model_Resource_Query_Collection getCollection()
 * @method Mage_CatalogSearch_Model_Resource_Query            getResource()
 * @method Mage_CatalogSearch_Model_Resource_Query_Collection getResourceCollection()
 * @method $this                                              setDisplayInTerms(int $value)
 * @method $this                                              setIsActive(int $value)
 * @method $this                                              setIsProcessed(int $value)
 * @method $this                                              setNumResults(int $value)
 * @method $this                                              setPopularity(int $value)
 * @method $this                                              setQueryText(string $value)
 * @method $this                                              setRatio(float $value)
 * @method $this                                              setRedirect(string $value)
 * @method $this                                              setSynonymFor(string $value)
 */
class Mage_CatalogSearch_Model_Query extends Mage_Core_Model_Abstract
{
    protected $_eventPrefix = 'catalogsearch_query';

    /**
     * @var string
     */
    protected $_eventObject = 'catalogsearch_query';

    public const CACHE_TAG                     = 'SEARCH_QUERY';

    public const XML_PATH_MIN_QUERY_LENGTH     = 'catalog/search/min_query_length';

    public const XML_PATH_MAX_QUERY_LENGTH     = 'catalog/search/max_query_length';

    public const XML_PATH_MAX_QUERY_WORDS      = 'catalog/search/max_query_words';

    public const XML_PATH_AJAX_SUGGESTION_COUNT = 'catalog/search/show_autocomplete_results_count';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('catalogsearch/query');
    }

    /**
     * Retrieve search collection
     *
     * @return Mage_CatalogSearch_Model_Resource_Search_Collection
     */
    public function getSearchCollection()
    {
        return Mage::getResourceModel('catalogsearch/search_collection');
    }

    /**
     * Retrieve collection of search results
     *
     * @return Mage_Eav_Model_Entity_Collection_Abstract
     */
    public function getResultCollection()
    {
        $collection = $this->getDataByKey('result_collection');
        if (is_null($collection)) {
            $collection = $this->getSearchCollection();

            $text = $this->getSynonymFor();
            if (!$text) {
                $text = $this->getQueryText();
            }

            $collection->addSearchFilter($text)
                ->addStoreFilter()
                ->addPriceData()
                ->addTaxPercents();
            $this->setData('result_collection', $collection);
        }

        return $collection;
    }

    /**
     * Retrieve collection of suggest queries
     *
     * @return Mage_CatalogSearch_Model_Resource_Query_Collection
     */
    public function getSuggestCollection()
    {
        $collection = $this->getDataByKey('suggest_collection');
        if (is_null($collection)) {
            $collection = Mage::getResourceModel('catalogsearch/query_collection')
                ->setStoreId($this->getStoreId())
                ->setQueryFilter($this->getQueryText());
            $this->setData('suggest_collection', $collection);
        }

        return $collection;
    }

    /**
     * Load Query object by query string
     *
     * @param  string $text
     * @return $this
     */
    public function loadByQuery($text)
    {
        $this->_getResource()->loadByQuery($this, $text);
        $this->_afterLoad();
        $this->setOrigData();
        return $this;
    }

    /**
     * Load Query object only by query text (skip 'synonym For')
     *
     * @param  string $text
     * @return $this
     */
    public function loadByQueryText($text)
    {
        $this->_getResource()->loadByQueryText($this, $text);
        $this->_afterLoad();
        $this->setOrigData();
        return $this;
    }

    /**
     * Set Store Id
     *
     * @param int $storeId
     */
    public function setStoreId($storeId)
    {
        $this->setData('store_id', $storeId);
    }

    /**
     * Retrieve store Id
     *
     * @return int
     */
    public function getStoreId()
    {
        if (!$storeId = $this->getDataByKey('store_id')) {
            return Mage::app()->getStore()->getId();
        }

        return $storeId;
    }

    /**
     * Prepare save query for result
     *
     * @return $this
     */
    public function prepare()
    {
        if (!$this->getId()) {
            $this->setIsActive(0);
            $this->setIsProcessed(0);
            $this->save();
            $this->setIsActive(1);
        }

        return $this;
    }

    /**
     * Retrieve minimum query length
     *
     * @return int
     */
    public function getMinQueryLength()
    {
        return Mage::getStoreConfig(self::XML_PATH_MIN_QUERY_LENGTH, $this->getStoreId());
    }

    /**
     * Retrieve maximum query length
     *
     * @return int
     */
    public function getMaxQueryLength()
    {
        return Mage::getStoreConfig(self::XML_PATH_MAX_QUERY_LENGTH, $this->getStoreId());
    }

    /**
     * Retrieve maximum query words for like search
     *
     * @return int
     */
    public function getMaxQueryWords()
    {
        return Mage::getStoreConfig(self::XML_PATH_MAX_QUERY_WORDS, $this->getStoreId());
    }

    /**
     * Validate search term data entered in the admin
     *
     * @return string[]|true
     * @throws Exception
     */
    public function validate()
    {
        $validator  = $this->getValidationHelper();
        $violations = new ArrayObject();

        $violations->append($validator->validateNotEmpty(
            value: $this->getQueryText(),
            message: Mage::helper('catalog')->__('Search Query is required field.'),
        ));

        $errors = $validator->getErrorMessages($violations);
        if (!$errors instanceof ArrayObject) {
            return true;
        }

        return (array) $errors;
    }
    /**
     * @return null|int
     */
    public function getDisplayInTerms()
    {
        return $this->getDataByKey('display_in_terms');
    }
    /**
     * @return null|int
     */
    public function getIsActive()
    {
        return $this->getDataByKey('is_active');
    }
    /**
     * @return null|int
     */
    public function getIsProcessed()
    {
        return $this->getDataByKey('is_processed');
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
    public function getNumResults()
    {
        return $this->getDataByKey('num_results');
    }
    /**
     * @return null|int
     */
    public function getPopularity()
    {
        return $this->getDataByKey('popularity');
    }
    /**
     * @return null|string
     */
    public function getQueryText()
    {
        return $this->getDataByKey('query_text');
    }
    /**
     * @return null|string
     */
    public function getRedirect()
    {
        return $this->getDataByKey('redirect');
    }
    /**
     * @return null|string
     */
    public function getSynonymFor()
    {
        return $this->getDataByKey('synonym_for');
    }
}
