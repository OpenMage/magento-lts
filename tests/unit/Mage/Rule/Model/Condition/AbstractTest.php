<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Rule\Model\Condition;

use Mage_Rule_Model_Condition_Abstract as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Rule\Model\Condition\AbstractTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class AbstractTest extends OpenMageTest
{
    use AbstractTrait;

    #[DataProvider('provideValidateAttributeNumericEqualityData')]
    public function testValidateAttributeIsOperator(bool $expected, float|int|string $validatedValue, string $ruleValue): void
    {
        self::assertSame($expected, $this->createSubject('==', $ruleValue)->validateAttribute($validatedValue));
    }

    #[DataProvider('provideValidateAttributeNumericEqualityData')]
    public function testValidateAttributeIsNotOperator(bool $expected, float|int|string $validatedValue, string $ruleValue): void
    {
        self::assertSame(!$expected, $this->createSubject('!=', $ruleValue)->validateAttribute($validatedValue));
    }

    private function createSubject(string $operator, string $value): Subject
    {
        $subject = new class extends Subject {};
        $subject->setAttribute('qty')->setOperator($operator)->setValue($value);

        return $subject;
    }
}
