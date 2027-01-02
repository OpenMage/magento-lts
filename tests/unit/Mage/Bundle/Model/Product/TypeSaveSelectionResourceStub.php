<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use Mage_Bundle_Model_Resource_Selection;
use Override;

/**
 * Bundle selection resource with a fixed bundle product of each selection id, for TypeSaveOwnershipTest
 */
final class TypeSaveSelectionResourceStub extends Mage_Bundle_Model_Resource_Selection
{
    /**
     * @param array<mixed> $selectionIds
     */
    #[Override]
    public function getParentProductIdsBySelectionIds(array $selectionIds)
    {
        return TypeSaveStubs::lookup($selectionIds, TypeSaveStubs::$selectionOwners);
    }
}
