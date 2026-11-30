<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

declare(strict_types=1);

use PaypalServerSdkLib\Models\Builders\MoneyBuilder;
use PaypalServerSdkLib\Models\Builders\ItemBuilder;
use PaypalServerSdkLib\Models\ItemCategory;

class Mage_Paypal_Model_Cart
{
    public const TOTAL_SUBTOTAL = 'subtotal';

    public const TOTAL_DISCOUNT = 'discount';

    public const TOTAL_TAX = 'tax';

    public const TOTAL_SHIPPING = 'shipping';

    public const TOTAL_HANDLING = 'handling';

    private const ITEM_TEXT_MAX_LENGTH = 127;

    protected null|Mage_Sales_Model_Order|Mage_Sales_Model_Quote $_quote = null;

    /**
     * @var array<string, object>
     */
    protected array $_totals = [];

    /**
     * @var array<int, object>
     */
    protected array $_items = [];

    protected ?string $_currency = null;

    /**
     * Initializes the cart model with a sales entity (order or quote).
     *
     * @throws Mage_Paypal_Model_Exception
     */
    public function __construct(array $params = [])
    {
        $salesEntity = array_shift($params);
        if (
            $salesEntity instanceof Mage_Sales_Model_Order
            || $salesEntity instanceof Mage_Sales_Model_Quote
        ) {
            $this->_quote = $salesEntity;
        } else {
            throw new Mage_Paypal_Model_Exception(
                Mage::helper('paypal')->__('Invalid sales entity provided.'),
            );
        }

        $this->_validateCurrency();
    }

    /**
     * Validates that the quote's currency is supported by PayPal.
     */
    protected function _validateCurrency(): self
    {
        $allowedCurrencies = Mage::getModel('paypal/config')->getAllowedCurrencyCodes();
        $currentCurrency = $this->_quote->getOrderCurrencyCode()
            ?: $this->_quote->getQuoteCurrencyCode();

        if (!in_array($currentCurrency, $allowedCurrencies)) {
            throw new Mage_Paypal_Model_Exception(
                Mage::helper('paypal')->__('Selected currency code (%s) is not supported by PayPal', $currentCurrency),
            );
        }

        $this->_currency = $currentCurrency;
        return $this;
    }

    /**
     * Retrieves all prepared items for the PayPal request. Items are prepared if not already.
     */
    public function getAllItems(): array
    {
        if ($this->_items === []) {
            $this->_prepareItems();
        }

        return $this->_items;
    }

    /**
     * Retrieves all prepared totals (subtotal, tax, shipping, discount). Totals are prepared if not already.
     */
    public function getAmounts(): array
    {
        if ($this->_totals === []) {
            $this->_prepareTotals();
        }

        return $this->_totals;
    }

    /**
     * Prepares the line items from the quote for the PayPal API request.
     */
    protected function _prepareItems(): self
    {
        $helper = Mage::helper('paypal');
        $decimals = $helper->getCurrencyDecimals((string) $this->_currency);
        foreach ($this->_quote->getAllVisibleItems() as $item) {
            $qty = (float) $item->getQty();
            $rowTotal = round((float) $item->getRowTotal(), $decimals);
            $unitPrice = round($rowTotal / $qty, $decimals);
            $name = (string) $item->getName();

            // PayPal takes only a whole quantity and requires unit amount x quantity to add up to item_total,
            // so a row that cannot be split into equal units goes as one unit of its row total
            if ($qty !== floor($qty) || round($unitPrice * $qty, $decimals) !== $rowTotal) {
                $suffix = ' x' . rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.');
                $name = mb_substr($name, 0, self::ITEM_TEXT_MAX_LENGTH - mb_strlen($suffix)) . $suffix;
                $unitPrice = $rowTotal;
                $qty = 1.0;
            }

            $itemBuilder = ItemBuilder::init(
                mb_substr($name, 0, self::ITEM_TEXT_MAX_LENGTH),
                MoneyBuilder::init($this->_currency, $helper->formatPrice($unitPrice, $this->_currency))->build(),
                (string) (int) $qty,
            )
                ->sku(mb_substr((string) $item->getSku(), 0, self::ITEM_TEXT_MAX_LENGTH))
                ->category($item->getIsVirtual() ? ItemCategory::DIGITAL_GOODS : ItemCategory::PHYSICAL_GOODS);

            $description = (string) $item->getDescription();
            if ($description !== '') {
                $itemBuilder->description(mb_substr($description, 0, self::ITEM_TEXT_MAX_LENGTH));
            }

            $this->_items[] = $itemBuilder->build();
        }

        return $this;
    }

    /**
     * Prepares the cart totals from the quote for the PayPal API request.
     */
    protected function _prepareTotals(): self
    {
        $quote = $this->_quote;
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            throw new Mage_Paypal_Model_Exception(Mage::helper('paypal')->__('Invalid sales entity provided.'));
        }

        $quote->collectTotals()->save();
        // A virtual quote keeps its totals on the billing address
        $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
        $totalDiscount = abs((float) ($address->getDiscountAmount() ?? 0));
        $helper = Mage::helper('paypal');
        $this->_totals = [
            self::TOTAL_SUBTOTAL => MoneyBuilder::init(
                $this->_currency,
                $helper->formatPrice((float) $quote->getSubtotal(), $this->_currency),
            )->build(),
            self::TOTAL_TAX => MoneyBuilder::init(
                $this->_currency,
                $helper->formatPrice((float) ($address->getTaxAmount() ?? 0), $this->_currency),
            )->build(),
            self::TOTAL_SHIPPING => MoneyBuilder::init(
                $this->_currency,
                $helper->formatPrice((float) ($address->getShippingAmount() ?? 0), $this->_currency),
            )->build(),
            self::TOTAL_DISCOUNT => MoneyBuilder::init(
                $this->_currency,
                $helper->formatPrice($totalDiscount, $this->_currency),
            )->build(),
        ];

        return $this;
    }

    /**
     * Get the sales entity (quote or order) object associated with this cart.
     */
    public function getQuote(): Mage_Sales_Model_Order|Mage_Sales_Model_Quote
    {
        return $this->_quote;
    }
}
