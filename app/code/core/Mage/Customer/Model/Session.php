<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Customer
 */

/**
 * Customer session model
 *
 * @package    Mage_Customer
 *
 * @method string getAddActionReferer()
 * @method array  getAddressFormData()
 * @method string getAfterAuthUrl()
 * @method string getBeforeAuthUrl()
 * @method string getBeforeUrl()
 * @method array  getBeforeWishlistRequest()
 * @method string getBeforeWishlistUrl()
 * @method array  getCustomerFormData()
 * @method string getDisplayOutOfStockProducts(string $value)
 * @method string getForgottenEmail()
 * @method bool   getNoReferer(bool $value)
 * @method string getUsername()
 * @method string getWishlistDisplayType()
 * @method int    getWishlistItemCount()
 * @method bool   hasDisplayOutOfStockProducts()
 * @method bool   hasWishlistItemCount()
 * @method $this  setAddActionReferer(string $value)
 * @method $this  setAddressFormData(array $value)
 * @method $this  setBeforeUrl(string $value)
 * @method $this  setBeforeWishlistRequest(array $value)
 * @method $this  setBeforeWishlistUrl(string $value)
 * @method $this  setCustomerFormData(array $value)
 * @method $this  setDisplayOutOfStockProducts()
 * @method $this  setForgottenEmail(string $value)
 * @method $this  setNoReferer(bool $value)
 * @method $this  setUsername(string $value)
 * @method $this  setWishlistDisplayType(string $value)
 * @method $this  setWishlistItemCount(int $value)
 * @method $this  unsBeforeWishlistRequest()
 * @method $this  unsForgottenEmail()
 * @method $this  unsNoReferer(bool $value)
 */
class Mage_Customer_Model_Session extends Mage_Core_Model_Session_Abstract
{
    /**
     * Customer object
     *
     * @var Mage_Customer_Model_Customer
     */
    protected $_customer;

    /**
     * Flag with customer id validations result
     *
     * @var bool
     */
    protected $_isCustomerIdChecked = null;

    /**
     * Persistent customer group id
     *
     * @var null|int
     */
    protected $_persistentCustomerGroupId = null;

    /**
     * Retrieve customer sharing configuration model
     *
     * @return Mage_Customer_Model_Config_Share
     */
    public function getCustomerConfigShare()
    {
        return Mage::getSingleton('customer/config_share');
    }

    public function __construct()
    {
        $namespace = 'customer';
        if ($this->getCustomerConfigShare()->isWebsiteScope()) {
            $namespace .= '_' . (Mage::app()->getStore()->getWebsite()->getCode());
        }

        $this->init($namespace);
        Mage::dispatchEvent('customer_session_init', ['customer_session' => $this]);
    }

    /**
     * Set customer object and setting customer id in session
     *
     * @return Mage_Customer_Model_Session
     */
    public function setCustomer(Mage_Customer_Model_Customer $customer)
    {
        // check if customer is not confirmed
        if ($customer->isConfirmationRequired() && $customer->getConfirmation()) {
            return $this->_logout();
        }

        $this->_customer = $customer;
        $this->setId($customer->getId());
        // save customer as confirmed, if it is not
        if ((!$customer->isConfirmationRequired()) && $customer->getConfirmation()) {
            $customer->setConfirmation(null)->save();
            $customer->setIsJustConfirmed(true);
        }

        return $this;
    }

    /**
     * Retrieve customer model object
     *
     * @return Mage_Customer_Model_Customer
     */
    public function getCustomer()
    {
        if ($this->_customer instanceof Mage_Customer_Model_Customer) {
            return $this->_customer;
        }

        $customer = Mage::getModel('customer/customer')
            ->setWebsiteId(Mage::app()->getStore()->getWebsiteId());
        if ($this->getId()) {
            $customer->load($this->getId());
        }

        $this->setCustomer($customer);
        return $this->_customer;
    }

    /**
     * Set customer id
     *
     * @param  null|int $id
     * @return $this
     */
    public function setCustomerId($id)
    {
        $this->setData('customer_id', $id);
        return $this;
    }

    /**
     * Retrieve customer id from current session
     *
     * @return null|int
     */
    public function getCustomerId()
    {
        if ($this->getDataByKey('customer_id')) {
            return $this->getDataByKey('customer_id');
        }

        return ($this->isLoggedIn()) ? $this->getId() : null;
    }

    /**
     * Retrieve the id of the customer who is logged in, or null
     *
     * Unlike getCustomerId(), this is never the customer id that a persistent shopping cart sets for a visitor
     * who is not logged in, so it is the one to use for anything a customer does or sees as themselves.
     */
    public function getLoggedInCustomerId(): ?int
    {
        return $this->isLoggedIn() ? (int) $this->getId() : null;
    }

    /**
     * Set customer group id
     *
     * @param  null|int $id
     * @return $this
     */
    public function setCustomerGroupId($id)
    {
        $this->setData('customer_group_id', $id);
        return $this;
    }

    /**
     * Get customer group id
     * If customer is not logged in system, 'not logged in' group id will be returned
     *
     * @return int
     */
    public function getCustomerGroupId()
    {
        if ($this->getDataByKey('customer_group_id')) {
            return $this->getDataByKey('customer_group_id');
        }

        if ($this->isLoggedIn() && $this->getCustomer()) {
            return $this->getCustomer()->getGroupId();
        }

        return Mage_Customer_Model_Group::NOT_LOGGED_IN_ID;
    }

    /**
     * Checking customer login status
     *
     * @return bool
     */
    public function isLoggedIn()
    {
        return (bool) $this->getId() && (bool) $this->checkCustomerId($this->getId());
    }

    /**
     * Check exists customer (light check)
     *
     * @param  int  $customerId
     * @return bool
     */
    public function checkCustomerId($customerId)
    {
        if ($this->_isCustomerIdChecked === null) {
            $this->_isCustomerIdChecked = Mage::getResourceSingleton('customer/customer')->checkCustomerId($customerId);
        }

        return $this->_isCustomerIdChecked;
    }

    /**
     * Customer authorization
     *
     * @param  string $username
     * @param  string $password
     * @return bool
     */
    public function login($username, $password)
    {
        $username = new Mage_Core_Model_Security_Obfuscated($username);
        $password = new Mage_Core_Model_Security_Obfuscated($password);

        /** @var Mage_Customer_Model_Customer $customer */
        $customer = Mage::getModel('customer/customer')
            ->setWebsiteId(Mage::app()->getStore()->getWebsiteId());

        if ($customer->authenticate($username, $password)) {
            $this->setCustomerAsLoggedIn($customer);
            return true;
        }

        return false;
    }

    /**
     * @param  Mage_Customer_Model_Customer $customer
     * @return $this
     */
    public function setCustomerAsLoggedIn($customer)
    {
        $this->setCustomer($customer);
        $this->renewSession();
        Mage::getSingleton('core/session')->renewFormKey();
        Mage::dispatchEvent('customer_login', ['customer' => $customer]);
        return $this;
    }

    /**
     * Authorization customer by identifier
     *
     * @param  int  $customerId
     * @return bool
     */
    public function loginById($customerId)
    {
        $customer = Mage::getModel('customer/customer')->load($customerId);
        if ($customer->getId()) {
            $this->setCustomerAsLoggedIn($customer);
            return true;
        }

        return false;
    }

    /**
     * Logout customer
     *
     * @return $this
     */
    public function logout()
    {
        if ($this->isLoggedIn()) {
            Mage::dispatchEvent('customer_logout', ['customer' => $this->getCustomer()]);
            $this->_logout();
        }

        return $this;
    }

    /**
     * Authenticate controller action by login customer
     *
     * @param  string $loginUrl
     * @return bool
     */
    public function authenticate(Mage_Core_Controller_Varien_Action $action, $loginUrl = null)
    {
        if ($this->isLoggedIn()) {
            return true;
        }

        $this->setBeforeAuthUrl(Mage::getUrl('*/*/*', ['_current' => true]));
        if (isset($loginUrl)) {
            $action->getResponse()->setRedirect($loginUrl);
        } else {
            $action->setRedirectWithCookieCheck(
                Mage_Customer_Helper_Data::ROUTE_ACCOUNT_LOGIN,
                Mage::helper('customer')->getLoginUrlParams(),
            );
        }

        return false;
    }

    /**
     * Set auth url
     *
     * @param  string $key
     * @param  string $url
     * @return $this
     */
    protected function _setAuthUrl($key, $url)
    {
        $url = Mage::helper('core/url')
            ->removeRequestParam($url, Mage::getSingleton('core/session')->getSessionIdQueryParam());
        // Add correct session ID to URL if needed
        $url = Mage::getModel('core/url')->getRebuiltUrl($url);
        return $this->setData($key, $url);
    }

    /**
     * Logout without dispatching event
     *
     * @return $this
     */
    protected function _logout()
    {
        $this->setId(null);
        $this->setCustomerGroupId(Mage_Customer_Model_Group::NOT_LOGGED_IN_ID);
        $this->getCookie()->delete($this->getSessionName());
        Mage::getSingleton('core/session')->renewFormKey();
        return $this;
    }

    /**
     * Set Before auth url
     *
     * @param  string $url
     * @return $this
     */
    public function setBeforeAuthUrl($url)
    {
        return $this->_setAuthUrl('before_auth_url', $url);
    }

    /**
     * Set After auth url
     *
     * @param  string $url
     * @return $this
     */
    public function setAfterAuthUrl($url)
    {
        return $this->_setAuthUrl('after_auth_url', $url);
    }

    /**
     * Reset core session hosts after resetting session ID
     *
     * @return $this
     */
    #[Override]
    public function renewSession()
    {
        parent::renewSession();
        Mage::getSingleton('core/session')->unsSessionHosts();

        return $this;
    }
}
