<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Model\Entity;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Eav_Model_Entity_Type as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Entity\TypeTrait;

final class TypeTest extends OpenMageTest
{
    use TypeTrait;

    /**
     * The first call without a set ID must not use null as an array offset (deprecated in PHP 8.5)
     */
    #[Group('Model')]
    public function testGetAttributeCollectionWithoutSetIdRaisesNoDeprecation(): void
    {
        $subject = Mage::getModel('eav/entity_type')->loadByCode('catalog_product');
        self::assertInstanceOf(Subject::class, $subject);

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $collection = $subject->getAttributeCollection();
            $again = $subject->getAttributeCollection();
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame($collection, $again);
    }
}
