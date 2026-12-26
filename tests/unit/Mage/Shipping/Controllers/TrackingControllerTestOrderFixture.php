<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Shipping\Controllers;

use Mage_Sales_Model_Order;
use Override;

/**
 * An order of customer 7, without a database
 */
final class TrackingControllerTestOrderFixture extends Mage_Sales_Model_Order
{
    public const CUSTOMER_ID = 7;

    #[Override]
    public function load($id, $field = null)
    {
        $this->setIdFieldName('entity_id');
        $this->setData(['entity_id' => (int) $id, 'customer_id' => self::CUSTOMER_ID]);
        return $this;
    }
}
