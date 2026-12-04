<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Model;

use Mage_Downloadable_Model_Link_Purchased;
use Override;

/**
 * Purchased link model that finds no existing row and pretends to save, for ObserverTest
 */
final class ObserverLinkPurchasedStub extends Mage_Downloadable_Model_Link_Purchased
{
    public const SAVED_ID = 11;

    #[Override]
    public function load($id, $field = null)
    {
        return $this;
    }

    #[Override]
    public function save()
    {
        $this->setId(self::SAVED_ID);
        return $this;
    }
}
