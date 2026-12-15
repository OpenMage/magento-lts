<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Customer
 */

/**
 * Customer country attribute source
 *
 * @package    Mage_Customer
 */
class Mage_Customer_Model_Entity_Address_Attribute_Source_Country extends Mage_Customer_Model_Resource_Address_Attribute_Source_Country
{
    /**
     * Factory instance
     *
     * @var Mage_Core_Model_Factory
     */
    protected $_factory;

    public function __construct(array $args = [])
    {
        $this->_factory = empty($args['factory']) ? Mage::getSingleton('core/factory') : $args['factory'];
    }

    /**
     * Retrieve all options
     *
     * @param  bool  $withEmpty     Argument has no effect, included for PHP 7.2 method signature compatibility
     * @param  bool  $defaultValues Argument has no effect, included for PHP 7.2 method signature compatibility
     * @return array
     */
    #[Override]
    public function getAllOptions($withEmpty = true, $defaultValues = false)
    {
        if (!$this->_options) {
            /** @var Mage_Directory_Model_Resource_Country_Collection $collection */
            $collection = $this->_factory->getResourceModel('directory/country_collection');
            $this->_options = $collection->loadByStore($this->getAttribute()->getStoreId())->toOptionArray();
        }

        return $this->_options;
    }
}
