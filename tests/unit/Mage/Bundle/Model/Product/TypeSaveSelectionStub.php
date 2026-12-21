<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use Mage_Bundle_Model_Selection;
use Override;

/**
 * Bundle selection model that records the data it would save instead of writing it, for TypeSaveOwnershipTest
 */
final class TypeSaveSelectionStub extends Mage_Bundle_Model_Selection
{
    #[Override]
    public function save()
    {
        TypeSaveStubs::$selections[] = ['data' => $this->getData(), 'deleted' => $this->isDeleted()];
        return $this;
    }
}
