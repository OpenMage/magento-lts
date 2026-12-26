<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Quote;

use PHPUnit\Framework\Attributes\Group;
use Mage_Core_Exception;
use Mage_Core_Model_Abstract;
use Mage_Core_Model_Resource_Db_Collection_Abstract;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use Mage_Sales_Model_Resource_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Quote\IdGuardTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * A quote, quote address or quote payment cannot be saved or deleted under another row's id once it is bound to its
 * own row, and is bound to whatever row it was last loaded from or saved to.
 */
final class IdGuardTest extends OpenMageTest
{
    use IdGuardTrait;

    /**
     * @param class-string<Mage_Core_Model_Abstract> $class
     */
    #[DataProvider('provideIdChanges')]
    #[Group('Model')]
    public function testSaveIsRefusedOnlyForAnotherRowsId(string $class, mixed $loadedId, mixed $savedId, bool $refused): void
    {
        $model = new $class();
        if ($loadedId !== null) {
            $model->setOrigData($model->getIdFieldName(), $loadedId);
        }

        $model->setId($savedId);

        if ($refused) {
            $this->expectException(Mage_Core_Exception::class);
        }

        self::validateIdUnchanged($model);
        self::assertFalse($refused);
    }

    /**
     * The check runs before the save does anything else.
     *
     * @param class-string<Mage_Core_Model_Abstract> $class
     */
    #[DataProvider('provideQuoteModels')]
    #[Group('Model')]
    public function testBeforeSaveRefusesAnotherRowsId(string $class): void
    {
        $model = new $class();
        $model->setOrigData($model->getIdFieldName(), '5');
        $model->setId('6');

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessageMatches('/cannot be saved or deleted under the ID of another/');
        (new ReflectionMethod($model, '_beforeSave'))->invoke($model);
    }

    /**
     * A delete, which removes the row of the current id, is refused for another row's id as well.
     *
     * @param class-string<Mage_Core_Model_Abstract> $class
     */
    #[DataProvider('provideQuoteModels')]
    #[Group('Model')]
    public function testBeforeDeleteRefusesAnotherRowsId(string $class): void
    {
        $model = new $class();
        $model->setOrigData($model->getIdFieldName(), '5');
        $model->setId('6');

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessageMatches('/cannot be saved or deleted under the ID of another/');
        (new ReflectionMethod($model, '_beforeDelete'))->invoke($model);
    }

    /**
     * A new object is bound to the row it was saved to.
     *
     * @param class-string<Mage_Core_Model_Abstract> $class
     */
    #[DataProvider('provideQuoteModels')]
    #[Group('Model')]
    public function testAfterSaveBindsNewObjectToItsRow(string $class): void
    {
        $model = new $class();
        $model->setId('7');
        (new ReflectionMethod($model, '_afterSave'))->invoke($model);

        self::assertSame('7', $model->getOrigData($model->getIdFieldName()));
    }

    /**
     * An instance that is loaded with another row is bound to that row before the load-time work runs, which may
     * save it (observers of the load events, the quote's recollection).
     *
     * @param class-string<Mage_Core_Model_Abstract> $class
     */
    #[DataProvider('provideQuoteModels')]
    #[Group('Model')]
    public function testAfterLoadBindsTheInstanceToTheLoadedRow(string $class): void
    {
        $model = new $class();
        $idField = $model->getIdFieldName();
        $model->setData([$idField => '5'])->setOrigData();

        // the resource sets the other row's data, then the model's _afterLoad() runs
        $model->setData([$idField => '6']);
        (new ReflectionMethod($model, '_afterLoad'))->invoke($model);

        self::assertSame('6', $model->getOrigData($idField));
        self::validateIdUnchanged($model);

        $model->setId('5');
        $this->expectException(Mage_Core_Exception::class);
        self::validateIdUnchanged($model);
    }

    /**
     * A quote instance reused to load another quote that is marked for recollection saves that quote while it is
     * loaded, through every load method, and is bound to it afterwards.
     */
    #[DataProvider('provideQuoteLoadMethods')]
    #[Group('Model')]
    public function testReusedQuoteSavesTheRecollectedQuoteItLoads(string $loadMethod, string $resourceMethod): void
    {
        $rows = [
            ['entity_id' => '5', 'customer_id' => '31', 'trigger_recollect' => '0'],
            ['entity_id' => '6', 'customer_id' => '31', 'trigger_recollect' => '1'],
        ];
        $loads = 0;

        $resource = $this->createMock(Mage_Sales_Model_Resource_Quote::class);
        $resource->method('getIdFieldName')->willReturn('entity_id');
        $resource->method($resourceMethod)->willReturnCallback(
            static function (Mage_Sales_Model_Quote $quote) use ($rows, &$loads, $resource) {
                $quote->setData($rows[$loads++]);
                return $resource;
            },
        );

        $quote = $this->getMockBuilder(Mage_Sales_Model_Quote::class)
            ->onlyMethods(['_getResource', 'getResource', 'collectTotals', 'save'])
            ->getMock();
        $quote->method('_getResource')->willReturn($resource);
        $quote->method('getResource')->willReturn($resource);
        $quote->method('collectTotals')->willReturnSelf();
        // The save of the recollected quote runs the guard of the real save
        $savedIds = [];
        $quote->expects(self::once())->method('save')->willReturnCallback(
            static function () use ($quote, &$savedIds) {
                self::validateIdUnchanged($quote);
                $savedIds[] = $quote->getId();
                return $quote;
            },
        );

        $load = static fn() => match ($loadMethod) {
            'load' => $quote->load(31),
            'loadByCustomer' => $quote->loadByCustomer(31),
            'loadActive' => $quote->loadActive(31),
            'loadByIdWithoutStore' => $quote->loadByIdWithoutStore(31),
            default => self::fail('Unknown load method ' . $loadMethod),
        };

        $load();
        self::assertSame('5', $quote->getOrigData('entity_id'));

        $load();
        self::assertSame(['6'], $savedIds);
        self::assertSame('6', $quote->getOrigData('entity_id'));
        self::assertSame(0, $quote->getTriggerRecollect());

        // and it cannot be moved back onto the first quote's row
        $quote->setId('5');
        $this->expectException(Mage_Core_Exception::class);
        self::validateIdUnchanged($quote);
    }

    /**
     * Objects that a collection loads are bound to their rows.
     *
     * @param class-string                           $collectionClass a quote resource collection
     * @param class-string<Mage_Core_Model_Abstract> $class
     */
    #[DataProvider('provideQuoteCollections')]
    #[Group('Model')]
    public function testCollectionItemsAreBoundToTheirRows(string $collectionClass, string $class): void
    {
        $item = new $class();
        $idField = $item->getIdFieldName();
        // as Varien_Data_Collection_Db::load() hydrates an item
        $item->addData([$idField => '9']);

        // without a database connection: only the model and resource names of the collection
        $collection = (new ReflectionClass($collectionClass))->newInstanceWithoutConstructor();
        (new ReflectionMethod($collection, '_construct'))->invoke($collection);
        (new ReflectionProperty(Mage_Core_Model_Resource_Db_Collection_Abstract::class, '_items'))
            ->setValue($collection, ['9' => $item]);
        (new ReflectionMethod($collection, '_afterLoad'))->invoke($collection);

        self::assertSame('9', $item->getOrigData($idField));
        $item->setId('10');
        $this->expectException(Mage_Core_Exception::class);
        self::validateIdUnchanged($item);
    }

    /**
     * Setting the quote's address copies the address data, not the other address's id or quote.
     */
    #[Group('Model')]
    public function testSetAddressKeepsTheQuotesOwnAddressRows(): void
    {
        $billing = new Mage_Sales_Model_Quote_Address();
        $billing->setData(['address_id' => '10', 'quote_id' => '680', 'address_type' => 'billing'])->setOrigData();
        $shipping = new Mage_Sales_Model_Quote_Address();
        $shipping->setData(['address_id' => '11', 'quote_id' => '680', 'address_type' => 'shipping'])->setOrigData();

        $quote = $this->getMockBuilder(Mage_Sales_Model_Quote::class)
            ->onlyMethods(['getBillingAddress', 'getShippingAddress'])
            ->getMock();
        $quote->method('getBillingAddress')->willReturn($billing);
        $quote->method('getShippingAddress')->willReturn($shipping);

        $other = new Mage_Sales_Model_Quote_Address();
        $other->setData(['address_id' => '2522', 'quote_id' => '649', 'city' => 'Springfield']);

        $quote->setBillingAddress($other);
        $quote->setShippingAddress($other);

        foreach ([[$billing, '10'], [$shipping, '11']] as [$address, $id]) {
            self::assertSame($id, $address->getId());
            self::assertSame('680', $address->getQuoteId());
            self::assertSame('Springfield', $address->getCity());
        }
    }

    private static function validateIdUnchanged(Mage_Core_Model_Abstract $model): void
    {
        (new ReflectionMethod($model, 'validateIdUnchanged'))->invoke($model);
    }
}
