<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Tax\Model\Resource;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Core_Exception;
use Mage_Tax_Model_Class;
use Mage_Tax_Model_Resource_Class as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Tax\Model\Resource\ClassTrait;
use ReflectionMethod;

final class ClassTest extends OpenMageTest
{
    use ClassTrait;

    /**
     * A tax class that tax rules, products or customer groups use cannot be deleted, whoever
     * deletes it, and the checks use the id of the class being deleted.
     *
     * @param array{int, int, int} $counts rule rows, products, customer groups using the class
     */
    #[Group('Model')]
    #[DataProvider('provideBeforeDeleteData')]
    public function testBeforeDelete(int|string $classId, int $checkedId, array $counts, ?string $expectedError): void
    {
        $subject = $this->createPartialMock(Subject::class, ['_getRuleCount', '_getProductCount', '_getCustomerGroupCount']);
        $subject->method('_getRuleCount')->with($checkedId)->willReturn($counts[0]);
        $subject->method('_getProductCount')->with($checkedId)->willReturn($counts[1]);
        $subject->method('_getCustomerGroupCount')->with($checkedId)->willReturn($counts[2]);

        $class = new Mage_Tax_Model_Class();
        $class->setIdFieldName('class_id')->setId($classId);

        if ($expectedError !== null) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage($expectedError);
        }

        self::assertSame($subject, (new ReflectionMethod($subject, '_beforeDelete'))->invoke($subject, $class));
    }

    /**
     * @return Generator<string, array<mixed>>
     */
    public static function provideBeforeDeleteData(): Generator
    {
        $rules = 'You cannot delete this tax class as it is used in Tax Rules. You have to delete the rules it is used in first.';

        yield 'unused class' => [2, 2, [0, 0, 0], null];
        yield 'used by tax rules' => [2, 2, [3, 0, 0], $rules];
        yield 'used by products' => [2, 2, [0, 4, 0], 'You cannot delete this tax class as it is used for 4 products.'];
        yield 'used by customer groups' => [2, 2, [0, 0, 1], 'You cannot delete this tax class as it is used for 1 customer groups.'];
        yield 'loaded id as string' => ['2', 2, [3, 0, 0], $rules];
        yield 'non-integer id checks the class it casts to' => ['2.9', 2, [3, 0, 0], $rules];
    }
}
