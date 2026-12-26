<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Helper;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage;
use Mage_Catalog_Helper_Data as Subject;
use Mage_Catalog_Model_Template_Filter;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Helper\DataTrait;

final class DataTest extends OpenMageTest
{
    use DataTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('catalog');
    }

    #[Group('Helper')]
    #[DataProvider('provideSplitSku')]
    public function testSplitSku(array $expectedResult, string $sku, int $length = 30): void
    {
        self::assertSame($expectedResult, self::$subject->splitSku($sku, $length));
    }

    #[Group('Helper')]
    public function testShouldSaveUrlRewritesHistory(): void
    {
        self::assertIsBool(self::$subject->shouldSaveUrlRewritesHistory());
    }

    #[Group('Helper')]
    public function testIsUsingStaticUrlsAllowed(): void
    {
        self::assertIsBool(self::$subject->isUsingStaticUrlsAllowed());
    }

    #[Group('Helper')]
    public function testIsUrlDirectivesParsingAllowed(): void
    {
        self::assertIsBool(self::$subject->isUrlDirectivesParsingAllowed());
    }

    #[Group('Helper')]
    public function testGetPageTemplateProcessor(): void
    {
        self::assertInstanceOf(Mage_Catalog_Model_Template_Filter::class, self::$subject->getPageTemplateProcessor());
    }

    #[Group('Helper')]
    public function testGetOldFieldMap(): void
    {
        self::assertSame([], self::$subject->getOldFieldMap());
    }
}
