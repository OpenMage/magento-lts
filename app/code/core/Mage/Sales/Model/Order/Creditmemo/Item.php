<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */
/**
 * @package    Mage_Sales
 *
 * @method Mage_Sales_Model_Resource_Order_Creditmemo_Item            _getResource()
 * @method Mage_Sales_Model_Resource_Order_Creditmemo_Item_Collection getCollection()
 * @method Mage_Sales_Model_Resource_Order_Creditmemo_Item            getResource()
 * @method Mage_Sales_Model_Resource_Order_Creditmemo_Item_Collection getResourceCollection()
 * @method bool                                                       hasBackToStock()
 * @method bool                                                       hasCanReturnToStock()
 * @method $this                                                      setAdditionalData(string $value)
 * @method $this                                                      setBackToStock(bool $value)
 * @method $this                                                      setBaseCost(float $value)
 * @method $this                                                      setBaseDiscountAmount(float $value)
 * @method $this                                                      setBaseHiddenTaxAmount(float $value)
 * @method $this                                                      setBasePrice(float $value)
 * @method $this                                                      setBasePriceInclTax(float $value)
 * @method $this                                                      setBaseRowTotal(float $value)
 * @method $this                                                      setBaseRowTotalInclTax(float $value)
 * @method $this                                                      setBaseTaxAmount(float $value)
 * @method $this                                                      setBaseWeeeTaxAppliedAmount(float $value)
 * @method $this                                                      setBaseWeeeTaxAppliedRowAmount(float $value)
 * @method $this                                                      setBaseWeeeTaxDisposition(float $value)
 * @method $this                                                      setBaseWeeeTaxRowDisposition(float $value)
 * @method $this                                                      setCanReturnToStock(bool $value)
 * @method $this                                                      setDescription(string $value)
 * @method $this                                                      setDiscountAmount(float $value)
 * @method $this                                                      setHiddenTaxAmount(float $value)
 * @method $this                                                      setName(string $value)
 * @method $this                                                      setOrderItemId(int $value)
 * @method $this                                                      setParentId(int $value)
 * @method $this                                                      setPrice(float $value)
 * @method $this                                                      setPriceInclTax(float $value)
 * @method $this                                                      setProductId(int $value)
 * @method $this                                                      setRowTotal(float $value)
 * @method $this                                                      setRowTotalInclTax(float $value)
 * @method $this                                                      setSku(string $value)
 * @method $this                                                      setStoreId(int $value)
 * @method $this                                                      setTaxAmount(float $value)
 * @method $this                                                      setWeeeTaxApplied(string $value)
 * @method $this                                                      setWeeeTaxAppliedAmount(float $value)
 * @method $this                                                      setWeeeTaxAppliedRowAmount(float $value)
 * @method $this                                                      setWeeeTaxDisposition(float $value)
 * @method $this                                                      setWeeeTaxRowDisposition(float $value)
 */
class Mage_Sales_Model_Order_Creditmemo_Item extends Mage_Core_Model_Abstract
{
    protected $_eventPrefix = 'sales_creditmemo_item';

    protected $_eventObject = 'creditmemo_item';

    protected $_creditmemo = null;

    protected $_orderItem = null;

    protected function _construct()
    {
        $this->_init('sales/order_creditmemo_item');
    }

    /**
     * Declare creditmemo instance
     *
     * @return $this
     */
    public function setCreditmemo(Mage_Sales_Model_Order_Creditmemo $creditmemo)
    {
        $this->_creditmemo = $creditmemo;
        return $this;
    }

    /**
     * Init mapping array of short fields to
     * its full names
     *
     * @return $this
     */
    protected function _initOldFieldsMap()
    {
        // pre 1.6 fields names, old => new
        $this->_oldFieldsMap = [
            'base_weee_tax_applied_row_amount' => 'base_weee_tax_applied_row_amnt',
        ];
        return $this;
    }

    /**
     * Retrieve creditmemo instance
     *
     * @return Mage_Sales_Model_Order_Creditmemo
     */
    public function getCreditmemo()
    {
        return $this->_creditmemo;
    }

    /**
     * Declare order item instance
     *
     * @return $this
     */
    public function setOrderItem(Mage_Sales_Model_Order_Item $item)
    {
        $this->_orderItem = $item;
        if ($this->getOrderItemId() != $item->getId()) {
            $this->setOrderItemId($item->getId());
        }

        return $this;
    }

    /**
     * Retrieve order item instance
     *
     * @return Mage_Sales_Model_Order_Item
     */
    public function getOrderItem()
    {
        if (is_null($this->_orderItem)) {
            if ($this->getCreditmemo()) {
                $this->_orderItem = $this->getCreditmemo()->getOrder()->getItemById($this->getOrderItemId());
            } else {
                $this->_orderItem = Mage::getModel('sales/order_item')
                    ->load($this->getOrderItemId());
            }
        }

        return $this->_orderItem;
    }

    /**
     * Declare qty
     *
     * @param  float $qty
     * @return $this
     */
    public function setQty($qty)
    {
        $qty = $this->getOrderItem()->getIsQtyDecimal() ? (float) $qty : (int) $qty;
        $qty = $qty > 0 ? $qty : 0;
        /**
         * Check qty availability
         */
        if ($qty <= $this->getOrderItem()->getQtyToRefund() || $this->getOrderItem()->isDummy()) {
            $this->setData('qty', $qty);
        } else {
            Mage::throwException(
                Mage::helper('sales')->__('Invalid qty to refund item "%s"', $this->getName()),
            );
        }

        return $this;
    }

    /**
     * Applying qty to order item
     *
     * @return $this
     */
    public function register()
    {
        $orderItem = $this->getOrderItem();

        $orderItem->setQtyRefunded($orderItem->getQtyRefunded() + $this->getQty());
        $orderItem->setTaxRefunded($orderItem->getTaxRefunded() + $this->getTaxAmount());
        $orderItem->setBaseTaxRefunded($orderItem->getBaseTaxRefunded() + $this->getBaseTaxAmount());
        $orderItem->setHiddenTaxRefunded($orderItem->getHiddenTaxRefunded() + $this->getHiddenTaxAmount());
        $orderItem->setBaseHiddenTaxRefunded($orderItem->getBaseHiddenTaxRefunded() + $this->getBaseHiddenTaxAmount());
        $orderItem->setAmountRefunded($orderItem->getAmountRefunded() + $this->getRowTotal());
        $orderItem->setBaseAmountRefunded($orderItem->getBaseAmountRefunded() + $this->getBaseRowTotal());
        $orderItem->setDiscountRefunded($orderItem->getDiscountRefunded() + $this->getDiscountAmount());
        $orderItem->setBaseDiscountRefunded($orderItem->getBaseDiscountRefunded() + $this->getBaseDiscountAmount());

        return $this;
    }

    /**
     * @return $this
     */
    public function cancel()
    {
        $this->getOrderItem()->setQtyRefunded(
            $this->getOrderItem()->getQtyRefunded() - $this->getQty(),
        );
        $this->getOrderItem()->setTaxRefunded(
            $this->getOrderItem()->getTaxRefunded()
                - $this->getOrderItem()->getBaseTaxAmount() * $this->getQty() / $this->getOrderItem()->getQtyOrdered(),
        );
        $this->getOrderItem()->setHiddenTaxRefunded(
            $this->getOrderItem()->getHiddenTaxRefunded()
                - $this->getOrderItem()->getHiddenTaxAmount() * $this->getQty() / $this->getOrderItem()->getQtyOrdered(),
        );
        return $this;
    }

    /**
     * Invoice item row total calculation
     *
     * @return $this
     */
    public function calcRowTotal()
    {
        $creditmemo           = $this->getCreditmemo();
        $orderItem            = $this->getOrderItem();
        $orderItemQtyInvoiced = $orderItem->getQtyInvoiced();

        $rowTotal            = $orderItem->getRowInvoiced() - $orderItem->getAmountRefunded();
        $baseRowTotal        = $orderItem->getBaseRowInvoiced() - $orderItem->getBaseAmountRefunded();
        $rowTotalInclTax     = $orderItem->getRowTotalInclTax();
        $baseRowTotalInclTax = $orderItem->getBaseRowTotalInclTax();

        if (!$this->isLast()) {
            $availableQty = $orderItemQtyInvoiced - $orderItem->getQtyRefunded();
            $rowTotal     = $creditmemo->roundPrice($rowTotal / $availableQty * $this->getQty());
            $baseRowTotal = $creditmemo->roundPrice($baseRowTotal / $availableQty * $this->getQty(), 'base');
        }

        $this->setRowTotal($rowTotal);
        $this->setBaseRowTotal($baseRowTotal);

        if ($rowTotalInclTax && $baseRowTotalInclTax) {
            $orderItemQty = $orderItem->getQtyOrdered();
            $this->setRowTotalInclTax(
                $creditmemo->roundPrice($rowTotalInclTax / $orderItemQty * $this->getQty(), 'including'),
            );
            $this->setBaseRowTotalInclTax(
                $creditmemo->roundPrice($baseRowTotalInclTax / $orderItemQty * $this->getQty(), 'including_base'),
            );
        }

        return $this;
    }

    /**
     * Checking if the item is last
     *
     * @return bool
     */
    public function isLast()
    {
        $orderItem = $this->getOrderItem();
        return (string) (float) $this->getQty() === (string) (float) $orderItem->getQtyToRefund()
                && !$orderItem->getQtyToInvoice();
    }

    /**
     * Before object save
     *
     * @return $this
     */
    #[Override]
    protected function _beforeSave()
    {
        parent::_beforeSave();

        if (!$this->getParentId() && $this->getCreditmemo()) {
            $this->setParentId($this->getCreditmemo()->getId());
        }

        return $this;
    }
    /**
     * @return null|string
     */
    public function getAdditionalData()
    {
        return $this->getDataByKey('additional_data');
    }
    /**
     * @return null|bool
     */
    public function getBackToStock()
    {
        return $this->getDataByKey('back_to_stock');
    }
    /**
     * @return null|float
     */
    public function getBaseCost()
    {
        return $this->getDataByKey('base_cost');
    }
    /**
     * @return null|float
     */
    public function getBaseDiscountAmount()
    {
        return $this->getDataByKey('base_discount_amount');
    }
    /**
     * @return null|float
     */
    public function getBaseHiddenTaxAmount()
    {
        return $this->getDataByKey('base_hidden_tax_amount');
    }
    /**
     * @return null|float
     */
    public function getBasePrice()
    {
        return $this->getDataByKey('base_price');
    }
    /**
     * @return null|float
     */
    public function getBasePriceInclTax()
    {
        return $this->getDataByKey('base_price_incl_tax');
    }
    /**
     * @return null|float
     */
    public function getBaseRowTotal()
    {
        return $this->getDataByKey('base_row_total');
    }
    /**
     * @return null|float
     */
    public function getBaseRowTotalInclTax()
    {
        return $this->getDataByKey('base_row_total_incl_tax');
    }
    /**
     * @return null|float
     */
    public function getBaseTaxAmount()
    {
        return $this->getDataByKey('base_tax_amount');
    }
    /**
     * @return null|float
     */
    public function getBaseWeeeTaxAppliedAmount()
    {
        return $this->getDataByKey('base_weee_tax_applied_amount');
    }
    /**
     * @return null|float
     */
    public function getBaseWeeeTaxAppliedRowAmount()
    {
        return $this->getDataByKey('base_weee_tax_applied_row_amount');
    }
    /**
     * @return null|float
     */
    public function getBaseWeeeTaxDisposition()
    {
        return $this->getDataByKey('base_weee_tax_disposition');
    }
    /**
     * @return null|float
     */
    public function getBaseWeeeTaxRowDisposition()
    {
        return $this->getDataByKey('base_weee_tax_row_disposition');
    }
    /**
     * @return null|bool
     */
    public function getCanReturnToStock()
    {
        return $this->getDataByKey('can_return_to_stock');
    }
    /**
     * @return null|string
     */
    public function getDescription()
    {
        return $this->getDataByKey('description');
    }
    /**
     * @return null|float
     */
    public function getDiscountAmount()
    {
        return $this->getDataByKey('discount_amount');
    }
    /**
     * @return null|float
     */
    public function getHiddenTaxAmount()
    {
        return $this->getDataByKey('hidden_tax_amount');
    }
    /**
     * @return null|string
     */
    public function getName()
    {
        return $this->getDataByKey('name');
    }
    /**
     * @return null|int
     */
    public function getOrderItemId()
    {
        return $this->getDataByKey('order_item_id');
    }
    /**
     * @return null|int
     */
    public function getParentId()
    {
        return $this->getDataByKey('parent_id');
    }
    /**
     * @return null|float
     */
    public function getPrice()
    {
        return $this->getDataByKey('price');
    }
    /**
     * @return null|float
     */
    public function getPriceInclTax()
    {
        return $this->getDataByKey('price_incl_tax');
    }
    /**
     * @return null|int
     */
    public function getProductId()
    {
        return $this->getDataByKey('product_id');
    }
    /**
     * @return null|float
     */
    public function getQty()
    {
        return $this->getDataByKey('qty');
    }
    /**
     * @return null|float
     */
    public function getRowTotal()
    {
        return $this->getDataByKey('row_total');
    }
    /**
     * @return null|float
     */
    public function getRowTotalInclTax()
    {
        return $this->getDataByKey('row_total_incl_tax');
    }
    /**
     * @return null|string
     */
    public function getSku()
    {
        return $this->getDataByKey('sku');
    }
    /**
     * @return null|float
     */
    public function getTaxAmount()
    {
        return $this->getDataByKey('tax_amount');
    }
    /**
     * @return null|string
     */
    public function getWeeeTaxApplied()
    {
        return $this->getDataByKey('weee_tax_applied');
    }
    /**
     * @return null|float
     */
    public function getWeeeTaxAppliedAmount()
    {
        return $this->getDataByKey('weee_tax_applied_amount');
    }
    /**
     * @return null|float
     */
    public function getWeeeTaxAppliedRowAmount()
    {
        return $this->getDataByKey('weee_tax_applied_row_amount');
    }
    /**
     * @return null|float
     */
    public function getWeeeTaxDisposition()
    {
        return $this->getDataByKey('weee_tax_disposition');
    }
    /**
     * @return null|float
     */
    public function getWeeeTaxRowDisposition()
    {
        return $this->getDataByKey('weee_tax_row_disposition');
    }
}
