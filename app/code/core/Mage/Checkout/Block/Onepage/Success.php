<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Checkout
 */
/**
 * One page checkout success page
 *
 * @package    Mage_Checkout
 *
 * @method $this                  setCanViewProfiles(bool $value)
 * @method $this                  setRecurringProfiles(Mage_Sales_Model_Recurring_Profile[] $value)
 */
class Mage_Checkout_Block_Onepage_Success extends Mage_Core_Block_Template
{
    /**
     * Check order print availability
     *
     * @return bool
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_4_0_1)]
    public function canPrint()
    {
        return $this->_getData('can_view_order');
    }

    /**
     * Get url for view order details
     *
     * @return string
     */
    public function getViewOrderUrl()
    {
        return $this->_getData('view_order_id');
    }

    /**
     * See if the order has state, visible on frontend
     *
     * @return bool
     */
    public function isOrderVisible()
    {
        return (bool) $this->_getData('is_order_visible');
    }

    /**
     * Getter for recurring profile view page
     *
     * @return string
     */
    public function getProfileUrl(Varien_Object $profile)
    {
        return $this->getUrl('sales/recurring_profile/view', ['profile' => $profile->getId()]);
    }

    /**
     * Initialize data and prepare it for output
     */
    #[Override]
    protected function _beforeToHtml()
    {
        $this->_prepareLastOrder();
        $this->_prepareLastBillingAgreement();
        $this->_prepareLastRecurringProfiles();
        return parent::_beforeToHtml();
    }

    /**
     * Get last order ID from session, fetch it and check whether it can be viewed, printed etc
     */
    protected function _prepareLastOrder()
    {
        $orderId = Mage::getSingleton('checkout/session')->getLastOrderId();
        if ($orderId) {
            $order = Mage::getModel('sales/order')->load($orderId);
            if ($order->getId()) {
                $isVisible = !in_array(
                    $order->getState(),
                    Mage::getSingleton('sales/order_config')->getInvisibleOnFrontStates(),
                );
                $this->addData([
                    'is_order_visible' => $isVisible,
                    'view_order_id' => $this->getUrl('sales/order/view/', ['order_id' => $orderId]),
                    'print_url' => $this->getUrl('sales/order/print', ['order_id' => $orderId]),
                    'can_print_order' => $isVisible,
                    'can_view_order'  => Mage::getSingleton('customer/session')->isLoggedIn() && $isVisible,
                    'order_id'  => $order->getIncrementId(),
                    'order' => $order,
                ]);
            }
        }
    }

    /**
     * Prepare billing agreement data from an identifier in the session
     */
    protected function _prepareLastBillingAgreement()
    {
        $agreementId = Mage::getSingleton('checkout/session')->getLastBillingAgreementId();
        $customerId = Mage::getSingleton('customer/session')->getCustomerId();
        if ($agreementId && $customerId) {
            $agreement = Mage::getModel('sales/billing_agreement')->load($agreementId);
            if ($agreement->getId() && $customerId == $agreement->getCustomerId()) {
                $this->addData([
                    'agreement_ref_id' => $agreement->getReferenceId(),
                    'agreement_url' => $this->getUrl(
                        'sales/billing_agreement/view',
                        ['agreement' => $agreementId],
                    ),
                    'agreement' => $agreement,
                ]);
            }
        }
    }

    /**
     * Prepare recurring payment profiles from the session
     */
    protected function _prepareLastRecurringProfiles()
    {
        $profileIds = Mage::getSingleton('checkout/session')->getLastRecurringProfileIds();
        if ($profileIds && is_array($profileIds)) {
            $collection = Mage::getModel('sales/recurring_profile')->getCollection()
                ->addFieldToFilter('profile_id', ['in' => $profileIds])
            ;
            $profiles = [];
            foreach ($collection as $profile) {
                $profiles[] = $profile;
            }

            if ($profiles !== []) {
                $this->setRecurringProfiles($profiles);
                if (Mage::getSingleton('customer/session')->isLoggedIn()) {
                    $this->setCanViewProfiles(true);
                }
            }
        }
    }
    /**
     * @return bool|null
     */
    public function getCanPrintOrder()
    {
        return $this->getDataByKey('can_print_order');
    }
    /**
     * @return bool|null
     */
    public function getCanViewOrder()
    {
        return $this->getDataByKey('can_view_order');
    }
    /**
     * @return Mage_Sales_Model_Order|null
     */
    public function getOrder()
    {
        return $this->getDataByKey('order');
    }
    /**
     * @return string|null
     */
    public function getOrderId()
    {
        return $this->getDataByKey('order_id');
    }
    /**
     * @return string|null
     */
    public function getPrintUrl()
    {
        return $this->getDataByKey('print_url');
    }
}
