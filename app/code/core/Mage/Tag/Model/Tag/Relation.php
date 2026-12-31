<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Tag
 */
/**
 * Tag relation model
 *
 * @package    Mage_Tag
 *
 * @method Mage_Tag_Model_Resource_Tag_Relation _getResource()
 * @method Mage_Tag_Model_Resource_Tag_Relation getResource()
 * @method bool                                 hasStoreId()
 * @method $this                                setActive(int $value)
 * @method $this                                setAddedProductIds(array $value)
 * @method $this                                setCustomerId(int $value)
 * @method $this                                setProductId(int $value)
 * @method $this                                setProductIds(array $value)
 * @method $this                                setRelatedTagIds(array $value)
 * @method $this                                setStatusFilter(string $value)
 * @method $this                                setStoreId(int $value)
 * @method $this                                setTagId(int $value)
 */
class Mage_Tag_Model_Tag_Relation extends Mage_Core_Model_Abstract
{
    /**
     * Relation statuses
     */
    public const STATUS_ACTIVE     = 1;

    public const STATUS_NOT_ACTIVE = 0;

    /**
     * Entity code.
     * Can be used as part of method name for entity processing
     */
    public const ENTITY = 'tag_relation';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('tag/tag_relation');
    }

    /**
     * Init indexing process after tag data commit
     *
     * @return $this
     */
    #[Override]
    public function afterCommitCallback()
    {
        parent::afterCommitCallback();
        Mage::getSingleton('index/indexer')->processEntityAction(
            $this,
            self::ENTITY,
            Mage_Index_Model_Event::TYPE_SAVE,
        );
        return $this;
    }

    /**
     * Load relation by Product (optional), tag, customer and store
     *
     * @param  null|int $productId
     * @param  int      $tagId
     * @param  int      $customerId
     * @param  null|int $storeId
     * @return $this
     */
    public function loadByTagCustomer($productId, $tagId, $customerId, $storeId = null)
    {
        $this->setProductId($productId);
        $this->setTagId($tagId);
        $this->setCustomerId($customerId);
        if (!is_null($storeId)) {
            $this->setStoreId($storeId);
        }

        $this->_getResource()->loadByTagCustomer($this);
        return $this;
    }

    /**
     * Retrieve Relation Product Ids
     *
     * @return array
     */
    public function getProductIds()
    {
        $ids = $this->getDataByKey('product_ids');
        if (is_null($ids)) {
            $ids = $this->_getResource()->getProductIds($this);
            $this->setProductIds($ids);
        }

        return $ids;
    }

    /**
     * Retrieve list of related tag ids for products specified in current object
     *
     * @return array
     */
    public function getRelatedTagIds()
    {
        if (is_null($this->getDataByKey('related_tag_ids'))) {
            $this->setRelatedTagIds($this->_getResource()->getRelatedTagIds($this));
        }

        return $this->getDataByKey('related_tag_ids');
    }

    /**
     * Deactivate tag relations (using current settings)
     *
     * @return $this
     */
    public function deactivate()
    {
        $this->_getResource()->deactivate($this->getTagId(), $this->getCustomerId());
        return $this;
    }

    /**
     * Add TAG to PRODUCT relations
     *
     * @param  array $productIds
     * @return $this
     */
    public function addRelations(Mage_Tag_Model_Tag $model, $productIds = [])
    {
        $this->setAddedProductIds($productIds);
        $this->setTagId($model->getTagId());
        $this->setCustomerId(null);
        $this->setStoreId($model->getStore());
        $this->_getResource()->addRelations($this);
        return $this;
    }
    /**
     * @return null|int
     */
    public function getActive()
    {
        return $this->getDataByKey('active');
    }
    /**
     * @return null|array
     */
    public function getAddedProductIds()
    {
        return $this->getDataByKey('added_product_ids');
    }
    /**
     * @return null|int
     */
    public function getCustomerId()
    {
        return $this->getDataByKey('customer_id');
    }
    /**
     * @return null|int
     */
    public function getProductId()
    {
        return $this->getDataByKey('product_id');
    }
    /**
     * @return null|string
     */
    public function getStatusFilter()
    {
        return $this->getDataByKey('status_filter');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|int
     */
    public function getTagId()
    {
        return $this->getDataByKey('tag_id');
    }
}
