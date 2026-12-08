<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Model\Product;

use Mage_Downloadable_Model_Resource_Link;
use Override;

/**
 * Link resource with a fixed product of each link id, that records deletions, for TypeSaveOwnershipTest
 */
final class TypeSaveLinkResourceStub extends Mage_Downloadable_Model_Resource_Link
{
    /** @var array<int, int> product id by link id */
    public static array $owners = [];

    /** @var list<mixed> */
    public static array $deleted = [];

    /**
     * @param array<mixed> $linkIds
     */
    #[Override]
    public function getProductIdsByLinkIds(array $linkIds)
    {
        $result = [];
        foreach ($linkIds as $linkId) {
            if (is_scalar($linkId) && isset(self::$owners[(int) $linkId])) {
                $result[(int) $linkId] = self::$owners[(int) $linkId];
            }
        }

        return $result;
    }

    /**
     * @param  array<mixed>|int|object $items
     * @return $this
     */
    #[Override]
    public function deleteItems($items)
    {
        self::$deleted[] = $items;
        return $this;
    }
}
