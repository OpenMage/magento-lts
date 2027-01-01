<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Shipping
 */
/**
 * Class Mage_Shipping_Model_Info
 *
 * @package    Mage_Shipping
 *
 * @method $this  setProtectCode(string $value)
 */
class Mage_Shipping_Model_Info extends Varien_Object
{
    /**
     * Tracking info
     *
     * @var array
     */
    protected $_trackingInfo = [];

    /**
     * Generating tracking info
     *
     * @param  string              $hash
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function loadByHash($hash)
    {
        /** @var Mage_Shipping_Helper_Data $helper */
        $helper = Mage::helper('shipping');
        $data = $helper->decodeTrackingHash($hash);
        if (!empty($data)) {
            $this->setData($data['key'], $data['id']);
            $this->setProtectCode($data['hash']);

            if ($this->getOrderId() > 0) {
                $this->getTrackingInfoByOrder();
            } elseif ($this->getShipId() > 0) {
                $this->getTrackingInfoByShip();
            } else {
                $this->getTrackingInfoByTrackId();
            }
        }

        return $this;
    }

    /**
     * Retrieve tracking info
     *
     * @return array
     */
    public function getTrackingInfo()
    {
        return $this->_trackingInfo;
    }

    /**
     * Instantiate order model
     *
     * @return false|Mage_Sales_Model_Order
     * @throws Mage_Core_Exception
     */
    protected function _initOrder()
    {
        $order = Mage::getModel('sales/order')->load($this->getOrderId());

        if (!$order->getId() || $this->getProtectCode() !== $order->getProtectCode()) {
            return false;
        }

        return $order;
    }

    /**
     * Instantiate ship model
     *
     * @return false|Mage_Sales_Model_Order_Shipment
     * @throws Mage_Core_Exception
     */
    protected function _initShipment()
    {
        /** @var Mage_Sales_Model_Order_Shipment $model */
        $model = Mage::getModel('sales/order_shipment');
        $ship = $model->load($this->getShipId());
        if (!$ship->getEntityId() || $this->getProtectCode() !== $ship->getProtectCode()) {
            return false;
        }

        return $ship;
    }

    /**
     * Retrieve all tracking by order id
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getTrackingInfoByOrder()
    {
        $shipTrack = [];
        $order = $this->_initOrder();
        if ($order) {
            $shipments = $order->getShipmentsCollection();
            /** @var Mage_Sales_Model_Order_Shipment $shipment */
            foreach ($shipments as $shipment) {
                $incrementId = $shipment->getIncrementId();
                $tracks = $shipment->getTracksCollection();

                $trackingInfos = [];
                foreach ($tracks as $track) {
                    $trackingInfos[] = $track->getNumberDetail();
                }

                $shipTrack[$incrementId] = $trackingInfos;
            }
        }

        $this->_trackingInfo = $shipTrack;
        return $this->_trackingInfo;
    }

    /**
     * Retrieve all tracking by ship id
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getTrackingInfoByShip()
    {
        $shipTrack = [];
        $shipment = $this->_initShipment();
        if ($shipment) {
            $incrementId = $shipment->getIncrementId();
            $tracks = $shipment->getTracksCollection();

            $trackingInfos = [];
            foreach ($tracks as $track) {
                $trackingInfos[] = $track->getNumberDetail();
            }

            $shipTrack[$incrementId] = $trackingInfos;
        }

        $this->_trackingInfo = $shipTrack;
        return $this->_trackingInfo;
    }

    /**
     * Retrieve tracking by tracking entity id
     *
     * @return array
     * @throws Mage_Core_Exception
     */
    public function getTrackingInfoByTrackId()
    {
        $track = Mage::getModel('sales/order_shipment_track')->load($this->getTrackId());
        if ($track->getId() && $this->getProtectCode() === $track->getProtectCode()) {
            $this->_trackingInfo = [[$track->getNumberDetail()]];
        }

        return $this->_trackingInfo;
    }
    /**
     * @return int|null
     */
    public function getOrderId()
    {
        return $this->getDataByKey('order_id');
    }
    /**
     * @return string|null
     */
    public function getProtectCode()
    {
        return $this->getDataByKey('protect_code');
    }
    /**
     * @return int|null
     */
    public function getShipId()
    {
        return $this->getDataByKey('ship_id');
    }
    /**
     * @return int|null
     */
    public function getTrackId()
    {
        return $this->getDataByKey('track_id');
    }
}
