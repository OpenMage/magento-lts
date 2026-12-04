<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model\Resource;

use Mage;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Db_Adapter_Interface;

final class PaypalOrderIdIndexTest extends OpenMageTest
{
    /**
     * @group Model
     */
    public function testAPaypalOrderBelongsToOneMagentoOrderAtMost(): void
    {
        $resource = Mage::getSingleton('core/resource');
        $connection = $resource->getConnection('core_read');
        self::assertInstanceOf(Varien_Db_Adapter_Interface::class, $connection);
        $indexes = $connection->getIndexList($resource->getTableName('sales/order_payment'));

        $types = [];
        foreach ($indexes as $index) {
            if ($index['COLUMNS_LIST'] === ['paypal_order_id']) {
                $types[] = $index['INDEX_TYPE'];
            }
        }

        self::assertSame([Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE], $types);
    }
}
