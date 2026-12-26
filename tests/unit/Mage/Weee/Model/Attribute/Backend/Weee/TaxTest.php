<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Weee\Model\Attribute\Backend\Weee;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Core_Exception;
use Mage_Weee_Model_Attribute_Backend_Weee_Tax as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Weee\Model\Attribute\Backend\Weee\TaxTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class TaxTest extends OpenMageTest
{
    use TaxTrait;

    private const ATTRIBUTE_CODE = 'fpt';

    private const ROW = ['website_id' => '0', 'country' => 'US', 'state' => '12', 'price' => '5.00', 'delete' => ''];

    public static function provideValidRows(): iterable
    {
        yield 'region id' => [self::ROW];
        yield 'all regions' => [['state' => '*'] + self::ROW];
        yield 'empty state' => [['state' => ''] + self::ROW];
        yield 'no state' => [array_diff_key(self::ROW, ['state' => true])];
        yield 'state 0 from the admin form' => [['state' => '0'] + self::ROW];
        yield 'integers from the API' => [['website_id' => 1, 'state' => 12] + self::ROW];
        yield 'deleted row' => [['state' => "'-alert(1)-'", 'delete' => '1'] + self::ROW];
        yield 'row without price, not stored' => [['state' => "'-alert(1)-'", 'price' => ''] + self::ROW];
        yield 'row without country, not stored' => [['state' => "'-alert(1)-'", 'country' => ''] + self::ROW];
    }

    /**
     * @param array<string, mixed> $row
     */
    #[DataProvider('provideValidRows')]
    #[Group('Model')]
    public function testValidRowsAreAccepted(array $row): void
    {
        $product = $this->createProduct([$row]);
        $subject = $this->createSubject();

        self::assertSame($subject, $subject->validate($product));
        self::assertSame($subject, $subject->beforeSave($product));
    }

    public static function provideInvalidRows(): iterable
    {
        yield 'script in state' => [['state' => "'-alert(document.domain)-'"] + self::ROW];
        yield 'region code' => [['state' => 'CA'] + self::ROW];
        yield 'negative region id' => [['state' => '-12'] + self::ROW];
        yield 'array state' => [['state' => ['12']] + self::ROW];
        yield 'script in website id' => [['website_id' => "0'-alert(1)-'"] + self::ROW];
        yield 'missing website id' => [array_diff_key(self::ROW, ['website_id' => true])];
        yield 'array country' => [['country' => ['US']] + self::ROW];
        yield 'row is not an array' => ['row'];
    }

    #[DataProvider('provideInvalidRows')]
    #[Group('Model')]
    public function testValidateRefusesInvalidRows(mixed $row): void
    {
        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('A Fixed Product Tax row has an invalid website, country or state.');

        $this->createSubject()->validate($this->createProduct([$row]));
    }

    /**
     * Product saves that skip validate() (imports, extension code) are refused as well.
     */
    #[DataProvider('provideInvalidRows')]
    #[Group('Model')]
    public function testBeforeSaveRefusesInvalidRows(mixed $row): void
    {
        $this->expectException(Mage_Core_Exception::class);

        $this->createSubject()->beforeSave($this->createProduct([$row]));
    }

    /**
     * Rows stored before the upgrade do not block saving other product data; afterSave() does not store them again.
     */
    #[Group('Model')]
    public function testRowsUnchangedSinceLoadAreNotChecked(): void
    {
        $rows = [['state' => 'CA'] + self::ROW];
        // Products keep orig data only in the admin store
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getOrigData']);
        $product->method('getOrigData')->with(self::ATTRIBUTE_CODE)->willReturn($rows);
        $product->setData(self::ATTRIBUTE_CODE, $rows);
        $subject = $this->createSubject();

        self::assertSame($subject, $subject->validate($product));
        self::assertSame($subject, $subject->beforeSave($product));
    }

    private function createSubject(): Subject
    {
        $attribute = Mage::getModel('catalog/resource_eav_attribute');
        $attribute->setAttributeCode(self::ATTRIBUTE_CODE);

        $subject = Mage::getModel('weee/attribute_backend_weee_tax');
        $subject->setAttribute($attribute);

        return $subject;
    }

    /**
     * @param array<mixed> $rows
     */
    private function createProduct(array $rows): Mage_Catalog_Model_Product
    {
        $product = Mage::getModel('catalog/product');
        $product->setData(self::ATTRIBUTE_CODE, $rows);
        return $product;
    }
}
