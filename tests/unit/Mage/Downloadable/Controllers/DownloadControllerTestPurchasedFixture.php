<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Controllers;

use Mage_Downloadable_Model_Link_Purchased;
use Override;

/**
 * The purchase of customer 7, without a database
 */
final class DownloadControllerTestPurchasedFixture extends Mage_Downloadable_Model_Link_Purchased
{
    public const CUSTOMER_ID = 7;

    #[Override]
    public function load($id, $field = null)
    {
        $this->setIdFieldName('purchased_id');
        $this->setData(['purchased_id' => 3, 'customer_id' => self::CUSTOMER_ID]);
        return $this;
    }
}
