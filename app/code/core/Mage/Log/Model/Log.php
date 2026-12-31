<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Log
 */
/**
 * Log Model
 *
 * @package    Mage_Log
 *
 * @method Mage_Log_Model_Resource_Log _getResource()
 * @method Mage_Log_Model_Resource_Log getResource()
 * @method $this                       setFirstVisitAt(string $value)
 * @method $this                       setLastUrlId(int $value)
 * @method $this                       setLastVisitAt(string $value)
 * @method $this                       setSessionId(string $value)
 * @method $this                       setStoreId(int $value)
 */
class Mage_Log_Model_Log extends Mage_Core_Model_Abstract
{
    public const XML_LOG_CLEAN_DAYS    = 'system/log/clean_after_day';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('log/log');
    }

    /**
     * @return int
     */
    public function getLogCleanTime()
    {
        return Mage::getStoreConfigAsInt(self::XML_LOG_CLEAN_DAYS) * 60 * 60 * 24;
    }

    /**
     * Clean Logs
     *
     * @return $this
     */
    public function clean()
    {
        $this->getResource()->clean($this);
        return $this;
    }
    /**
     * @return null|string
     */
    public function getFirstVisitAt()
    {
        return $this->getDataByKey('first_visit_at');
    }
    /**
     * @return null|int
     */
    public function getLastUrlId()
    {
        return $this->getDataByKey('last_url_id');
    }
    /**
     * @return null|string
     */
    public function getLastVisitAt()
    {
        return $this->getDataByKey('last_visit_at');
    }
    /**
     * @return null|string
     */
    public function getSessionId()
    {
        return $this->getDataByKey('session_id');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
}
