<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Tax
 */

/**
 * Tax class resource
 *
 * @package    Mage_Tax
 */
class Mage_Tax_Model_Resource_Class extends Mage_Core_Model_Resource_Db_Abstract
{
    protected function _construct()
    {
        $this->_init('tax/tax_class', 'class_id');
    }

    /**
     * Initialize unique fields
     *
     * @return $this
     */
    #[Override]
    protected function _initUniqueFields()
    {
        $this->_uniqueFields = [[
            'field' => ['class_type', 'class_name'],
            'title' => Mage::helper('tax')->__('An error occurred while saving this tax class. A class with the same name'),
        ]];
        return $this;
    }

    /**
     * Refuse to delete a tax class that tax rules, products or customer groups use
     *
     * The tax rule rows of a class are deleted with it (their foreign keys cascade), and
     * products and customer groups would keep a class that no longer exists. The checks use
     * the id of the class being deleted, so every caller gets them, and read from the write
     * connection, which runs the delete.
     *
     * @inheritDoc
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeDelete(Mage_Core_Model_Abstract $object)
    {
        $classId = (int) $object->getId();
        if ($classId > 0) {
            if ($this->_getRuleCount($classId) > 0) {
                Mage::throwException(Mage::helper('tax')->__('You cannot delete this tax class as it is used in Tax Rules. You have to delete the rules it is used in first.'));
            }

            $productCount = $this->_getProductCount($classId);
            if ($productCount > 0) {
                Mage::throwException(Mage::helper('tax')->__('You cannot delete this tax class as it is used for %d products.', $productCount));
            }

            $groupCount = $this->_getCustomerGroupCount($classId);
            if ($groupCount > 0) {
                Mage::throwException(Mage::helper('tax')->__('You cannot delete this tax class as it is used for %d customer groups.', $groupCount));
            }
        }

        return parent::_beforeDelete($object);
    }

    /**
     * Number of tax rule rows that use the class, as customer or as product tax class
     */
    protected function _getRuleCount(int $classId): int
    {
        $adapter = $this->_getWriteAdapter();
        $select = $adapter->select()
            ->from($this->getTable('tax/tax_calculation'), ['COUNT(*)'])
            ->where('customer_tax_class_id = ? OR product_tax_class_id = ?', $classId);

        return (int) $adapter->fetchOne($select);
    }

    /**
     * Number of products that use the class in any store
     */
    protected function _getProductCount(int $classId): int
    {
        $attribute = Mage::getSingleton('eav/config')->getAttribute(Mage_Catalog_Model_Product::ENTITY, 'tax_class_id');
        if (!$attribute instanceof Mage_Eav_Model_Entity_Attribute_Abstract || (int) $attribute->getId() === 0) {
            return 0;
        }

        $adapter = $this->_getWriteAdapter();
        $select = $adapter->select()
            ->from($attribute->getBackendTable(), ['COUNT(DISTINCT entity_id)'])
            ->where('attribute_id = ?', (int) $attribute->getId())
            ->where('value = ?', $classId);

        return (int) $adapter->fetchOne($select);
    }

    /**
     * Number of customer groups that use the class
     */
    protected function _getCustomerGroupCount(int $classId): int
    {
        $adapter = $this->_getWriteAdapter();
        $select = $adapter->select()
            ->from($this->getTable('customer/customer_group'), ['COUNT(*)'])
            ->where('tax_class_id = ?', $classId);

        return (int) $adapter->fetchOne($select);
    }
}
