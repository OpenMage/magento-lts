<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Downloadable
 */
/**
 * Downloadable link model
 *
 * @package    Mage_Downloadable
 *
 * @method Mage_Downloadable_Model_Resource_Link            _getResource()
 * @method Mage_Downloadable_Model_Resource_Link_Collection getCollection()
 * @method Mage_Downloadable_Model_Resource_Link            getResource()
 * @method Mage_Downloadable_Model_Resource_Link_Collection getResourceCollection()
 * @method $this                                            setIsShareable(int $value)
 * @method $this                                            setLinkFile(string $value)
 * @method $this                                            setLinkType(string $value)
 * @method $this                                            setLinkUrl(string $value)
 * @method $this                                            setNumberOfDownloads(int $value)
 * @method $this                                            setPrice(float $value)
 * @method $this                                            setProduct(Mage_Catalog_Model_Product $value)
 * @method $this                                            setProductId(int $value)
 * @method $this                                            setProductWebsiteIds(array $value)
 * @method $this                                            setSampleFile(string $value)
 * @method $this                                            setSampleType(string $value)
 * @method $this                                            setSampleUrl(string $value)
 * @method $this                                            setSortOrder(int $value)
 * @method $this                                            setStoreId(int $value)
 * @method $this                                            setWebsiteId(int $value)
 */
class Mage_Downloadable_Model_Link extends Mage_Core_Model_Abstract
{
    public const XML_PATH_LINKS_TITLE              = 'catalog/downloadable/links_title';

    public const XML_PATH_DEFAULT_DOWNLOADS_NUMBER = 'catalog/downloadable/downloads_number';

    public const XML_PATH_TARGET_NEW_WINDOW        = 'catalog/downloadable/links_target_new_window';

    public const XML_PATH_CONFIG_IS_SHAREABLE      = 'catalog/downloadable/shareable';

    public const LINK_SHAREABLE_YES    = 1;

    public const LINK_SHAREABLE_NO     = 0;

    public const LINK_SHAREABLE_CONFIG = 2;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('downloadable/link');
        parent::_construct();
    }

    /**
     * Return link files path
     *
     * @return string
     */
    public static function getLinkDir()
    {
        return Mage::getBaseDir();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave()
    {
        $this->getResource()->saveItemTitleAndPrice($this);
        return parent::_afterSave();
    }

    /**
     * Retrieve base temporary path
     *
     * @return string
     */
    public static function getBaseTmpPath()
    {
        return Mage::getBaseDir('media') . DS . 'downloadable' . DS . 'tmp' . DS . 'links';
    }

    /**
     * Retrieve Base files path
     *
     * @return string
     */
    public static function getBasePath()
    {
        return Mage::getBaseDir('media') . DS . 'downloadable' . DS . 'files' . DS . 'links';
    }

    /**
     * Retrieve base sample temporary path
     *
     * @return string
     */
    public static function getBaseSampleTmpPath()
    {
        return Mage::getBaseDir('media') . DS . 'downloadable' . DS . 'tmp' . DS . 'link_samples';
    }

    /**
     * Retrieve base sample path
     *
     * @return string
     */
    public static function getBaseSamplePath()
    {
        return Mage::getBaseDir('media') . DS . 'downloadable' . DS . 'files' . DS . 'link_samples';
    }

    /**
     * Retrieve links searchable data
     *
     * @param  int   $productId
     * @param  int   $storeId
     * @return array
     */
    public function getSearchableData($productId, $storeId)
    {
        return $this->_getResource()
            ->getSearchableData($productId, $storeId);
    }
    /**
     * @return null|int
     */
    public function getIsShareable()
    {
        return $this->getDataByKey('is_shareable');
    }
    /**
     * @return null|bool
     */
    public function getIsUnlimited()
    {
        return $this->getDataByKey('is_unlimited');
    }
    /**
     * @return null|string
     */
    public function getLinkFile()
    {
        return $this->getDataByKey('link_file');
    }
    /**
     * @return null|int
     */
    public function getLinkId()
    {
        return $this->getDataByKey('link_id');
    }
    /**
     * @return null|string
     */
    public function getLinkType()
    {
        return $this->getDataByKey('link_type');
    }
    /**
     * @return null|string
     */
    public function getLinkUrl()
    {
        return $this->getDataByKey('link_url');
    }
    /**
     * @return null|int
     */
    public function getNumberOfDownloads()
    {
        return $this->getDataByKey('number_of_downloads');
    }
    /**
     * @return null|float
     */
    public function getPrice()
    {
        return $this->getDataByKey('price');
    }
    /**
     * @return null|Mage_Catalog_Model_Product
     */
    public function getProduct()
    {
        return $this->getDataByKey('product');
    }
    /**
     * @return null|int
     */
    public function getProductId()
    {
        return $this->getDataByKey('product_id');
    }
    /**
     * @return null|array
     */
    public function getProductWebsiteIds()
    {
        return $this->getDataByKey('product_website_ids');
    }
    /**
     * @return null|string
     */
    public function getSampleFile()
    {
        return $this->getDataByKey('sample_file');
    }
    /**
     * @return null|string
     */
    public function getSampleType()
    {
        return $this->getDataByKey('sample_type');
    }
    /**
     * @return null|string
     */
    public function getSampleUrl()
    {
        return $this->getDataByKey('sample_url');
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
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|string
     */
    public function getStoreTitle()
    {
        return $this->getDataByKey('store_title');
    }
    /**
     * @return null|string
     */
    public function getTitle()
    {
        return $this->getDataByKey('title');
    }
    /**
     * @return null|bool
     */
    public function getUseDefaultPrice()
    {
        return $this->getDataByKey('use_default_price');
    }
    /**
     * @return null|bool
     */
    public function getUseDefaultTitle()
    {
        return $this->getDataByKey('use_default_title');
    }
    /**
     * @return null|int
     */
    public function getWebsiteId()
    {
        return $this->getDataByKey('website_id');
    }
    /**
     * @return null|float
     */
    public function getWebsitePrice()
    {
        return $this->getDataByKey('website_price');
    }
}
