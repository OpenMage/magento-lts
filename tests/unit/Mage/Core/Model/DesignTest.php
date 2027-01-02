<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage;
use Mage_Core_Exception;
use Mage_Core_Model_Design as Subject;
use Mage_Core_Model_Resource_Design;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\DesignTrait;
use Throwable;

/**
 * @phpstan-import-type ValidateData from DesignTrait
 */
final class DesignTest extends OpenMageTest
{
    use DesignTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('core/design');
    }

    /**
     * @phpstan-param ValidateData $data
     * @throws Mage_Core_Exception
     */
    #[DataProvider('provideValidateData')]
    #[Group('Model')]
    public function testValidate(?string $expected, array $data): void
    {
        self::$subject->setData($data);

        if ($expected !== null) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage($expected);
        }

        self::assertSame(self::$subject, self::$subject->validate());
    }

    /**
     * @throws Throwable
     */
    #[Group('Model')]
    public function testSaveWithEmptyDesign(): void
    {
        $resource = $this->createMock(Mage_Core_Model_Resource_Design::class);
        $resource->expects(self::never())->method('save');

        $subject = $this->createPartialMock(Subject::class, ['_getResource']);
        $subject->method('_getResource')->willReturn($resource);
        $subject->setData(['store_id' => '1', 'design' => '', 'date_from' => '', 'date_to' => '']);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Custom Design is required field.');
        $subject->save();
    }
}
