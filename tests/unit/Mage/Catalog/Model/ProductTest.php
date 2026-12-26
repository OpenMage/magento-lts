<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage;
use Mage_Catalog_Model_Product as Subject;
use Mage_Catalog_Model_Product_Link;
use Mage_Catalog_Model_Product_Type_Abstract;
use Mage_Catalog_Model_Product_Url;
use Mage_Catalog_Model_Resource_Product_Collection;
use Mage_Catalog_Model_Url;
use OpenMage\Tests\Unit\Traits\DataProvider\Base\BoolTrait;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\CatalogTrait;
use OpenMage\Tests\Unit\OpenMageTest;

final class ProductTest extends OpenMageTest
{
    use BoolTrait;

    use CatalogTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('catalog/product');
    }

    #[Group('Model')]
    public function testGetStoreId(): void
    {
        self::assertIsInt(self::$subject->getStoreId());
    }

    #[Group('Model')]
    public function testGetResourceCollection(): void
    {
        self::assertInstanceOf(Mage_Catalog_Model_Resource_Product_Collection::class, self::$subject->getResourceCollection());
    }

    #[Group('Model')]
    public function testGetUrlModel(): void
    {
        self::assertInstanceOf(Mage_Catalog_Model_Url::class, self::$subject->getUrlModel());
        self::assertInstanceOf(Mage_Catalog_Model_Product_Url::class, self::$subject->getUrlModel());
    }

    #[Group('Model')]
    public function testValidate(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->validate());
    }

    //    public function testGetName(): void
    //    {
    //        $this->assertNull(self::$subject->getName());
    //        $this->assertIsString(self::$subject->getName());
    //    }
    //    public function testGetPrice(): void
    //    {
    //        $this->assertIsFloat(self::$subject->getPrice());
    //    }
    #[Group('Model')]
    public function testSetPriceCalculation(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setPriceCalculation());
    }

    //    public function testGetTypeId(): void
    //    {
    //        $this->assertIsString(self::$subject->getTypeId());
    //    }
    #[Group('Model')]
    public function testGetStatus(): void
    {
        self::assertSame(1, self::$subject->getStatus());
    }

    #[Group('Model')]
    #[DataProvider('provideBool')]
    public function testGetTypeInstance(bool $singleton): void
    {
        self::assertInstanceOf(Mage_Catalog_Model_Product_Type_Abstract::class, self::$subject->getTypeInstance($singleton));
    }

    #[Group('Model')]
    public function testGetLinkInstance(): void
    {
        self::assertInstanceOf(Mage_Catalog_Model_Product_Link::class, self::$subject->getLinkInstance());
    }

    #[Group('Model')]
    public function testGetDefaultAttributeSetId(): void
    {
        self::assertIsInt(self::$subject->getDefaultAttributeSetId());
    }

    #[Group('Model')]
    public function testAfterCommitCallback(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->afterCommitCallback());
    }

    #[Group('Model')]
    #[DataProvider('provideFormatUrlKey')]
    public function testFormatUrlKey(string $expectedResult, string $locale): void
    {
        self::$subject->setLocale($locale);
        self::assertSame($expectedResult, self::$subject->formatUrlKey($this->getTestString()));
    }
}
