<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Quote;

use Generator;
use Mage_Core_Model_Abstract;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Quote_Payment;
use Mage_Sales_Model_Resource_Quote_Address_Collection;
use Mage_Sales_Model_Resource_Quote_Collection;
use Mage_Sales_Model_Resource_Quote_Payment_Collection;

trait IdGuardTrait
{
    /**
     * Quote models whose rows other quotes must not be able to take over.
     *
     * @return Generator<string, array{class-string<Mage_Core_Model_Abstract>}>
     */
    public static function provideQuoteModels(): Generator
    {
        yield 'quote' => [Mage_Sales_Model_Quote::class];
        yield 'quote address' => [Mage_Sales_Model_Quote_Address::class];
        yield 'quote payment' => [Mage_Sales_Model_Quote_Payment::class];
    }

    /**
     * Model, id it was loaded with, id it is saved with, whether the save is refused.
     *
     * @return Generator<string, array{class-string<Mage_Core_Model_Abstract>, mixed, mixed, bool}>
     */
    public static function provideIdChanges(): Generator
    {
        foreach (self::provideQuoteModels() as $name => [$class]) {
            yield "{$name}: another row" => [$class, '5', '6', true];
            yield "{$name}: same row" => [$class, '5', '5', false];
            yield "{$name}: same row as int" => [$class, '5', 5, false];
            yield "{$name}: new object" => [$class, null, '6', false];
            yield "{$name}: saved as a new row" => [$class, '5', null, false];
        }
    }

    /**
     * Quote load method and the resource method it loads the row with.
     *
     * @return Generator<string, array{string, string}>
     */
    public static function provideQuoteLoadMethods(): Generator
    {
        yield 'load' => ['load', 'load'];
        yield 'loadByCustomer' => ['loadByCustomer', 'loadByCustomerId'];
        yield 'loadActive' => ['loadActive', 'loadActive'];
        yield 'loadByIdWithoutStore' => ['loadByIdWithoutStore', 'loadByIdWithoutStore'];
    }

    /**
     * Collection of a quote model, the model.
     *
     * @return Generator<string, array{class-string, class-string<Mage_Core_Model_Abstract>}>
     */
    public static function provideQuoteCollections(): Generator
    {
        yield 'quote' => [Mage_Sales_Model_Resource_Quote_Collection::class, Mage_Sales_Model_Quote::class];
        yield 'quote address' => [Mage_Sales_Model_Resource_Quote_Address_Collection::class, Mage_Sales_Model_Quote_Address::class];
        yield 'quote payment' => [Mage_Sales_Model_Resource_Quote_Payment_Collection::class, Mage_Sales_Model_Quote_Payment::class];
    }
}
