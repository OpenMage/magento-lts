<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Dataflow
 */
/**
 * DataFlow Session Model
 *
 * @package    Mage_Dataflow
 *
 * @method Mage_Dataflow_Model_Resource_Session _getResource()
 * @method Mage_Dataflow_Model_Resource_Session getResource()
 * @method $this                                setComment(string $value)
 * @method $this                                setCreatedDate(string $value)
 * @method $this                                setDirection(string $value)
 * @method $this                                setFile(string $value)
 * @method $this                                setType(string $value)
 * @method $this                                setUserId(int $value)
 */
class Mage_Dataflow_Model_Session extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('dataflow/session');
    }
    /**
     * @return null|string
     */
    public function getComment()
    {
        return $this->getDataByKey('comment');
    }
    /**
     * @return null|string
     */
    public function getCreatedDate()
    {
        return $this->getDataByKey('created_date');
    }
    /**
     * @return null|string
     */
    public function getDirection()
    {
        return $this->getDataByKey('direction');
    }
    /**
     * @return null|string
     */
    public function getFile()
    {
        return $this->getDataByKey('file');
    }
    /**
     * @return null|string
     */
    public function getType()
    {
        return $this->getDataByKey('type');
    }
    /**
     * @return null|int
     */
    public function getUserId()
    {
        return $this->getDataByKey('user_id');
    }
}
