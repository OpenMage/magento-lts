<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use Mage;
use Mage_Bundle_Model_Option;
use Mage_Bundle_Model_Product_Type as Subject;
use Mage_Bundle_Model_Resource_Option_Collection;
use Mage_Bundle_Model_Resource_Selection_Collection;
use Mage_Catalog_Model_Product_Type_Abstract;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Bundle\Model\Product\TypeTrait;
use Varien_Object;

final class TypeTest extends OpenMageTest
{
    use TypeTrait;

    /**
     * Selections are loaded by id without a product filter, so the buy request can name a selection
     * of another bundle. It must be refused instead of being added to this bundle.
     *
     * @group Model
     */
    public function testPrepareForCartRefusesSelectionOfAnotherBundle(): void
    {
        $option = new Mage_Bundle_Model_Option();
        $option->setIdFieldName('option_id')->setId(1)->setRequired(0);

        $options = $this->createMock(Mage_Bundle_Model_Resource_Option_Collection::class);
        $options->method('getItems')->willReturn([1 => $option]);
        $options->method('getItemById')->willReturnCallback(fn(mixed $id) => (int) $id === 1 ? $option : null);
        $options->method('appendSelections')->willReturn([1 => $option]);

        // Selection 50 belongs to option 99 of another bundle
        $foreignSelection = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(20)->setSelectionId(50)->setOptionId(99)->setIsSalable(true);
        $selections = $this->createMock(Mage_Bundle_Model_Resource_Selection_Collection::class);
        $selections->method('getItems')->willReturn([$foreignSelection]);

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['getOptionsCollection', 'getSelectionsByIds'])
            ->getMock();
        $subject->method('getOptionsCollection')->willReturn($options);
        $subject->method('getSelectionsByIds')->willReturn($selections);

        $product = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(10)->setTypeId('bundle')->setStoreId(1);
        $product->setTypeInstance($subject, true);

        $result = $subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'bundle_option' => [1 => '50']]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame('Please specify product option(s).', $result);
    }

    /**
     * A selection posted under another option of the same bundle would satisfy that option's required check
     * without buying anything from it.
     *
     * @group Model
     */
    public function testPrepareForCartRefusesSelectionPostedUnderAnotherOption(): void
    {
        $requiredOption = new Mage_Bundle_Model_Option();
        $requiredOption->setIdFieldName('option_id')->setId(1)->setRequired(1);
        $otherOption = new Mage_Bundle_Model_Option();
        $otherOption->setIdFieldName('option_id')->setId(2)->setRequired(0);
        $bundleOptions = [1 => $requiredOption, 2 => $otherOption];

        $options = $this->createMock(Mage_Bundle_Model_Resource_Option_Collection::class);
        $options->method('getItems')->willReturn($bundleOptions);
        $options->method('getItemById')->willReturnCallback(fn(mixed $id) => $bundleOptions[(int) $id] ?? null);
        $options->method('appendSelections')->willReturn($bundleOptions);

        // Selection 50 belongs to option 2, but is posted for the required option 1
        $selection = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(20)->setSelectionId(50)->setOptionId(2)->setIsSalable(true);
        $selections = $this->createMock(Mage_Bundle_Model_Resource_Selection_Collection::class);
        $selections->method('getItems')->willReturn([$selection]);

        $subject = $this->getMockBuilder(Subject::class)
            ->onlyMethods(['getOptionsCollection', 'getSelectionsByIds'])
            ->getMock();
        $subject->method('getOptionsCollection')->willReturn($options);
        $subject->method('getSelectionsByIds')->willReturn($selections);

        $product = Mage::getModel('catalog/product')->setIdFieldName('entity_id')
            ->setId(10)->setTypeId('bundle')->setStoreId(1);
        $product->setTypeInstance($subject, true);

        $result = $subject->prepareForCartAdvanced(
            new Varien_Object(['qty' => 1, 'bundle_option' => [1 => '50']]),
            $product,
            Mage_Catalog_Model_Product_Type_Abstract::PROCESS_MODE_FULL,
        );

        self::assertSame('Please specify product option(s).', $result);
    }
}
