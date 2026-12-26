<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Helper\Product;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Catalog_Helper_Product_Url as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Helper\Product\UrlTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class UrlTest extends OpenMageTest
{
    use UrlTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('catalog/product_url');
    }

    #[Group('Helper')]
    public function testGetConvertTable(): void
    {
        $result = self::$subject->getConvertTable();
        self::assertCount(317, $result);
    }

    #[Group('Helper')]
    public function testGetConvertTableCustom(): void
    {
        $result = self::$subject->getConvertTableCustom();
        self::assertCount(0, $result);
    }

    #[Group('Helper')]
    public function testGetConvertTableShort(): void
    {
        $result = self::$subject->getConvertTableShort();
        self::assertCount(4, $result);
    }

    #[IgnoreDeprecations]
    #[DataProvider('provideFormat')]
    #[Group('Helper')]
    public function testFormat(string $expectedResult, ?string $string): void
    {
        self::assertSame($expectedResult, self::$subject->format($string));
    }
}
