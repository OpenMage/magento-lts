<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Controllers;

use Mage_Directory_Model_Country;
use Override;

/**
 * Country model that accepts any code without a database, for CartControllerRegionIdTest
 */
final class CartControllerCountryStub extends Mage_Directory_Model_Country
{
    /**
     * @param string $code
     */
    #[Override]
    public function loadByCode($code)
    {
        $this->setId($code);
        return $this;
    }
}
