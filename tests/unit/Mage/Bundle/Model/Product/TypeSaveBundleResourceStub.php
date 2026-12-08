<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use Mage_Bundle_Model_Resource_Bundle;
use Override;

/**
 * Bundle resource that writes nothing, for TypeSaveOwnershipTest
 */
final class TypeSaveBundleResourceStub extends Mage_Bundle_Model_Resource_Bundle
{
    /**
     * @param  int   $productId
     * @return $this
     */
    #[Override]
    public function dropAllQuoteChildItems($productId)
    {
        return $this;
    }

    /**
     * @param  int          $productId
     * @param  array<mixed> $ids
     * @return $this
     */
    #[Override]
    public function dropAllUnneededSelections($productId, $ids)
    {
        return $this;
    }

    /**
     * @param  int          $parentId
     * @param  array<mixed> $childIds
     * @return $this
     */
    #[Override]
    public function saveProductRelations($parentId, $childIds)
    {
        return $this;
    }
}
