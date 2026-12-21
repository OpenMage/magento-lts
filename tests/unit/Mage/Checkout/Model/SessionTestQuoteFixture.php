<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model;

use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Override;

/**
 * The customer's saved quote, without a database. Records whether totals were collected with new shipping rates.
 */
final class SessionTestQuoteFixture extends Mage_Sales_Model_Quote
{
    public static ?int $customerQuoteId = null;

    public static Mage_Sales_Model_Quote_Address $shippingAddress;

    /**
     * @var list<string>
     */
    public static array $calls = [];

    #[Override]
    public function loadByCustomer($customer)
    {
        $this->setData('entity_id', self::$customerQuoteId);
        return $this;
    }

    #[Override]
    public function getShippingAddress()
    {
        return self::$shippingAddress;
    }

    #[Override]
    public function merge(Mage_Sales_Model_Quote $quote)
    {
        self::$calls[] = 'merge';
        return $this;
    }

    #[Override]
    public function collectTotals()
    {
        self::$calls[] = self::$shippingAddress->getCollectShippingRates() ? 'collectTotals with new rates' : 'collectTotals';
        return $this;
    }

    #[Override]
    public function save()
    {
        return $this;
    }
}
