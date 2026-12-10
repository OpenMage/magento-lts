<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model;

use Mage;
use Mage_Paypal_Model_Cart as Subject;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\CartTrait;
use PaypalServerSdkLib\Models\Item;

final class CartTest extends OpenMageTest
{
    use CartTrait;

    /**
     * @param array<string, mixed>                                $itemData
     * @param array{name: string, quantity: string, unit: string} $expected
     *
     * @dataProvider provideItems
     * @group Model
     */
    public function testItemAddsUpToItsRow(string $currency, array $itemData, array $expected): void
    {
        $items = $this->prepareItems($currency, [$itemData]);

        self::assertCount(1, $items);
        self::assertSame($expected['name'], $items[0]->getName());
        self::assertSame($expected['quantity'], $items[0]->getQuantity());
        self::assertSame($expected['unit'], $items[0]->getUnitAmount()->getValue());
        self::assertNull($items[0]->getTax());
    }

    /**
     * @group Model
     */
    public function testVirtualQuoteTotalsComeFromTheBillingAddress(): void
    {
        $billing = Mage::getModel('sales/quote_address')->setTaxAmount(1.65)->setDiscountAmount(-2.0);
        $quote = $this->getMockBuilder(Mage_Sales_Model_Quote::class)
            ->onlyMethods(['collectTotals', 'save', 'isVirtual', 'getBillingAddress', 'getShippingAddress'])
            ->getMock();
        $quote->method('collectTotals')->willReturnSelf();
        $quote->method('isVirtual')->willReturn(true);
        $quote->method('getBillingAddress')->willReturn($billing);
        $quote->method('getShippingAddress')->willReturn(Mage::getModel('sales/quote_address'));
        $quote->setQuoteCurrencyCode('USD')->setSubtotal(20.0);

        $totals = (new Subject([$quote]))->getAmounts();

        self::assertSame('1.65', $totals[Subject::TOTAL_TAX]->getValue());
        self::assertSame('2.00', $totals[Subject::TOTAL_DISCOUNT]->getValue());
        self::assertSame('0.00', $totals[Subject::TOTAL_SHIPPING]->getValue());
    }

    /**
     * @group Model
     */
    public function testTextFieldsAreCutByCharacter(): void
    {
        $items = $this->prepareItems('USD', [[
            'name' => str_repeat('名', 130),
            'sku' => str_repeat('號', 130),
            'description' => str_repeat('說', 130),
            'qty' => 1.0,
            'row_total' => 5.0,
            'tax_amount' => 0.0,
        ]]);

        self::assertSame(str_repeat('名', 127), $items[0]->getName());
        self::assertSame(str_repeat('號', 127), $items[0]->getSku());
        self::assertSame(str_repeat('說', 127), $items[0]->getDescription());
    }

    /**
     * @param  list<array<string, mixed>> $itemsData
     * @return list<Item>
     */
    private function prepareItems(string $currency, array $itemsData): array
    {
        $quoteItems = [];
        foreach ($itemsData as $itemData) {
            $quoteItems[] = (new Mage_Sales_Model_Quote_Item())->setData($itemData);
        }

        $quote = $this->getMockBuilder(Mage_Sales_Model_Quote::class)
            ->onlyMethods(['getAllVisibleItems'])
            ->getMock();
        $quote->setQuoteCurrencyCode($currency);
        $quote->method('getAllVisibleItems')->willReturn($quoteItems);

        $items = (new Subject([$quote]))->getAllItems();
        self::assertContainsOnlyInstancesOf(Item::class, $items);

        return array_values($items);
    }
}
