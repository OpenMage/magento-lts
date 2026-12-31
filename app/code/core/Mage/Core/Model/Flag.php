<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */
/**
 * Core Flag model
 *
 * @package    Mage_Core
 *
 * @method Mage_Core_Model_Resource_Flag _getResource()
 * @method Mage_Core_Model_Resource_Flag getResource()
 * @method bool                          hasFlagData()
 * @method $this                         setFlagCode(string $value)
 * @method $this                         setLastUpdate(string $value)
 * @method $this                         setState(int $value)
 */
class Mage_Core_Model_Flag extends Mage_Core_Model_Abstract
{
    /**
     * Flag code
     *
     * @var null|string
     */
    protected $_flagCode = null;

    /**
     * Init resource model
     * Set flag_code if it is specified in arguments
     */
    protected function _construct()
    {
        if ($this->hasData('flag_code')) {
            $this->_flagCode = $this->getDataByKey('flag_code');
        }

        $this->_init('core/flag');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _beforeSave()
    {
        if (is_null($this->_flagCode)) {
            Mage::throwException(Mage::helper('core')->__('Please define flag code.'));
        }

        $this->setFlagCode($this->_flagCode);
        $this->setLastUpdate(date(Varien_Db_Adapter_Pdo_Mysql::TIMESTAMP_FORMAT));

        return parent::_beforeSave();
    }

    /**
     * Retrieve flag data
     *
     * @return mixed
     */
    public function getFlagData()
    {
        if ($this->hasFlagData()) {
            return unserialize($this->getDataByKey('flag_data'), ['allowed_classes' => false]);
        }

        return null;
    }

    /**
     * Set flag data
     *
     * @param  mixed $value
     * @return $this
     */
    public function setFlagData($value)
    {
        return $this->setData('flag_data', serialize($value));
    }

    /**
     * load self (load by flag code)
     *
     * @return $this
     */
    public function loadSelf()
    {
        if (is_null($this->_flagCode)) {
            Mage::throwException(Mage::helper('core')->__('Please define flag code.'));
        }

        return $this->load($this->_flagCode, 'flag_code');
    }
    /**
     * @return null|string
     */
    public function getFlagCode()
    {
        return $this->getDataByKey('flag_code');
    }
    /**
     * @return null|string
     */
    public function getLastUpdate()
    {
        return $this->getDataByKey('last_update');
    }
    /**
     * @return null|int
     */
    public function getState()
    {
        return $this->getDataByKey('state');
    }
}
