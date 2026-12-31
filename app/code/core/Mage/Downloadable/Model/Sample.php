<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Downloadable
 */
/**
 * Downloadable sample model
 *
 * @package    Mage_Downloadable
 *
 * @method Mage_Downloadable_Model_Resource_Sample            _getResource()
 * @method Mage_Downloadable_Model_Resource_Sample_Collection getCollection()
 * @method Mage_Downloadable_Model_Resource_Sample            getResource()
 * @method Mage_Downloadable_Model_Resource_Sample_Collection getResourceCollection()
 * @method $this                                              setProductId(int $value)
 * @method $this                                              setSampleFile(string $value)
 * @method $this                                              setSampleType(string $value)
 * @method $this                                              setSampleUrl(string $value)
 * @method $this                                              setSortOrder(int $value)
 * @method $this                                              setStoreId(int $value)
 */
class Mage_Downloadable_Model_Sample extends Mage_Core_Model_Abstract
{
    public const XML_PATH_SAMPLES_TITLE = 'catalog/downloadable/samples_title';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('downloadable/sample');
        parent::_construct();
    }

    /**
     * Return sample files path
     *
     * @return string
     */
    public static function getSampleDir()
    {
        return Mage::getBaseDir();
    }

    /**
     * After save process
     *
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave()
    {
        $this->getResource()
            ->saveItemTitle($this);
        return parent::_afterSave();
    }

    /**
     * Retrieve sample URL
     *
     * @return string
     */
    public function getUrl()
    {
        if ($this->getSampleUrl()) {
            return $this->getSampleUrl();
        }

        return $this->getSampleFile();
    }

    /**
     * Retrieve base tmp path
     *
     * @return string
     */
    public static function getBaseTmpPath()
    {
        return Mage::getBaseDir('media') . DS . 'downloadable' . DS . 'tmp' . DS . 'samples';
    }

    /**
     * Retrieve sample files path
     *
     * @return string
     */
    public static function getBasePath()
    {
        return Mage::getBaseDir('media') . DS . 'downloadable' . DS . 'files' . DS . 'samples';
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
    public function getProductId()
    {
        return $this->getDataByKey('product_id');
    }
    /**
     * @return null|(null | string)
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
    public function getUseDefaultTitle()
    {
        return $this->getDataByKey('use_default_title');
    }
}
