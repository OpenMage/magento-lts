<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Controllers;

use Mage_Catalog_Model_Product;
use Override;

/**
 * A product that no longer exists, without a database
 */
final class DownloadControllerTestProductFixture extends Mage_Catalog_Model_Product
{
    #[Override]
    public function load($id, $field = null)
    {
        $this->setIdFieldName('entity_id');
        return $this;
    }
}
