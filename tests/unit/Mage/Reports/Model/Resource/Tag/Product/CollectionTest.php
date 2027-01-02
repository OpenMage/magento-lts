<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Reports\Model\Resource\Tag\Product;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Reports_Model_Resource_Tag_Product_Collection as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Reports\Model\Resource\Tag\Product\CollectionTrait;

final class CollectionTest extends OpenMageTest
{
    use CollectionTrait;

    #[Group('Model')]
    public function testAddGroupByProduct(): void
    {
        $subject = $this->createSubject();

        self::assertSame([], $this->collectDeprecations(static fn() => $subject->addGroupByProduct()));
        self::assertTrue($subject->getFlag('distinct'));
        self::assertNull($subject->getFlag('group_tag'));
    }

    #[Group('Model')]
    public function testAddGroupByTag(): void
    {
        $subject = $this->createSubject();

        self::assertSame([], $this->collectDeprecations(static fn() => $subject->addGroupByTag()));
        self::assertTrue($subject->getFlag('distinct'));
        self::assertTrue($subject->getFlag('group_tag'));
    }

    private function createSubject(): Subject
    {
        $subject = Mage::getResourceModel('reports/tag_product_collection');
        self::assertInstanceOf(Subject::class, $subject);

        return $subject;
    }

    /**
     * @return list<string>
     */
    private function collectDeprecations(callable $call): array
    {
        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $call();
        } finally {
            restore_error_handler();
        }

        return $deprecations;
    }
}
