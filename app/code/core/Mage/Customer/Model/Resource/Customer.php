<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Customer
 */

/**
 * Customer entity resource model
 *
 * @package    Mage_Customer
 *
 * @method false|Mage_Customer_Model_Attribute getAttribute(int|Mage_Core_Model_Config_Element|Mage_Eav_Model_Entity_Attribute_Abstract|string $attribute)
 * @method $this                               setStore(int $storeId)
 */
class Mage_Customer_Model_Resource_Customer extends Mage_Eav_Model_Entity_Abstract
{
    /**
     * @throws Mage_Core_Exception
     */
    public function __construct()
    {
        $this->setType('customer');
        $this->setConnection('customer_read', 'customer_write');
    }

    /**
     * Retrieve customer entity default attributes
     *
     * @return array<int, string>
     */
    #[Override]
    protected function _getDefaultAttributes()
    {
        return [
            'entity_type_id',
            'attribute_set_id',
            'created_at',
            'updated_at',
            'increment_id',
            'store_id',
            'website_id',
        ];
    }

    /**
     * Check customer scope, email and confirmation key before saving
     *
     * @param  Mage_Customer_Model_Customer              $object
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Eav_Model_Entity_Attribute_Exception
     */
    #[Override]
    protected function _beforeSave(Varien_Object $object)
    {
        parent::_beforeSave($object);

        if (!$object->getEmail()) {
            throw Mage::exception('Mage_Customer', Mage::helper('customer')->__('Customer email is required'));
        }

        $adapter = $this->_getWriteAdapter();
        $bind    = ['email' => $object->getEmail()];

        $select = $adapter->select()
            ->from($this->getEntityTable(), [$this->getEntityIdField()])
            ->where('email = :email');
        if ($object->getSharingConfig()->isWebsiteScope()) {
            $bind['website_id'] = (int) $object->getWebsiteId();
            $select->where('website_id = :website_id');
        }

        if ($object->getId()) {
            $bind['entity_id'] = (int) $object->getId();
            $select->where('entity_id != :entity_id');
        }

        $result = $adapter->fetchOne($select, $bind);
        if ($result) {
            throw Mage::exception(
                'Mage_Customer',
                Mage::helper('customer')->__('This customer email already exists'),
                Mage_Customer_Model_Customer::EXCEPTION_EMAIL_EXISTS,
            );
        }

        // set confirmation key logic
        if ($object->getForceConfirmed()) {
            $object->setConfirmation(null);
        } elseif (!$object->getId() && $object->isConfirmationRequired()) {
            $object->setConfirmation($object->getRandomConfirmationKey());
        }

        // remove customer confirmation key from database, if empty
        if (!$object->getConfirmation()) {
            $object->setConfirmation(null);
        }

        return $this;
    }

    /**
     * Save customer addresses and set default addresses in attributes backend
     *
     * @param  Mage_Customer_Model_Customer              $object
     * @return Mage_Eav_Model_Entity_Abstract
     * @throws Mage_Eav_Model_Entity_Attribute_Exception
     */
    #[Override]
    protected function _afterSave(Varien_Object $object)
    {
        $this->_saveAddresses($object);
        return parent::_afterSave($object);
    }

    /**
     * Save/delete customer address
     *
     * @return $this
     * @throws Exception
     * @throws Mage_Core_Exception
     * @throws Throwable
     */
    protected function _saveAddresses(Mage_Customer_Model_Customer $customer)
    {
        $defaultBillingId  = $customer->getDataByKey('default_billing');
        $defaultShippingId = $customer->getDataByKey('default_shipping');
        foreach ($customer->getAddresses() as $address) {
            if ($address->getDataByKey('_deleted')) {
                if ($address->getId() == $defaultBillingId) {
                    $customer->setData('default_billing');
                }

                if ($address->getId() == $defaultShippingId) {
                    $customer->setData('default_shipping');
                }

                $address->delete();
            } else {
                if ($address->getParentId() != $customer->getId()) {
                    $address->setParentId($customer->getId());
                }

                if ($address->hasDataChanges()) {
                    $address->setStoreId($customer->getStoreId())
                        ->setIsCustomerSaveTransaction(true)
                        ->save();
                } else {
                    $address->setStoreId($customer->getStoreId())
                        ->setIsCustomerSaveTransaction(true);
                }

                if (($address->getIsPrimaryBilling() || $address->getIsDefaultBilling())
                    && $address->getId() != $defaultBillingId
                ) {
                    $customer->setData('default_billing', $address->getId());
                }

                if (($address->getIsPrimaryShipping() || $address->getIsDefaultShipping())
                    && $address->getId() != $defaultShippingId
                ) {
                    $customer->setData('default_shipping', $address->getId());
                }
            }
        }

        if ($customer->dataHasChangedFor('default_billing')) {
            $this->saveAttribute($customer, 'default_billing');
        }

        if ($customer->dataHasChangedFor('default_shipping')) {
            $this->saveAttribute($customer, 'default_shipping');
        }

        return $this;
    }

    /**
     * Retrieve select object for loading base entity row
     *
     * @param  Mage_Customer_Model_Customer $object
     * @param  mixed                        $rowId
     * @return Zend_Db_Select
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _getLoadRowSelect($object, $rowId)
    {
        $select = parent::_getLoadRowSelect($object, $rowId);
        if ($object->getWebsiteId() && $object->getSharingConfig()->isWebsiteScope()) {
            $select->where('website_id =?', (int) $object->getWebsiteId());
        }

        return $select;
    }

    /**
     * Load customer by email
     *
     * @param  string              $email
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function loadByEmail(Mage_Customer_Model_Customer $customer, $email)
    {
        $adapter = $this->_getReadAdapter();
        $bind    = ['customer_email' => $email];
        $select  = $adapter->select()
            ->from($this->getEntityTable(), [$this->getEntityIdField()])
            ->where('email = :customer_email');

        if ($customer->getSharingConfig()->isWebsiteScope()) {
            if (!$customer->hasData('website_id')) {
                Mage::throwException(
                    Mage::helper('customer')->__('Customer website ID must be specified when using the website scope'),
                );
            }

            $bind['website_id'] = (int) $customer->getWebsiteId();
            $select->where('website_id = :website_id');
        }

        $customerId = $adapter->fetchOne($select, $bind);
        if ($customerId) {
            $this->load($customer, $customerId);
        } else {
            $customer->setData([]);
        }

        return $this;
    }

    /**
     * Change customer password
     *
     * @param  string    $newPassword
     * @return $this
     * @throws Exception
     */
    public function changePassword(Mage_Customer_Model_Customer $customer, $newPassword)
    {
        $customer->setPassword($newPassword)->setPasswordCreatedAt(Mage::helper('core/clock')->getTimestamp());
        $this->saveAttribute($customer, 'password_hash');
        $this->saveAttribute($customer, 'password_created_at');
        return $this;
    }

    /**
     * Check whether there are email duplicates of customers in global scope
     *
     * @return bool
     */
    public function findEmailDuplicates()
    {
        $adapter = $this->_getReadAdapter();
        $select  = $adapter->select()
            ->from($this->getTable('customer/entity'), ['email', 'cnt' => 'COUNT(*)'])
            ->group('email')
            ->order('cnt DESC')
            ->limit(1);
        $lookup = $adapter->fetchRow($select);
        if (empty($lookup)) {
            return false;
        }

        return $lookup['cnt'] > 1;
    }

    /**
     * Check customer by id
     *
     * @param  int  $customerId
     * @return bool
     */
    public function checkCustomerId($customerId)
    {
        $adapter = $this->_getReadAdapter();
        $bind    = ['entity_id' => (int) $customerId];
        $select  = $adapter->select()
            ->from($this->getTable('customer/entity'), 'entity_id')
            ->where('entity_id = :entity_id')
            ->limit(1);

        $result = $adapter->fetchOne($select, $bind);
        return (bool) $result;
    }

    /**
     * Get customer website id
     *
     * @param  int    $customerId
     * @return string
     */
    public function getWebsiteId($customerId)
    {
        $adapter = $this->_getReadAdapter();
        $bind    = ['entity_id' => (int) $customerId];
        $select  = $adapter->select()
            ->from($this->getTable('customer/entity'), 'website_id')
            ->where('entity_id = :entity_id');

        return $adapter->fetchOne($select, $bind);
    }

    /**
     * Custom setter of increment ID if its needed
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function setNewIncrementId(Varien_Object $object)
    {
        if (Mage::getStoreConfig(Mage_Customer_Model_Customer::XML_PATH_GENERATE_HUMAN_FRIENDLY_ID)) {
            parent::setNewIncrementId($object);
        }

        return $this;
    }

    /**
     * Change reset password link token
     *
     * Stores the hash of a new reset password link token and its creation time. The customer's rp_token is
     * the hash as well; the token itself is never stored.
     *
     * @param  string    $newResetPasswordLinkToken
     * @return $this
     * @throws Exception
     */
    public function changeResetPasswordLinkToken(Mage_Customer_Model_Customer $customer, $newResetPasswordLinkToken)
    {
        if (is_string($newResetPasswordLinkToken) && $newResetPasswordLinkToken !== '') {
            /** @var Mage_Customer_Helper_Data $helper */
            $helper = Mage::helper('customer');
            $customer->setRpToken($helper->hashResetPasswordLinkToken($newResetPasswordLinkToken));
            $currentDate = Varien_Date::now();
            $customer->setRpTokenCreatedAt($currentDate);
            $this->saveAttribute($customer, 'rp_token');
            $this->saveAttribute($customer, 'rp_token_created_at');
        }

        return $this;
    }

    /**
     * Change reset password link customer Id
     *
     * Stores new reset password link customer Id
     *
     * @param  string    $newResetPasswordLinkCustomerId
     * @return $this
     * @throws Exception
     */
    public function changeResetPasswordLinkCustomerId(
        Mage_Customer_Model_Customer $customer,
        $newResetPasswordLinkCustomerId
    ) {
        if (is_string($newResetPasswordLinkCustomerId) && $newResetPasswordLinkCustomerId !== '') {
            $customer->setRpCustomerId($newResetPasswordLinkCustomerId);
            $this->saveAttribute($customer, 'rp_customer_id');
        }

        return $this;
    }

    /**
     * Get password created at timestamp for a customer by id
     * If attribute password_created_at is empty, return created_at timestamp
     *
     * @param  int                 $customerId
     * @return false|int|string
     * @throws Mage_Core_Exception
     */
    public function getPasswordTimestamp($customerId)
    {
        $field = $this->_getReadAdapter()->getIfNullSql('t2.value', 't0.created_at');
        $select = $this->_getReadAdapter()->select()
            ->from(['t0' => $this->getEntityTable()], ['password_created_at' => $field])
            ->joinLeft(
                ['t1' => $this->getTable('eav/attribute')],
                't0.entity_type_id = t1.entity_type_id',
                [],
            )
            ->joinLeft(
                ['t2' => $this->getTable(['customer/entity', 'int'])],
                't1.attribute_id = t2.attribute_id AND t2.entity_id = t0.entity_id',
                [],
            )
            ->where('t0.entity_id = ?', $customerId)
            ->where('t1.attribute_code = ?', 'password_created_at');

        $value = $this->_getReadAdapter()->fetchOne($select);
        if ($value && !is_numeric($value)) { // Convert created_at string to unix timestamp
            return Varien_Date::toTimestamp($value);
        }

        return $value;
    }

    /**
     * Get email by customer ID.
     *
     * @param  int                 $customerId
     * @return false|string
     * @throws Mage_Core_Exception
     */
    public function getEmail($customerId)
    {
        $select = $this->_getReadAdapter()->select()
            ->from($this->getEntityTable(), 'email')
            ->where('entity_id = ?', $customerId);

        return $this->_getReadAdapter()->fetchOne($select);
    }
}
