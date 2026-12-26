<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

/**
 * Invoice view  comments form
 *
 * @package    Mage_Sales
 */
class Mage_Sales_Block_Order_Info extends Mage_Core_Block_Template
{
    protected $_links = [];

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _construct()
    {
        parent::_construct();
        $this->setTemplate('sales/order/info.phtml');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _prepareLayout()
    {
        /** @var Mage_Page_Block_Html_Head $headBlock */
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock) {
            $headBlock->setTitle($this->__('Order # %s', $this->getOrder()->getRealOrderId()));
        }

        /** @var Mage_Payment_Helper_Data $helper */
        $helper = $this->helper('payment');
        $this->setChild(
            'payment_info',
            $helper->getInfoBlock($this->getOrder()->getPayment()),
        );

        return parent::_prepareLayout();
    }

    /**
     * @return string
     */
    public function getPaymentInfoHtml()
    {
        return $this->getChildHtml('payment_info');
    }

    /**
     * Retrieve current order model instance
     *
     * @return Mage_Sales_Model_Order
     */
    public function getOrder()
    {
        return Mage::registry('current_order');
    }

    /**
     * @param  string $name
     * @param  string $path
     * @param  string $label
     * @return $this
     */
    public function addLink($name, $path, $label)
    {
        $this->_links[$name] = new Varien_Object([
            'name' => $name,
            'label' => $label,
            'url' => empty($path) ? '' : Mage::getUrl($path, ['order_id' => $this->getOrder()->getId()]),
        ]);
        return $this;
    }

    /**
     * Remove a link
     *
     * @param  string $name of the link
     * @return $this
     */
    public function removeLink($name)
    {
        if (isset($this->_links[$name])) {
            unset($this->_links[$name]);
        }

        return $this;
    }

    /**
     * @return array
     */
    public function getLinks()
    {
        $this->checkLinks();
        return $this->_links;
    }

    private function checkLinks(): void
    {
        $order = $this->getOrder();
        if (!$order->hasInvoices()) {
            unset($this->_links['invoice']);
        }

        if (!$order->hasShipments()) {
            unset($this->_links['shipment']);
        }

        if (!$order->hasCreditmemos()) {
            unset($this->_links['creditmemo']);
        }
    }

    /**
     * Get url for reorder action
     *
     * @param  Mage_Sales_Model_Order $order
     * @return string
     */
    #[Deprecated(message: 'after 1.6.0.0, logic moved to new block')]
    public function getReorderUrl($order)
    {
        $params = [
            'order_id' => $order->getId(),
            Mage_Core_Model_Url::FORM_KEY => $this->getFormKey(),
        ];
        if (!Mage::getSingleton('customer/session')->isLoggedIn()) {
            return $this->getUrl('sales/guest/reorder', $params);
        }

        return $this->getUrl('sales/order/reorder', $params);
    }

    /**
     * Get url for printing order
     *
     * @param  Mage_Sales_Model_Order $order
     * @return string
     */
    #[Deprecated(message: 'after 1.6.0.0, logic moved to new block')]
    public function getPrintUrl($order)
    {
        if (!Mage::getSingleton('customer/session')->isLoggedIn()) {
            return $this->getUrl('sales/guest/print', ['order_id' => $order->getId()]);
        }

        return $this->getUrl('sales/order/print', ['order_id' => $order->getId()]);
    }
}
