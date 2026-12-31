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
 * @method Mage_Sales_Model_Resource_Quote_Address_Item            _getResource()
 * @method Mage_Sales_Model_Resource_Quote_Address_Item_Collection getCollection()
 * @method Mage_Sales_Model_Resource_Quote_Address_Item            getResource()
 * @method Mage_Sales_Model_Resource_Quote_Address_Item_Collection getResourceCollection()
 * @method bool                                                    hasQty()
 * @method $this                                                   setAdditionalData(string $value)
 * @method $this                                                   setAppliedRuleIds(string $value)
 * @method $this                                                   setBaseCost(float $value)
 * @method $this                                                   setBaseDiscountAmount(float $value)
 * @method $this                                                   setBaseHiddenTaxAmount(float $value)
 * @method $this                                                   setBasePrice(float $value)
 * @method $this                                                   setBasePriceInclTax(float $value)
 * @method $this                                                   setBaseRowTotal(float $value)
 * @method $this                                                   setBaseRowTotalInclTax(float $value)
 * @method $this                                                   setBaseTaxAmount(float $value)
 * @method $this                                                   setCost(float $value)
 * @method $this                                                   setCustomerAddressId(int $value)
 * @method $this                                                   setDescription(string $value)
 * @method $this                                                   setDiscountAmount(float $value)
 * @method $this                                                   setDiscountPercent(float $value)
 * @method $this                                                   setFreeShipping(int $value)
 * @method $this                                                   setGiftMessageId(int $value)
 * @method $this                                                   setHiddenTaxAmount(float $value)
 * @method $this                                                   setImage(string $value)
 * @method $this                                                   setIsQtyDecimal(int $value)
 * @method $this                                                   setName(string $value)
 * @method $this                                                   setNoDiscount(int $value)
 * @method $this                                                   setParentItemId(int $value)
 * @method $this                                                   setParentProductId(int $value)
 * @method $this                                                   setPriceInclTax(float $value)
 * @method $this                                                   setProductId(int $value)
 * @method $this                                                   setProductType(string $value)
 * @method $this                                                   setQty(float $value)
 * @method $this                                                   setQuoteAddressId(int $value)
 * @method $this                                                   setQuoteItem(Mage_Sales_Model_Quote_Item $value)
 * @method $this                                                   setQuoteItemId(int $value)
 * @method $this                                                   setQuoteItemImported(bool $value)
 * @method $this                                                   setRowTotal(float $value)
 * @method $this                                                   setRowTotalInclTax(float $value)
 * @method $this                                                   setRowTotalWithDiscount(float $value)
 * @method $this                                                   setRowWeight(float $value)
 * @method $this                                                   setShippingAmount(float $value)
 * @method $this                                                   setSku(string $value)
 * @method $this                                                   setSuperProductId(int $value)
 * @method $this                                                   setTaxAmount(float $value)
 * @method $this                                                   setTaxPercent(float $value)
 * @method $this                                                   setWeight(float $value)
 */
class Mage_Sales_Model_Quote_Address_Item extends Mage_Sales_Model_Quote_Item_Abstract
{
    /**
     * Quote address model object
     *
     * @var Mage_Sales_Model_Quote_Address
     */
    protected $_address;

    protected $_quote;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('sales/quote_address_item');
    }

    /**
     * @return $this
     */
    #[Override]
    protected function _beforeSave()
    {
        parent::_beforeSave();
        if ($this->getAddress()) {
            $this->setQuoteAddressId($this->getAddress()->getId());
        }

        return $this;
    }

    /**
     * Declare address model
     *
     * @return $this
     */
    public function setAddress(Mage_Sales_Model_Quote_Address $address)
    {
        $this->_address = $address;
        $this->_quote   = $address->getQuote();
        return $this;
    }

    /**
     * Retrieve address model
     *
     * @return Mage_Sales_Model_Quote_Address
     */
    public function getAddress()
    {
        return $this->_address;
    }

    /**
     * Retrieve quote model instance
     *
     * @return Mage_Sales_Model_Quote
     */
    public function getQuote()
    {
        return $this->_quote;
    }

    /**
     * Import item to quote
     *
     * @return $this
     */
    public function importQuoteItem(Mage_Sales_Model_Quote_Item $quoteItem)
    {
        $this->_quote = $quoteItem->getQuote();
        $this->setQuoteItem($quoteItem)
            ->setQuoteItemId($quoteItem->getId())
            ->setProductId($quoteItem->getProductId())
            ->setProduct($quoteItem->getProduct())
            ->setSku($quoteItem->getSku())
            ->setName($quoteItem->getName())
            ->setDescription($quoteItem->getDescription())
            ->setWeight($quoteItem->getWeight())
            ->setPrice($quoteItem->getPrice())
            ->setIsQtyDecimal($quoteItem->getIsQtyDecimal())
            ->setCost($quoteItem->getCost());

        if (!$this->hasQty()) {
            $this->setQty($quoteItem->getQty());
        }

        $this->setQuoteItemImported(true);
        return $this;
    }

    /**
     * @param  string                                                              $code
     * @return null|Mage_Catalog_Model_Product_Configuration_Item_Option_Interface
     */
    public function getOptionByCode($code)
    {
        if ($this->getQuoteItem()) {
            return $this->getQuoteItem()->getOptionByCode($code);
        }

        return null;
    }
    /**
     * @return null|string
     */
    public function getAdditionalData()
    {
        return $this->getDataByKey('additional_data');
    }
    /**
     * @return null|(null | string)
     */
    public function getAppliedRuleIds()
    {
        return $this->getDataByKey('applied_rule_ids');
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
    public function getBaseDiscountTaxCompensation()
    {
        return $this->getDataByKey('base_discount_tax_compensation');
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
     * @return null|int
     */
    public function getCustomerAddressId()
    {
        return $this->getDataByKey('customer_address_id');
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
    public function getDiscountPercent()
    {
        return $this->getDataByKey('discount_percent');
    }
    /**
     * @return null|int
     */
    public function getFreeShipping()
    {
        return $this->getDataByKey('free_shipping');
    }
    /**
     * @return null|int
     */
    public function getGiftMessageId()
    {
        return $this->getDataByKey('gift_message_id');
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
    public function getImage()
    {
        return $this->getDataByKey('image');
    }
    /**
     * @return null|int
     */
    public function getIsQtyDecimal()
    {
        return $this->getDataByKey('is_qty_decimal');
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
    public function getNoDiscount()
    {
        return $this->getDataByKey('no_discount');
    }
    /**
     * @return null|int
     */
    public function getParentItemId()
    {
        return $this->getDataByKey('parent_item_id');
    }
    /**
     * @return null|int
     */
    public function getParentProductId()
    {
        return $this->getDataByKey('parent_product_id');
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
     * @return null|int
     */
    public function getQuoteAddressId()
    {
        return $this->getDataByKey('quote_address_id');
    }
    /**
     * @return null|Mage_Sales_Model_Quote_Item
     */
    public function getQuoteItem()
    {
        return $this->getDataByKey('quote_item');
    }
    /**
     * @return null|int
     */
    public function getQuoteItemId()
    {
        return $this->getDataByKey('quote_item_id');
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
     * @return null|float
     */
    public function getRowTotalWithDiscount()
    {
        return $this->getDataByKey('row_total_with_discount');
    }
    /**
     * @return null|float
     */
    public function getRowWeight()
    {
        return $this->getDataByKey('row_weight');
    }
    /**
     * @return null|string
     */
    public function getSku()
    {
        return $this->getDataByKey('sku');
    }
    /**
     * @return null|int
     */
    public function getSuperProductId()
    {
        return $this->getDataByKey('super_product_id');
    }
    /**
     * @return null|float
     */
    public function getTaxPercent()
    {
        return $this->getDataByKey('tax_percent');
    }
    /**
     * @return null|float
     */
    public function getWeight()
    {
        return $this->getDataByKey('weight');
    }
}
