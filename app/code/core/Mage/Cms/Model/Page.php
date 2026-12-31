<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Cms
 */
/**
 * Cms Page Model
 *
 * @package    Mage_Cms
 *
 * @method Mage_Cms_Model_Resource_Page            _getResource()
 * @method Mage_Cms_Model_Resource_Page_Collection getCollection()
 * @method Mage_Cms_Model_Resource_Page            getResource()
 * @method Mage_Cms_Model_Resource_Page_Collection getResourceCollection()
 * @method bool                                    hasCreationTime()
 * @method bool                                    hasStores()
 * @method $this                                   setContent(string $value)
 * @method $this                                   setContentHeading(string $value)
 * @method $this                                   setCreationTime(string $value)
 * @method $this                                   setCustomLayoutUpdateXml(string $value)
 * @method $this                                   setCustomRootTemplate(string $value)
 * @method $this                                   setCustomTheme(string $value)
 * @method $this                                   setCustomThemeFrom(string $value)
 * @method $this                                   setCustomThemeTo(string $value)
 * @method $this                                   setIdentifier(string $value)
 * @method $this                                   setIsActive(int $value)
 * @method $this                                   setLayoutUpdateXml(string $value)
 * @method $this                                   setMetaDescription(string $value)
 * @method $this                                   setMetaKeywords(string $value)
 * @method $this                                   setRootTemplate(string $value)
 * @method $this                                   setSortOrder(int $value)
 * @method $this                                   setStoreId(int $value)
 * @method $this                                   setTitle(string $value)
 * @method $this                                   setUpdateTime(string $value)
 */
class Mage_Cms_Model_Page extends Mage_Core_Model_Abstract
{
    public const NOROUTE_PAGE_ID = 'no-route';

    /**
     * Page's Statuses
     */
    public const STATUS_ENABLED  = 1;

    public const STATUS_DISABLED = 0;

    public const CACHE_TAG       = 'cms_page';

    protected $_cacheTag         = 'cms_page';

    /**
     * Prefix of model events names
     *
     * @var string
     */
    protected $_eventPrefix = 'cms_page';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->_init('cms/page');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function load($id, $field = null)
    {
        if (is_null($id)) {
            return $this->noRoutePage();
        }

        return parent::load($id, $field);
    }

    /**
     * Load No-Route Page
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function noRoutePage()
    {
        return $this->load(self::NOROUTE_PAGE_ID, $this->getIdFieldName());
    }

    /**
     * Check if page identifier exist for specific store
     * return page id if page exists
     *
     * @param  string              $identifier
     * @param  int                 $storeId
     * @return string
     * @throws Mage_Core_Exception
     */
    public function checkIdentifier($identifier, $storeId)
    {
        return $this->_getResource()->checkIdentifier($identifier, $storeId);
    }

    /**
     * Retrieves cms page title from DB by passed identifier.
     * @throws Mage_Core_Exception
     */
    public function getCmsPageTitleByIdentifier(string $identifier): string
    {
        return $this->_getResource()->getCmsPageTitleByIdentifier($identifier);
    }

    /**
     * Retrieves cms page title from DB by passed id.
     *
     * @param  int|string          $id
     * @throws Mage_Core_Exception
     */
    public function getCmsPageTitleById($id): string
    {
        return $this->_getResource()->getCmsPageTitleById($id);
    }

    /**
     * Retrieves cms page identifier from DB by passed id.
     *
     * @param  int|string          $id
     * @throws Mage_Core_Exception
     */
    public function getCmsPageIdentifierById($id): string
    {
        return $this->_getResource()->getCmsPageIdentifierById($id);
    }

    /**
     * Prepare page's statuses.
     * Available event cms_page_get_available_statuses to customize statuses.
     *
     * @return array
     */
    public function getAvailableStatuses()
    {
        $statuses = new Varien_Object([
            self::STATUS_ENABLED => Mage::helper('cms')->__('Enabled'),
            self::STATUS_DISABLED => Mage::helper('cms')->__('Disabled'),
        ]);

        Mage::dispatchEvent('cms_page_get_available_statuses', ['statuses' => $statuses]);

        return $statuses->getData();
    }

    /**
     * @throws Mage_Core_Exception
     */
    public function getUsedInStoreConfigCollection(?array $paths = []): Mage_Core_Model_Resource_Db_Collection_Abstract
    {
        return $this->_getResource()->getUsedInStoreConfigCollection($this, $paths);
    }

    /**
     * @throws Mage_Core_Exception
     */
    public function isUsedInStoreConfig(?array $paths = []): bool
    {
        return $this->_getResource()->isUsedInStoreConfig($this, $paths);
    }
    /**
     * @return null|string
     */
    public function getContent()
    {
        return $this->getDataByKey('content');
    }
    /**
     * @return null|string
     */
    public function getContentHeading()
    {
        return $this->getDataByKey('content_heading');
    }
    /**
     * @return null|string
     */
    public function getCreationTime()
    {
        return $this->getDataByKey('creation_time');
    }
    /**
     * @return null|string
     */
    public function getCustomLayoutUpdateXml()
    {
        return $this->getDataByKey('custom_layout_update_xml');
    }
    /**
     * @return null|string
     */
    public function getCustomRootTemplate()
    {
        return $this->getDataByKey('custom_root_template');
    }
    /**
     * @return null|string
     */
    public function getCustomTheme()
    {
        return $this->getDataByKey('custom_theme');
    }
    /**
     * @return null|string
     */
    public function getCustomThemeFrom()
    {
        return $this->getDataByKey('custom_theme_from');
    }
    /**
     * @return null|string
     */
    public function getCustomThemeTo()
    {
        return $this->getDataByKey('custom_theme_to');
    }
    /**
     * @return null|string
     */
    public function getIdentifier()
    {
        return $this->getDataByKey('identifier');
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
    public function getLayoutUpdateXml()
    {
        return $this->getDataByKey('layout_update_xml');
    }
    /**
     * @return null|string
     */
    public function getMetaDescription()
    {
        return $this->getDataByKey('meta_description');
    }
    /**
     * @return null|string
     */
    public function getMetaKeywords()
    {
        return $this->getDataByKey('meta_keywords');
    }
    /**
     * @return null|string
     */
    public function getPreviewUrl()
    {
        return $this->getDataByKey('preview_url');
    }
    /**
     * @return null|string
     */
    public function getRootTemplate()
    {
        return $this->getDataByKey('root_template');
    }
    /**
     * @return null|int
     */
    public function getSortOrder()
    {
        return $this->getDataByKey('sort_order');
    }
    /**
     * @return null|string
     */
    public function getStoreCode()
    {
        return $this->getDataByKey('store_code');
    }
    /**
     * @return null|string
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|array
     */
    public function getStores()
    {
        return $this->getDataByKey('stores');
    }
    /**
     * @return null|string
     */
    public function getTitle()
    {
        return $this->getDataByKey('title');
    }
    /**
     * @return null|string
     */
    public function getUpdateTime()
    {
        return $this->getDataByKey('update_time');
    }
}
