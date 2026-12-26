<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\CatalogSearch\Model;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use Mage_CatalogSearch_Model_Advanced as Subject;
use Mage_CatalogSearch_Model_Resource_Advanced;
use Mage_CatalogSearch_Model_Resource_Advanced_Collection;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\CatalogSearch\Model\AdvancedTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class AdvancedTest extends OpenMageTest
{
    use AdvancedTrait;

    /**
     * A non-indexable attribute gets its condition from the resource model, not through the deprecated
     * _prepareCondition()
     */
    #[Group('Model')]
    public function testAddFiltersRaisesNoDeprecation(): void
    {
        $attribute = $this->createPartialMock(Mage_Catalog_Model_Resource_Eav_Attribute::class, ['getAttributeCode', 'isIndexable']);
        $attribute->method('getAttributeCode')->willReturn('name');
        $attribute->method('isIndexable')->willReturn(false);

        $collection = self::createStub(Mage_CatalogSearch_Model_Resource_Advanced_Collection::class);

        $resource = $this->createMock(Mage_CatalogSearch_Model_Resource_Advanced::class);
        $resource->expects(self::once())
            ->method('prepareCondition')
            ->with($attribute, 'shirt', $collection)
            ->willReturn(false);

        $subject = $this->createPartialMock(Subject::class, ['getAttributes', '_getResource', 'getProductCollection']);
        $subject->method('getAttributes')->willReturn([$attribute]);
        $subject->method('_getResource')->willReturn($resource);
        $subject->method('getProductCollection')->willReturn($collection);

        $deprecations = [];
        $error = null;
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $subject->addFilters(['name' => ' shirt ']);
        } catch (Mage_Core_Exception $mageCoreException) {
            // no condition was added, so addFilters() asks for a search term
            $error = $mageCoreException->getMessage();
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame('Please specify at least one search term.', $error);
    }

    /**
     * A price[currency] the store does not offer falls back to the base currency instead of failing
     */
    #[DataProvider('provideAddFiltersPriceCurrencyData')]
    #[Group('Model')]
    public function testAddFiltersPriceCurrency(string $expectedCriteria, mixed $currency): void
    {
        Mage::app()->setCurrentStore(1);

        try {
            $subject = Mage::getModel('catalogsearch/advanced');
            self::assertInstanceOf(Subject::class, $subject);

            $subject->addFilters(['price' => ['from' => '1', 'to' => '100', 'currency' => $currency]]);
            $subject->getProductCollection()->load();

            $criteria = $subject->getSearchCriterias();
            self::assertSame($expectedCriteria, $criteria[0]['value']);
        } finally {
            Mage::app()->setCurrentStore(Mage::app()->getDefaultStoreView());
        }
    }
}
