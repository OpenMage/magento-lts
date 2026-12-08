<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use Mage_Bundle_Model_Resource_Option;
use Override;

/**
 * Bundle option resource with a fixed bundle product of each option id, for TypeSaveOwnershipTest
 */
final class TypeSaveOptionResourceStub extends Mage_Bundle_Model_Resource_Option
{
    /**
     * @param array<mixed> $optionIds
     */
    #[Override]
    public function getParentIdsByOptionIds(array $optionIds)
    {
        return TypeSaveStubs::lookup($optionIds, TypeSaveStubs::$optionOwners);
    }
}
