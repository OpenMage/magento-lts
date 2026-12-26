<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Reports\Model\Resource\Customer;

use Mage;
use Mage_Customer_Model_Customer;
use Mage_Reports_Model_Resource_Customer_Collection as Subject;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Reports\Model\Resource\Customer\CollectionTrait;
use Override;

final class CollectionTest extends OpenMageTest
{
    use CollectionTrait;

    private ?Mage_Customer_Model_Customer $customer = null;

    private ?Mage_Sales_Model_Quote $quote = null;

    #[Override]
    protected function tearDown(): void
    {
        $this->quote?->delete();
        $this->customer?->delete();
        Mage::app()->setCurrentStore(Mage::app()->getDefaultStoreView());
    }

    /**
     * @group Model
     */
    public function testAddCartInfoFindsTheCartFromTheAdmin(): void
    {
        $customer = Mage::getModel('customer/customer');
        self::assertInstanceOf(Mage_Customer_Model_Customer::class, $customer);
        $customer->setWebsiteId(1)
            ->setEmail('cart-report-' . uniqid() . '@example.com')
            ->setFirstname('Cart')
            ->setLastname('Report')
            ->save();
        $this->customer = $customer;

        $quote = Mage::getModel('sales/quote');
        self::assertInstanceOf(Mage_Sales_Model_Quote::class, $quote);
        $quote->setStoreId(1)
            ->setCustomerId($customer->getId())
            ->setIsActive(1)
            ->setBaseCurrencyCode('USD')
            ->setQuoteCurrencyCode('EUR')
            ->setSubtotal(12.5)
            ->setBaseSubtotal(20.0);
        $quote->save();
        $this->quote = $quote;

        Mage::app()->setCurrentStore(0);

        $subject = Mage::getResourceModel('reports/customer_collection');
        self::assertInstanceOf(Subject::class, $subject);
        $subject->addAttributeToFilter('entity_id', $customer->getId())->load();
        $subject->addCartInfo();

        $item = $subject->getItemById($customer->getId());
        self::assertNotNull($item);
        self::assertSame(0, $item->getData('items'));
        self::assertEqualsWithDelta(20.0, (float) $item->getData('total'), 0.0001);
    }
}
