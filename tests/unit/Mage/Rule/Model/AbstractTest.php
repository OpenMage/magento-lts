<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Rule\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Composer\InstalledVersions;
use Error;
use Mage_Core_Exception;
use Mage_Rule_Model_Abstract as Subject;
use Mage_Rule_Model_Action_Collection;
use Mage_Rule_Model_Condition_Combine;
use OpenMage\Tests\Unit\Traits\DataProvider\Base\BoolTrait;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Rule\RuleTrait;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Varien_Data_Form;
use Varien_Db_Select;
use Varien_Object;

final class AbstractTest extends OpenMageTest
{
    use BoolTrait;

    use RuleTrait;

    public const CALL_TO_A_MEMBER_FUNCTION_SET_RULE_ON_NULL = 'Call to a member function setRule() on null';

    private static Subject $subject;

    protected function setUp(): void
    {
        self::$subject = $this->createPartialMock(Subject::class, ['getActionsInstance', 'getConditionsInstance']);
    }

    #[Group('Model')]
    public function testGetProductFlatSelect(): void
    {
        try {
            self::assertInstanceOf(Varien_Db_Select::class, self::$subject->getProductFlatSelect(0));
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Resource is not set.', $mageCoreException->getMessage());
        }
    }

    #[Group('Model')]
    #[DataProvider('provideBool')]
    public function testGetConditions(bool $empty): void
    {
        if (!$empty) {
            self::$subject->setConditions(new Mage_Rule_Model_Condition_Combine());
        }

        try {
            self::assertInstanceOf(Mage_Rule_Model_Condition_Combine::class, self::$subject->getConditions());
        } catch (Error $error) {
            self::assertSame(self::CALL_TO_A_MEMBER_FUNCTION_SET_RULE_ON_NULL, $error->getMessage());
        }
    }

    #[Group('Model')]
    #[DataProvider('provideBool')]
    public function testGetActions(bool $empty): void
    {
        if (!$empty) {
            self::$subject->setActions(new Mage_Rule_Model_Action_Collection());
        }

        try {
            self::assertInstanceOf(Mage_Rule_Model_Action_Collection::class, self::$subject->getActions());
        } catch (Error $error) {
            self::assertSame(self::CALL_TO_A_MEMBER_FUNCTION_SET_RULE_ON_NULL, $error->getMessage());
        }
    }

    #[Group('Model')]
    public function testGetForm(): void
    {
        self::assertInstanceOf(Varien_Data_Form::class, self::$subject->getForm());
    }

    #[Group('Model')]
    public function testLoadPost(array $data = []): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->loadPost($data));
    }

    #[Group('Model')]
    #[DataProvider('provideValidateData')]
    public function testValidate(array|bool $expectedResul, ?array $data = null): void
    {
        $object = new Varien_Object($data);
        try {
            self::assertSame($expectedResul, self::$subject->validate($object));
        } catch (Error $error) {
            self::assertSame(self::CALL_TO_A_MEMBER_FUNCTION_SET_RULE_ON_NULL, $error->getMessage());
        }
    }

    #[Group('Model')]
    #[DataProvider('provideValidateData')]
    public function testValidateData(array|bool $expectedResul, ?array $data = null): void
    {
        if (PHP_VERSION_ID >= 80300 && version_compare(InstalledVersions::getPrettyVersion('shardj/zf1-future'), '1.24.2', '<=')) {
            self::markTestSkipped('see https://github.com/Shardj/zf1-future/pull/465');
        }

        $object = new Varien_Object($data);
        self::assertSame($expectedResul, self::$subject->validateData($object));
    }

    #[Group('Model')]
    public function testIsDeleteable(): void
    {
        self::assertIsBool(self::$subject->isDeleteable());
    }

    #[Group('Model')]
    #[DataProvider('provideBool')]
    public function testSetIsDeleteable(bool $value): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setIsDeleteable($value));
    }

    #[Group('Model')]
    public function testIsReadonly(): void
    {
        self::assertIsBool(self::$subject->isReadonly());
    }

    #[Group('Model')]
    #[DataProvider('provideBool')]
    public function testSetIsReadonly(bool $value): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setIsReadonly($value));
    }

    #[Group('Model')]
    public function testGetWebsiteIds(): void
    {
        try {
            self::assertIsArray(self::$subject->getWebsiteIds());
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Resource is not set.', $mageCoreException->getMessage());
        }
    }

    #[IgnoreDeprecations]
    #[Group('Model')]
    public function testAsString(): void
    {
        self::assertSame('', self::$subject->asString());
    }

    #[IgnoreDeprecations]
    #[Group('Model')]
    public function testAsHtml(): void
    {
        self::assertSame('', self::$subject->asHtml());
    }

    #[IgnoreDeprecations]
    #[Group('Model')]
    public function testAsArray(): void
    {
        self::assertSame([], self::$subject->asArray());
    }
}
