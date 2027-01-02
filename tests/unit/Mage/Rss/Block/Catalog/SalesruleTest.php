<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Rss\Block\Catalog;

use Mage;
use Mage_Rss_Block_Catalog_Salesrule as Subject;
use Mage_SalesRule_Model_Rule;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Rss\Block\Catalog\SalesruleTrait;
use PHPUnit\Framework\Attributes\Group;
use Varien_Db_Adapter_Pdo_Mysql;

final class SalesruleTest extends OpenMageTest
{
    use SalesruleTrait;

    #[Group('Block')]
    public function testFeedUsesRequestedStoreForCacheAndRuleTexts(): void
    {
        $adapter = Mage::getSingleton('core/resource')->getConnection('core_write');
        if (!$adapter instanceof Varien_Db_Adapter_Pdo_Mysql) {
            self::markTestSkipped('Needs a MySQL database connection.');
        }

        $store = Mage::app()->getDefaultStoreView();
        $id = (int) $store->getId();
        $request = Mage::app()->getRequest();
        $previousStore = $request->getParam('store_id');
        $previousGroup = $request->getParam('cid');
        $adapter->beginTransaction();
        try {
            $request->setParam('store_id', $id)->setParam('cid', 1);
            /** @var Mage_SalesRule_Model_Rule $rule */
            $rule = Mage::getModel('salesrule/rule');
            $rule->setData([
                'name' => 'Default RSS title',
                'description' => 'Default RSS description',
                'is_rss' => 1,
                'is_active' => 1,
                'website_ids' => [$store->getWebsiteId()],
                'customer_group_ids' => [1],
                'simple_action' => 'by_percent',
                'discount_amount' => 10,
                'store_texts' => [$id => ['name' => 'Localized RSS title', 'description' => '<b>Offer</b>']],
            ])->save();

            $block = new Subject();
            self::assertStringEndsWith("rss_catalog_salesrule_{$id}_1", $block->getCacheKey());
            $xml = $block->setCacheLifetime(null)->toHtml();
            self::assertStringContainsString('Localized RSS title', $xml);
            self::assertStringContainsString('&lt;b&gt;Offer&lt;/b&gt;', $xml);
            self::assertStringNotContainsString('Default RSS description', $xml);
        } finally {
            $request->setParam('store_id', $previousStore)->setParam('cid', $previousGroup);
            $adapter->rollBack();
        }
    }
}
