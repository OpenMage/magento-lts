<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Model\Type;

use Mage_Sales_Model_Quote_Address;
use Override;
use Varien_Data_Collection;

/**
 * A quote address whose items are kept in memory instead of loaded from the database
 */
final class MultishippingTestAddressFixture extends Mage_Sales_Model_Quote_Address
{
    #[Override]
    public function getItemsCollection()
    {
        $this->_items ??= new Varien_Data_Collection();

        return $this->_items;
    }
}
