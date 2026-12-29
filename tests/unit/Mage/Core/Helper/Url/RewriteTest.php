<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper\Url;

use Mage;
use Mage_Core_Exception;
use Mage_Core_Helper_Url_Rewrite as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Helper\Url\RewriteTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;

final class RewriteTest extends OpenMageTest
{
    use RewriteTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('core/url_rewrite');
    }

    /**
     * @covers Mage_Core_Helper_Url_Rewrite::validateRequestPath()
     * @group Helper
     */
    #[DataProvider('provideValidRequestPath')]
    public function testValidateRequestPathAccepts(string $requestPath): void
    {
        self::assertTrue(self::$subject->validateRequestPath($requestPath));
        self::assertTrue(self::$subject->validateSuffix($requestPath));
    }

    /**
     * A request path is printed into storefront HTML, often inside an attribute: a character reference there turns
     * into the character it stands for before any script reads the URL.
     *
     * @covers Mage_Core_Helper_Url_Rewrite::validateRequestPath()
     * @group Helper
     */
    #[DataProvider('provideInvalidRequestPath')]
    public function testValidateRequestPathRefusesCharacters(string $requestPath): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionCode(Subject::VERR_CHARACTERS);
        $this->expectExceptionMessage('Request path cannot contain');

        self::$subject->validateRequestPath($requestPath);
    }

    /**
     * @covers Mage_Core_Helper_Url_Rewrite::validateSuffix()
     * @group Helper
     */
    #[DataProvider('provideInvalidRequestPath')]
    public function testValidateSuffixRefusesCharacters(string $suffix): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionCode(Subject::VERR_CHARACTERS);
        $this->expectExceptionMessage('Url rewrite suffix cannot contain');

        self::$subject->validateSuffix($suffix);
    }

    /**
     * @covers Mage_Core_Helper_Url_Rewrite::validateRequestPath()
     * @group Helper
     */
    public function testValidateRequestPathKeepsExistingChecks(): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionCode(Subject::VERR_ANCHOR);

        self::$subject->validateRequestPath('foo#bar');
    }
}
