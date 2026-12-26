<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Newsletter\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage;
use Mage_Core_Exception;
use Mage_Newsletter_Model_Template as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Newsletter\TemplateTrait;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

/**
 * @phpstan-import-type ValidateData from TemplateTrait
 */
final class TemplateTest extends OpenMageTest
{
    use TemplateTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('newsletter/template');
    }

    /**
     * @phpstan-param ValidateData $data
     */
    #[Group('Model')]
    #[DataProvider('provideValidateData')]
    public function testValidate(?string $expected, array $data): void
    {
        self::$subject->setData($data);

        if ($expected) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage($expected);
        } else {
            $this->expectNotToPerformAssertions();
        }

        self::$subject->validate();
    }

    #[Group('Model')]
    public function testLoadByCode(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->loadByCode('test_code'));
    }

    #[IgnoreDeprecations]
    #[Group('Model')]
    public function testIsValidForSend(): void
    {
        self::assertIsBool(self::$subject->isValidForSend());
    }

    #[Group('Model')]
    public function testGetProcessedTemplate(): void
    {
        self::assertIsString(self::$subject->getProcessedTemplate(['key' => 'value']));
    }
}
