<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Eav
 */
/**
 * @package    Mage_Eav
 *
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Group            _getResource()
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Group_Collection getCollection()
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Group            getResource()
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Group_Collection getResourceCollection()
 * @method $this                                                     setAttributeGroupName(string $value)
 * @method $this                                                     setAttributes(Mage_Eav_Model_Entity_Attribute[] $value)
 * @method $this                                                     setAttributeSetId(int $value)
 * @method $this                                                     setDefaultId(int $value)
 * @method $this                                                     setSortOrder(int $value)
 */
class Mage_Eav_Model_Entity_Attribute_Group extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('eav/entity_attribute_group');
    }

    /**
     * Checks if current attribute group exists
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function itemExists()
    {
        return $this->_getResource()->itemExists($this);
    }
    /**
     * @return null|string
     */
    public function getAttributeGroupName()
    {
        return $this->getDataByKey('attribute_group_name');
    }
    /**
     * @return null|Mage_Eav_Model_Entity_Attribute[]
     */
    public function getAttributes()
    {
        return $this->getDataByKey('attributes');
    }
    /**
     * @return null|int
     */
    public function getAttributeSetId()
    {
        return $this->getDataByKey('attribute_set_id');
    }
    /**
     * @return null|int
     */
    public function getDefaultId()
    {
        return $this->getDataByKey('default_id');
    }
    /**
     * @return null|int
     */
    public function getSortOrder()
    {
        return $this->getDataByKey('sort_order');
    }
}
