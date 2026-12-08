<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Model\Product;

use Mage_Downloadable_Model_Resource_Sample;
use Override;

/**
 * Sample resource with a fixed product of each sample id, that records deletions, for TypeSaveOwnershipTest
 */
final class TypeSaveSampleResourceStub extends Mage_Downloadable_Model_Resource_Sample
{
    /** @var array<int, int> product id by sample id */
    public static array $owners = [];

    /** @var list<mixed> */
    public static array $deleted = [];

    /**
     * @param array<mixed> $sampleIds
     */
    #[Override]
    public function getProductIdsBySampleIds(array $sampleIds)
    {
        $result = [];
        foreach ($sampleIds as $sampleId) {
            if (is_scalar($sampleId) && isset(self::$owners[(int) $sampleId])) {
                $result[(int) $sampleId] = self::$owners[(int) $sampleId];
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
