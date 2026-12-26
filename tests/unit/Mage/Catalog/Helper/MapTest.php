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
use Override;
use Mage;
use Mage_Catalog_Helper_Map as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class MapTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('catalog/map');
    }

    #[Group('Helper')]
    public function testGetCategoryUrl(): void
    {
        self::assertStringEndsWith('/catalog/seo_sitemap/category/', self::$subject->getCategoryUrl());
    }

    #[Group('Helper')]
    public function testGetProductUrl(): void
    {
        self::assertStringEndsWith('/catalog/seo_sitemap/product/', self::$subject->getProductUrl());
    }

    #[Group('Helper')]
    public function testGetIsUseCategoryTreeMode(): void
    {
        self::assertIsBool(self::$subject->getIsUseCategoryTreeMode());
    }
}
