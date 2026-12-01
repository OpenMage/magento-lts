<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Option\Type;

use Mage;
use Mage_Catalog_Model_Product_Option;
use Mage_Catalog_Model_Product_Option_Type_Select as Subject;
use Mage_Catalog_Model_Product_Option_Value;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\Option\Type\SelectTrait;
use Varien_Data_Collection;
use Varien_Object;

/**
 * Value ids of a select option are looked up in an integer column, where MySQL reads '5x' or '5,5,5'
 * as 5. They must be plain, distinct ids, or the price is calculated from a value the lookup never checked.
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a
 * session, which the session refuses after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class SelectTest extends OpenMageTest
{
    use SelectTrait;

    /**
     * Value id => price of the option values that exist
     */
    private const VALUES = [5 => -10.0, 6 => 2.5];

    /**
     * @dataProvider provideAcceptedValues
     * @group Model
     */
    public function testValidateUserValueAcceptsPlainDistinctIds(string $type, mixed $submitted, string $expected): void
    {
        $subject = $this->createSubject($type);
        $subject->validateUserValue([7 => $submitted]);

        self::assertTrue($subject->getIsValid());
        self::assertSame($expected, (string) $subject->prepareForCart());
    }

    /**
     * @dataProvider provideRefusedValues
     * @group Model
     */
    public function testValidateUserValueRefusesMalformedOrRepeatedIds(string $type, mixed $submitted): void
    {
        $subject = $this->createSubject($type);

        try {
            $subject->validateUserValue([7 => $submitted]);
            self::fail('The value was accepted and would be stored as ' . var_export($subject->prepareForCart(), true));
        } catch (Mage_Core_Exception $mageCoreException) {
            self::assertSame('Please specify the product required option <em>Extras</em>.', $mageCoreException->getMessage());
            self::assertFalse($subject->getIsValid());
        }
    }

    /**
     * A cart item saved before the fix still holds the repeated value: it is priced once and blocked.
     *
     * @group Model
     */
    public function testStoredRepeatedValueIsPricedOnceAndMarkedAsError(): void
    {
        $subject = $this->createSubject('checkbox');
        self::assertSame(-10.0, $subject->getOptionPrice('5,5,5', 100.0));

        $subject->setListener(new Varien_Object());
        self::assertSame('SKU-5', $subject->getOptionSku('5,5', '-'));
        self::assertTrue((bool) $subject->getListener()->getHasError());
        self::assertSame('Some of the selected item options are not currently available.', $subject->getListener()->getMessage());

        $subject->setListener(new Varien_Object());
        self::assertSame('SKU-5-SKU-6', $subject->getOptionSku('5,6', '-'));
        self::assertNull($subject->getListener()->getHasError());
    }

    public static function provideAcceptedValues(): iterable
    {
        yield 'checkbox, one id' => ['checkbox', ['5'], '5'];
        yield 'checkbox, two ids' => ['checkbox', ['5', '6'], '5,6'];
        yield 'checkbox, integer id' => ['checkbox', [5], '5'];
        yield 'checkbox, empty element ignored' => ['checkbox', ['5', ''], '5'];
        yield 'checkbox, stored comma-separated form' => ['checkbox', '5,6', '5,6'];
        yield 'multiple select, one id' => ['multiple', ['6'], '6'];
        yield 'checkbox, nothing selected' => ['checkbox', [], ''];
        yield 'drop-down, id' => ['drop_down', '5', '5'];
        yield 'radio, integer id' => ['radio', 6, '6'];
        yield 'drop-down, nothing selected' => ['drop_down', '', ''];
    }

    public static function provideRefusedValues(): iterable
    {
        yield 'checkbox, repeated id in one element' => ['checkbox', ['5,5,5']];
        yield 'checkbox, two ids in one element' => ['checkbox', ['5,6']];
        yield 'checkbox, repeated id as string' => ['checkbox', '5,5'];
        yield 'checkbox, trailing characters' => ['checkbox', ['5x']];
        yield 'checkbox, trailing space' => ['checkbox', ['5 ']];
        yield 'checkbox, repeated elements' => ['checkbox', ['5', '5']];
        yield 'checkbox, repeated with leading zero' => ['checkbox', ['05', '5']];
        yield 'checkbox, negative id' => ['checkbox', ['-5']];
        yield 'checkbox, nested array' => ['checkbox', [['5']]];
        yield 'checkbox, unknown id' => ['checkbox', ['5', '999']];
        yield 'multiple select, repeated id in one element' => ['multiple', ['6,6']];
        yield 'drop-down, trailing characters' => ['drop_down', '5x'];
        yield 'drop-down, unknown id' => ['drop_down', '999'];
        yield 'drop-down, array' => ['drop_down', ['5']];
        yield 'radio, trailing space' => ['radio', '6 '];
    }

    private function createSubject(string $type): Subject
    {
        $option = $this->getMockBuilder(Mage_Catalog_Model_Product_Option::class)
            ->onlyMethods(['getOptionValuesByOptionId'])
            ->getMock();
        $option->setId(7)->setType($type)->setTitle('Extras')->setIsRequire(false);
        $option->method('getOptionValuesByOptionId')->willReturnCallback($this->lookUpValues(...));
        foreach (self::VALUES as $valueId => $price) {
            $value = new Mage_Catalog_Model_Product_Option_Value();
            $value->setId($valueId)->setPrice($price)->setPriceType('fixed')->setSku('SKU-' . $valueId)->setTitle('Value ' . $valueId);
            $option->addValue($value);
        }

        $subject = new Subject();
        $subject->setOption($option)->setProduct(Mage::getModel('catalog/product')->setStoreId(1));
        return $subject;
    }

    /**
     * Emulates "option_type_id IN (...)": MySQL casts each string to an integer the way (int) does.
     *
     * @return Varien_Data_Collection<Varien_Object>
     */
    private function lookUpValues(mixed $valueIds): Varien_Data_Collection
    {
        $collection = new Varien_Data_Collection();
        $found = [];
        foreach ((array) $valueIds as $valueId) {
            $valueId = is_scalar($valueId) ? (int) $valueId : 0;
            if (isset(self::VALUES[$valueId]) && !isset($found[$valueId])) {
                $found[$valueId] = true;
                $collection->addItem(new Varien_Object(['id' => $valueId]));
            }
        }

        return $collection;
    }
}
