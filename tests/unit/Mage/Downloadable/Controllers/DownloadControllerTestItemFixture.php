<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Controllers;

use Mage_Downloadable_Model_Link;
use Mage_Downloadable_Model_Link_Purchased_Item;
use Override;

/**
 * A pending, non-shareable link bought by customer 7, without a database
 */
final class DownloadControllerTestItemFixture extends Mage_Downloadable_Model_Link_Purchased_Item
{
    #[Override]
    public function load($id, $field = null)
    {
        $this->setIdFieldName('item_id');
        $this->setData([
            'item_id' => 1,
            'purchased_id' => 3,
            'product_id' => 5,
            'is_shareable' => Mage_Downloadable_Model_Link::LINK_SHAREABLE_NO,
            'status' => Mage_Downloadable_Model_Link_Purchased_Item::LINK_STATUS_PENDING,
        ]);
        return $this;
    }
}
