<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Directory
 */
/**
 * Directory country format model
 *
 * @package    Mage_Directory
 *
 * @method Mage_Directory_Model_Resource_Country_Format            _getResource()
 * @method Mage_Directory_Model_Resource_Country_Format_Collection getCollection()
 * @method Mage_Directory_Model_Resource_Country_Format            getResource()
 * @method Mage_Directory_Model_Resource_Country_Format_Collection getResourceCollection()
 * @method $this                                                   setCountryId(string $value)
 * @method $this                                                   setFormat(string $value)
 * @method $this                                                   setType(string $value)
 */
class Mage_Directory_Model_Country_Format extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('directory/country_format');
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
    public function getFormat()
    {
        return $this->getDataByKey('format');
    }
    /**
     * @return null|string
     */
    public function getType()
    {
        return $this->getDataByKey('type');
    }
}
