<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Rule\Model;

use Generator;
use Mage;
use Mage_Core_Exception;
use Mage_Rule_Model_Abstract;
use Mage_Rule_Model_Resource_Rule_Collection_Abstract;
use Mage_SalesRule_Model_Rule;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Throwable;
use Varien_Db_Adapter_Pdo_Mysql;
use Varien_Object;

final class StoreTextTest extends OpenMageTest
{
    public static function provideRules(): Generator
    {
        yield 'shopping cart' => ['salesrule/rule'];
        yield 'catalog' => ['catalogrule/rule'];
    }

    #[DataProvider('provideRules')]
    #[Group('Model')]
    public function testStoreFieldsAreIndependentOfGlobalValuesAndLabels(string $alias): void
    {
        try {
            $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        } catch (Throwable $exception) {
            self::markTestSkipped('Needs a MySQL database connection. ' . $exception::class);
        }

        if (!$adapter instanceof Varien_Db_Adapter_Pdo_Mysql) {
            self::markTestSkipped('Needs a MySQL database connection.');
        }

        $store = Mage::app()->getDefaultStoreView();
        $id = (int) $store->getId();
        $adapter->beginTransaction();
        try {
            /** @var Mage_Rule_Model_Abstract $rule */
            $rule = Mage::getModel($alias);
            $rule->setData([
                'name' => 'Default',
                'description' => 'Global',
                'website_ids' => [$store->getWebsiteId()],
                'customer_group_ids' => [0],
                'simple_action' => 'by_percent',
                'discount_amount' => 10,
            ]);
            if ($rule instanceof Mage_SalesRule_Model_Rule) {
                $rule->setStoreLabels([$id => 'Discount']);
            }

            $rule->setStoreTexts([$id => ['name' => '0', 'description' => "Été\n10%"]])->save();
            $ruleId = $rule->getId();
            /** @var Mage_Rule_Model_Abstract $loaded */
            $loaded = Mage::getModel($alias);
            $loaded->load($ruleId);
            self::assertSame('Default', $loaded->getStoreName(0));
            self::assertSame('Global', $loaded->getStoreDescription(0));
            self::assertSame('0', $loaded->getStoreName($store));
            self::assertSame("Été\n10%", $loaded->getStoreDescription($store->getCode()));
            self::assertFalse($loaded->hasData('store_texts'));
            if ($loaded instanceof Mage_SalesRule_Model_Rule) {
                self::assertSame('Discount', $loaded->getStoreLabel($store));
            }

            $loaded->setData('name', 'Updated')->save();
            $loaded->setStoreTexts([$id => ['name' => ' ']])->save();
            self::assertSame('Updated', $loaded->getStoreName($id));
            self::assertSame("Été\n10%", $loaded->getStoreDescription($id));

            /** @var Mage_Rule_Model_Resource_Rule_Collection_Abstract<Mage_Rule_Model_Abstract> $collection */
            $collection = Mage::getResourceModel($alias . '_collection');
            $collection->addStoreTexts($id)->addStoreTexts($id)
                ->addFieldToFilter('rule_id', $ruleId)
                ->addFieldToFilter('name', 'Updated');
            /** @var Mage_Rule_Model_Abstract $item */
            $item = $collection->getFirstItem();
            self::assertSame('Updated', $item->getStoreName($id));
            self::assertSame('Global', $item->getData('description'));
            self::assertSame("Été\n10%", $item->getStoreDescription($id));

            $loaded->setStoreTexts([$id => ['description' => '']])->save();
            self::assertSame([], $loaded->getStoreTexts());
            self::assertSame('Global', $loaded->getStoreDescription($id));
        } finally {
            $adapter->rollBack();
        }
    }

    #[DataProvider('provideRules')]
    #[Group('Model')]
    public function testInvalidOverridesAreRejectedBeforeSaving(string $alias): void
    {
        /** @var Mage_Rule_Model_Abstract $rule */
        $rule = Mage::getModel($alias);
        $id = (int) Mage::app()->getDefaultStoreView()->getId();
        foreach ([
            'invalid',
            [0 => ['name' => 'Admin']],
            [-1 => ['name' => 'Unknown']],
            [$id => ['name' => ['invalid']]],
            [$id => ['price' => '10']],
            [$id => ['name' => str_repeat('é', 256)]],
            [$id => ['description' => str_repeat('é', 32768)]],
        ] as $invalid) {
            self::assertIsArray($rule->validateData(new Varien_Object(['store_texts' => $invalid])));
        }

        $valid = [$id => ['name' => str_repeat('é', 255)]];
        self::assertTrue($rule->validateData(new Varien_Object(['store_texts' => $valid])));
        $rule->setIsReadonly(true);
        self::assertIsArray($rule->validateData(new Varien_Object(['store_texts' => $valid])));
        $this->expectException(Mage_Core_Exception::class);
        $rule->setData('simple_action', 'by_percent')->setStoreTexts($valid)->save();
    }
}
