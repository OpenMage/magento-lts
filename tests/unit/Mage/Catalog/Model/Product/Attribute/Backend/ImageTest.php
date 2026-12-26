<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Attribute\Backend;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Attribute_Backend_Image as Subject;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use Mage_Core_Exception;
use Mage_Core_Model_Abstract;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;
use Varien_Object;

final class ImageTest extends OpenMageTest
{
    #[Group('Model')]
    #[DataProvider('provideIsValidValueData')]
    public function testIsValidValue(mixed $value, bool $expected): void
    {
        self::assertSame($expected, $this->createSubject()->isValidValue($value));
    }

    /**
     * Values that are not rows of the product's gallery are allowed, as imports and other tools set them
     *
     * @return Generator<string, array{mixed, bool}>
     */
    public static function provideIsValidValueData(): Generator
    {
        yield 'gallery file' => ['/c/a/canary.png', true];
        yield 'file without leading slash' => ['c/a/canary.png', true];
        yield 'new gallery file' => ['/c/a/canary.png.tmp', true];
        yield 'no selection' => ['no_selection', true];
        yield 'empty string' => ['', true];
        yield 'null' => [null, true];
        yield 'parent segments' => ['/../../../../private/ext/canary.png', false];
        yield 'parent segments in the middle' => ['/c/a/../../../../../../tmp/canary.png', false];
        yield 'backslash parent segments' => ['\\..\\..\\canary.png', false];
        yield 'NUL byte' => ["/c/a/canary.png\0", false];
        yield 'array' => [['/c/a/canary.png'], false];
    }

    /**
     * Media image attributes without a backend model get the one that validates their path
     */
    #[Group('Model')]
    public function testMediaImageAttributeDefaultsToImageBackend(): void
    {
        $attribute = new Mage_Catalog_Model_Resource_Eav_Attribute();
        $attribute->setAttributeCode('small_image');
        $attribute->setFrontendInput('media_image');

        self::assertInstanceOf(Subject::class, $attribute->getBackend());

        $attribute = new Mage_Catalog_Model_Resource_Eav_Attribute();
        $attribute->setAttributeCode('name');
        $attribute->setFrontendInput('text');

        self::assertNotInstanceOf(Subject::class, $attribute->getBackend());
    }

    /**
     * "Update attributes" validates a plain object, so a traversal value is always refused there
     */
    #[Group('Model')]
    public function testValidateRefusesTraversalInMassUpdate(): void
    {
        $subject = $this->createSubject();

        self::assertTrue($subject->validate(new Varien_Object(['image' => '/c/a/canary.png'])));

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('The image file path of the "image" attribute is not valid.');
        $subject->validate(new Varien_Object(['image' => '/../../../../private/ext/canary.png']));
    }

    #[Group('Model')]
    public function testBeforeSaveRefusesTraversalOnNewProduct(): void
    {
        /** @var Mage_Catalog_Model_Product $product */
        $product = Mage::getModel('catalog/product');
        $product->setData('image', '/../../../../private/ext/canary.png');

        $this->expectException(Mage_Core_Exception::class);
        $this->createSubject()->beforeSave($product);
    }

    /**
     * A changed value is checked; a value unchanged since load is kept, so such products still save
     */
    #[Group('Model')]
    public function testBeforeSaveChecksChangedValues(): void
    {
        $subject = $this->createSubject();

        $product = $this->createProduct('/c/a/old.png');
        $product->setData('image', '/c/a/new.png');
        self::assertSame($subject, $subject->beforeSave($product));

        $product = $this->createProduct('/c/a/old.png');
        $product->setData('image', 'no_selection');
        self::assertSame($subject, $subject->beforeSave($product));

        $product = $this->createProduct('/../legacy.png');
        self::assertSame($subject, $subject->beforeSave($product));

        $product = $this->createProduct('/c/a/old.png');
        $product->setData('image', '/c/a/../../../../x.png');

        $this->expectException(Mage_Core_Exception::class);
        $subject->beforeSave($product);
    }

    private function createSubject(): Subject
    {
        $attribute = new Mage_Catalog_Model_Resource_Eav_Attribute();
        $attribute->setAttributeCode('image');
        $attribute->setFrontendInput('media_image');

        $subject = new Subject();
        $subject->setAttribute($attribute);

        return $subject;
    }

    /**
     * A product as loaded in the admin, with the given stored image value
     *
     * Product::setOrigData() keeps the original data only in the admin store, where products are
     * edited, so it is set directly here.
     */
    private function createProduct(string $image): Mage_Catalog_Model_Product
    {
        /** @var Mage_Catalog_Model_Product $product */
        $product = Mage::getModel('catalog/product');
        $product->setData(['entity_id' => 5, 'image' => $image]);
        (new ReflectionProperty(Mage_Core_Model_Abstract::class, '_origData'))->setValue($product, $product->getData());

        return $product;
    }
}
