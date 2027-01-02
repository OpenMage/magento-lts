<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\CatalogRule\Model;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Exception;
use Mage_CatalogRule_Model_Rule as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogRule\Model\RuleTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Varien_Object;

final class RuleTest extends OpenMageTest
{
    use RuleTrait;

    #[Group('Model')]
    public function testGetActionOperators(): void
    {
        $subject = Mage::getModel('catalogrule/rule');
        self::assertInstanceOf(Subject::class, $subject);

        self::assertSame(['by_percent', 'by_fixed', 'to_percent', 'to_fixed'], array_keys($subject->getActionOperators()));
    }

    /**
     * @param array<string, mixed>    $data
     * @param array<int, string>|true $expected
     */
    #[DataProvider('provideValidateData')]
    #[Group('Model')]
    public function testValidateDataChecksThePriceActions(array $data, array|bool $expected): void
    {
        $subject = Mage::getModel('catalogrule/rule');
        self::assertInstanceOf(Subject::class, $subject);

        self::assertSame($expected, $subject->validateData(new Varien_Object($data)));
    }

    /**
     * @param null|array<string, mixed> $stored
     * @param array<string, mixed>      $data
     */
    #[DataProvider('provideBeforeSave')]
    #[Group('Model')]
    public function testBeforeSaveRefusesAnUnknownPriceAction(?array $stored, array $data, ?string $expectedError): void
    {
        $subject = Mage::getModel('catalogrule/rule');
        self::assertInstanceOf(Subject::class, $subject);
        if ($stored !== null) {
            $subject->setData($stored)->setOrigData();
        }

        $subject->addData($data);

        if ($expectedError !== null) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage($expectedError);
        }

        $result = (new ReflectionMethod($subject, '_beforeSave'))->invoke($subject);
        self::assertSame($subject, $result);
    }
}
