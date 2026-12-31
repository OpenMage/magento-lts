<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use Mage_Bundle_Model_Option;
use Override;

/**
 * Bundle option model that records the data it would save instead of writing it, for TypeSaveOwnershipTest
 */
final class TypeSaveOptionStub extends Mage_Bundle_Model_Option
{
    #[Override]
    public function save()
    {
        TypeSaveStubs::$options[] = ['data' => $this->getData(), 'deleted' => $this->isDeleted()];
        if ($this->getDataByKey('option_id') === null) {
            $this->setData('option_id', 1000 + count(TypeSaveStubs::$options));
        }

        return $this;
    }
}
