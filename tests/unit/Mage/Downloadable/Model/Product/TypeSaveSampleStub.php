<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Downloadable\Model\Product;

use Mage_Downloadable_Model_Sample;
use Override;

/**
 * Sample model that records the data it would save instead of writing it, for TypeSaveRowsTest
 */
final class TypeSaveSampleStub extends Mage_Downloadable_Model_Sample
{
    /** @var list<array<string, mixed>> */
    public static array $saved = [];

    #[Override]
    public function save()
    {
        self::$saved[] = $this->getData();
        return $this;
    }
}
