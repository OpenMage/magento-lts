<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Directory
 */
/**
 * @package    Mage_Directory
 *
 * @method Mage_Directory_Model_Resource_Region            _getResource()
 * @method Mage_Directory_Model_Resource_Region_Collection getCollection()
 * @method Mage_Directory_Model_Resource_Region            getResource()
 * @method Mage_Directory_Model_Resource_Region_Collection getResourceCollection()
 * @method $this                                           setCode(string $value)
 * @method $this                                           setCountryId(string $value)
 * @method $this                                           setDefaultName(string $value)
 */
class Mage_Directory_Model_Region extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('directory/region');
    }

    /**
     * Retrieve region name
     *
     * If name is no declared, then default_name is used
     *
     * @return string
     */
    public function getName()
    {
        $name = $this->getDataByKey('name');
        if (is_null($name)) {
            return $this->getDataByKey('default_name');
        }

        return $name;
    }

    /**
     * @param  string $code
     * @param  string $countryId
     * @return $this
     */
    public function loadByCode($code, $countryId)
    {
        if ($code) {
            $this->_getResource()->loadByCode($this, $code, $countryId);
        }

        return $this;
    }

    /**
     * @param  string $name
     * @param  string $countryId
     * @return $this
     */
    public function loadByName($name, $countryId)
    {
        $this->_getResource()->loadByName($this, $name, $countryId);
        return $this;
    }
    /**
     * @return null|string
     */
    public function getCode()
    {
        return $this->getDataByKey('code');
    }
    /**
     * @return null|string
     */
    public function getCountryId()
    {
        return $this->getDataByKey('country_id');
    }
    /**
     * @return null|string
     */
    public function getDefaultName()
    {
        return $this->getDataByKey('default_name');
    }
    /**
     * @return null|int
     */
    public function getRegionId()
    {
        return $this->getDataByKey('region_id');
    }
}
