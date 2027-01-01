<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */
/**
 * Product list
 *
 * @package    Mage_Catalog
 *
 * @method $this  setAvailableOrders(array $value)
 * @method $this  setCategoryId(int $value)
 * @method $this  setDefaultDirection(string $value)
 * @method $this  setModes(array $value)
 * @method $this  setSortBy(string $value)
 */
class Mage_Catalog_Block_Product_List extends Mage_Catalog_Block_Product_Abstract
{
    /**
     * Default toolbar block name
     *
     * @var string
     */
    protected $_defaultToolbarBlock = 'catalog/product_list_toolbar';

    /**
     * Product Collection
     *
     * @var null|Mage_Catalog_Model_Resource_Product_Collection
     */
    protected $_productCollection;

    /**
     * Retrieve loaded category collection
     *
     * @return Mage_Catalog_Model_Resource_Product_Collection
     */
    protected function _getProductCollection()
    {
        if (is_null($this->_productCollection)) {
            $layer = $this->getLayer();
            /** @var Mage_Catalog_Model_Layer $layer */
            if ($this->getShowRootCategory()) {
                $this->setCategoryId(Mage::app()->getStore()->getRootCategoryId());
            }

            if (Mage::registry('product')) {
                /** @var Mage_Catalog_Model_Resource_Category_Collection $categories */
                $categories = Mage::registry('product')->getCategoryCollection()
                    ->setPage(1, 1)
                    ->load();
                if ($categories->count()) {
                    $this->setCategoryId($categories->getFirstItem()->getId());
                }
            }

            $origCategory = null;
            if ($this->getCategoryId()) {
                $category = Mage::getModel('catalog/category')->load($this->getCategoryId());
                if ($category->getId()) {
                    $origCategory = $layer->getCurrentCategory();
                    $layer->setCurrentCategory($category);
                    $this->addModelTags($category);
                }
            }

            $this->_productCollection = $layer->getProductCollection();

            $this->prepareSortableFieldsByCategory($layer->getCurrentCategory());

            if ($origCategory) {
                $layer->setCurrentCategory($origCategory);
            }
        }

        return $this->_productCollection;
    }

    /**
     * Get catalog layer model
     *
     * @return Mage_Catalog_Model_Layer
     */
    public function getLayer()
    {
        $layer = Mage::registry('current_layer');
        if ($layer) {
            return $layer;
        }

        return Mage::getSingleton('catalog/layer');
    }

    /**
     * Retrieve loaded category collection
     *
     * @return Mage_Catalog_Model_Resource_Product_Collection
     */
    public function getLoadedProductCollection()
    {
        return $this->_getProductCollection();
    }

    /**
     * Retrieve current view mode
     *
     * @return string
     */
    public function getMode()
    {
        return $this->getChild('toolbar')->getCurrentMode();
    }

    /**
     * Need use as _prepareLayout - but problem in declaring collection from
     * another block (was problem with search result)
     */
    #[Override]
    protected function _beforeToHtml()
    {
        $toolbar = $this->getToolbarBlock();

        // called prepare sortable parameters
        $collection = $this->_getProductCollection();

        // use sortable parameters
        if ($orders = $this->getAvailableOrders()) {
            $toolbar->setAvailableOrders($orders);
        }

        if ($sort = $this->getSortBy()) {
            $toolbar->setDefaultOrder($sort);
        }

        if ($dir = $this->getDefaultDirection()) {
            $toolbar->setDefaultDirection($dir);
        }

        if ($modes = $this->getModes()) {
            $toolbar->setModes($modes);
        }

        // set collection to toolbar and apply sort
        $toolbar->setCollection($collection);

        $this->setChild('toolbar', $toolbar);
        Mage::dispatchEvent('catalog_block_product_list_collection', [
            'collection' => $this->_getProductCollection(),
        ]);

        $this->_getProductCollection()->load();

        return parent::_beforeToHtml();
    }

    /**
     * Retrieve Toolbar block
     *
     * @return Mage_Catalog_Block_Product_List_Toolbar|Mage_Core_Block_Abstract
     */
    public function getToolbarBlock()
    {
        if (($blockName = $this->getToolbarBlockName()) && $block = $this->getLayout()->getBlock($blockName)) {
            return $block;
        }

        return $this->getLayout()->createBlock($this->_defaultToolbarBlock, microtime());
    }

    /**
     * Retrieve additional blocks html
     *
     * @return string
     */
    public function getAdditionalHtml()
    {
        return $this->getChildHtml('additional');
    }

    /**
     * Retrieve list toolbar HTML
     *
     * @return string
     */
    public function getToolbarHtml()
    {
        return $this->getChildHtml('toolbar');
    }

    /**
     * @param  Mage_Catalog_Model_Resource_Product_Collection $collection
     * @return $this
     */
    public function setCollection($collection)
    {
        $this->_productCollection = $collection;
        return $this;
    }

    /**
     * @param  array|int|Mage_Core_Model_Config_Element|string $code
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function addAttribute($code)
    {
        $this->_getProductCollection()->addAttributeToSelect($code);
        return $this;
    }

    /**
     * @return mixed
     */
    public function getPriceBlockTemplate()
    {
        return $this->_getData('price_block_template');
    }

    /**
     * Retrieve Catalog Config object
     *
     * @return Mage_Catalog_Model_Config
     */
    protected function _getConfig()
    {
        return Mage::getSingleton('catalog/config');
    }

    /**
     * Prepare Sort By fields from Category Data
     *
     * @param  Mage_Catalog_Model_Category $category
     * @return $this
     */
    public function prepareSortableFieldsByCategory($category)
    {
        if (!$this->getAvailableOrders()) {
            $this->setAvailableOrders($category->getAvailableSortByOptions());
        }

        $availableOrders = $this->getAvailableOrders();
        if (!$this->getSortBy() && $categorySortBy = $category->getDefaultSortBy()) {
            if (!$availableOrders) {
                $availableOrders = $this->_getConfig()->getAttributeUsedForSortByArray();
            }

            if (isset($availableOrders[$categorySortBy])) {
                $this->setSortBy($categorySortBy);
            }
        }

        return $this;
    }

    /**
     * Retrieve block cache tags based on product collection
     *
     * @return array
     */
    #[Override]
    public function getCacheTags()
    {
        return array_merge(
            parent::getCacheTags(),
            $this->getItemsTags($this->_getProductCollection()),
        );
    }
    /**
     * @return array|null
     */
    public function getAvailableOrders()
    {
        return $this->getDataByKey('available_orders');
    }
    /**
     * @return int|null
     */
    public function getCategoryId()
    {
        return $this->getDataByKey('category_id');
    }
    /**
     * @return string|null
     */
    public function getDefaultDirection()
    {
        return $this->getDataByKey('default_direction');
    }
    /**
     * @return array|null
     */
    public function getModes()
    {
        return $this->getDataByKey('modes');
    }
    /**
     * @return bool|null
     */
    public function getShowRootCategory()
    {
        return $this->getDataByKey('show_root_category');
    }
    /**
     * @return string|null
     */
    public function getSortBy()
    {
        return $this->getDataByKey('sort_by');
    }
    /**
     * @return string|null
     */
    public function getToolbarBlockName()
    {
        return $this->getDataByKey('toolbar_block_name');
    }
}
