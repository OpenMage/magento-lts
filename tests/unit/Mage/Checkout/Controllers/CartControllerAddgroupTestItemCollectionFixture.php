<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Controllers;

use Mage_Sales_Model_Order_Item;
use Mage_Sales_Model_Resource_Order_Item_Collection;
use Override;

/**
 * Past order items of customer 7, filtered like the real collection, without a database
 */
final class CartControllerAddgroupTestItemCollectionFixture extends Mage_Sales_Model_Resource_Order_Item_Collection
{
    public const CUSTOMER_ID = 7;

    /**
     * @var list<mixed>
     */
    public static array $filteredCustomerIds = [];

    /**
     * @var list<int|string>
     */
    private array $itemIds = [];

    private mixed $customerId = null;

    /**
     * @param array<mixed>|int $customerId
     */
    #[Override]
    public function addFilterByCustomerId($customerId)
    {
        self::$filteredCustomerIds[] = $customerId;
        $this->customerId = $customerId;
        return $this;
    }

    #[Override]
    public function addIdFilter($item)
    {
        $this->itemIds = is_array($item) ? array_values($item) : [$item];
        return $this;
    }

    #[Override]
    public function load($printQuery = false, $logQuery = false)
    {
        if ($this->isLoaded()) {
            return $this;
        }

        if ($this->customerId === self::CUSTOMER_ID) {
            foreach ($this->itemIds as $itemId) {
                $item = new Mage_Sales_Model_Order_Item();
                $item->setIdFieldName('item_id');
                $item->setId((int) $itemId);
                $this->_items[(int) $itemId] = $item;
            }
        }

        $this->_setIsLoaded();
        return $this;
    }
}
