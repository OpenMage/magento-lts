<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Type;

use Mage_Catalog_Model_Product;
use Mage_Checkout_Model_Type_Multishipping as Subject;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Address_Item;
use Mage_Sales_Model_Quote_Item;
use Mage_Sales_Model_Quote_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Model\Type\MultishippingTrait;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;

final class MultishippingTest extends OpenMageTest
{
    use MultishippingTrait;

    /**
     * Each order of a multishipping checkout holds one address, but the quote's items_qty counts every address
     */
    public function testPrepareOrderCountsTheQtyOfTheAddressItems(): void
    {
        $quote = $this->mockWithConstructor(
            Mage_Sales_Model_Quote::class,
            ['collectTotals', 'reserveOrderId', 'getBillingAddress', 'getPayment'],
        );
        $quote->method('collectTotals')->willReturnSelf();
        $quote->method('reserveOrderId')->willReturnSelf();
        $region = ['country_id' => 'US', 'region_id' => 12, 'region' => 'California'];
        $billingAddress = new Mage_Sales_Model_Quote_Address(['address_type' => 'billing'] + $region);
        $quote->method('getBillingAddress')->willReturn($billingAddress->setQuote($quote));
        $payment = new Mage_Sales_Model_Quote_Payment(['method' => 'checkmo']);
        $quote->method('getPayment')->willReturn($payment->setQuote($quote));
        $quote->setItemsQty(7)->setItemsCount(3);

        $address = $this->mockWithConstructor(Mage_Sales_Model_Quote_Address::class, ['getAllItems']);
        $address->addData(['address_type' => 'shipping', 'grand_total' => 30] + $region)->setQuote($quote);

        $configurable = $this->createAddressItem($address, 11, 'configurable', 2);
        $child = $this->createAddressItem($address, 12, 'simple', 2);
        $child->setParentItem($configurable);

        $simple = $this->createAddressItem($address, 13, 'simple', 1);
        $address->method('getAllItems')->willReturn([$configurable, $child, $simple]);

        // without its constructor, which starts the customer session
        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        $order = (new ReflectionMethod($subject, '_prepareOrder'))->invoke($subject, $address);

        self::assertCount(3, $order->getAllItems());
        self::assertSame(3.0, $order->getTotalQtyOrdered());
    }

    private function createAddressItem(
        Mage_Sales_Model_Quote_Address $address,
        int $quoteItemId,
        string $typeId,
        float $qty,
    ): Mage_Sales_Model_Quote_Address_Item {
        $product = new Mage_Catalog_Model_Product(['entity_id' => $quoteItemId, 'type_id' => $typeId]);
        $quoteItem = new Mage_Sales_Model_Quote_Item(['item_id' => $quoteItemId, 'product_type' => $typeId, 'qty' => $qty]);
        $quoteItem->setQuote($address->getQuote())->setProduct($product);

        $item = new Mage_Sales_Model_Quote_Address_Item(['address_item_id' => $quoteItemId + 100, 'quote_item_id' => $quoteItemId, 'qty' => $qty]);
        $item->setAddress($address)->setQuoteItem($quoteItem)->setProduct($product);

        return $item;
    }

    /**
     * A partial mock whose model constructor runs, so that it has its resource
     *
     * @template T of object
     * @param  class-string<T>        $className
     * @param  list<non-empty-string> $methods
     * @return MockObject&T
     */
    private function mockWithConstructor(string $className, array $methods): MockObject
    {
        return $this->getMockBuilder($className)->onlyMethods($methods)->getMock();
    }
}
