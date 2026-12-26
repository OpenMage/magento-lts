<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Model_Config;
use Mage_Core_Model_Website;
use Mage_Customer_Model_Config_Share;
use Mage_Customer_Model_Customer;
use Mage_Sales_Model_Observer as Subject;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\ObserverTrait;
use ReflectionProperty;
use Varien_Event;
use Varien_Event_Observer;

final class ObserverTest extends OpenMageTest
{
    use ObserverTrait;

    /**
     * With accounts shared by all websites, each website's quote of the customer gets the new group, and a website
     * without a quote does not save the quote of another website again.
     */
    #[Group('Model')]
    public function testCustomerSaveAfterUpdatesTheQuoteOfEachWebsiteSeparately(): void
    {
        $quoteClass = (new class extends Mage_Sales_Model_Quote {
            /** @var array<int, array<string, mixed>> active quote row of the customer per website id */
            public static array $rows = [];

            /** @var list<array{int, mixed, mixed}> instance, quote id and customer group of each save */
            public static array $saves = [];

            public function loadByCustomer($customer)
            {
                // Like the resource: the row is set only if the website has one
                $row = self::$rows[(int) $this->getWebsite()->getId()] ?? null;
                if ($row !== null) {
                    $this->setData($row);
                }

                $this->setOrigData();
                return $this;
            }

            public function collectTotals()
            {
                return $this;
            }

            public function save()
            {
                self::$saves[] = [spl_object_id($this), $this->getId(), $this->getCustomerGroupId()];
                return $this;
            }
        })::class;
        $quoteClass::$rows = [1 => ['entity_id' => '40', 'customer_group_id' => 1]];
        $quoteClass::$saves = [];

        // Mage::getModel('sales/quote') creates the test quote
        $config = Mage::getConfig();
        self::assertInstanceOf(Mage_Core_Model_Config::class, $config);
        $classNameCache = new ReflectionProperty($config, '_classNameCache');
        $previousClassNames = $classNameCache->getValue($config);
        $classNames = $previousClassNames;
        $classNames['global/models']['sales']['quote'] = $quoteClass;

        $websitesProperty = new ReflectionProperty(Mage::app(), '_websites');
        $previousWebsites = $websitesProperty->getValue(Mage::app());
        $websites = [];
        foreach ([1, 2] as $websiteId) {
            $websites[$websiteId] = (new Mage_Core_Model_Website())->setId($websiteId);
        }

        $share = $this->createPartialMock(Mage_Customer_Model_Config_Share::class, ['isWebsiteScope']);
        $share->method('isWebsiteScope')->willReturn(false);

        // the share config of the test, and no quote singleton of another test
        $previousRegistry = [];
        foreach (['_singleton/customer/config_share', '_singleton/sales/quote'] as $key) {
            $previousRegistry[$key] = Mage::registry($key);
            Mage::unregister($key);
        }

        Mage::register('_singleton/customer/config_share', $share);

        try {
            $classNameCache->setValue($config, $classNames);
            $websitesProperty->setValue(Mage::app(), $websites);

            $customer = new Mage_Customer_Model_Customer();
            $customer->setData(['entity_id' => 7, 'group_id' => 1])->setOrigData();
            $customer->setGroupId(2);

            $subject = new Subject();
            $subject->customerSaveAfter(new Varien_Event_Observer(['event' => new Varien_Event(['customer' => $customer])]));
        } finally {
            $classNameCache->setValue($config, $previousClassNames);
            $websitesProperty->setValue(Mage::app(), $previousWebsites);
            foreach ($previousRegistry as $key => $value) {
                Mage::unregister($key);
                if ($value !== null) {
                    Mage::register($key, $value);
                }
            }
        }

        self::assertCount(1, $quoteClass::$saves);
        self::assertSame('40', $quoteClass::$saves[0][1]);
        self::assertSame(2, $quoteClass::$saves[0][2]);
    }
}
