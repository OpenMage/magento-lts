<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Index core_url_rewrite on (store_id, category_id)
 *
 * Mage_Catalog_Model_Resource_Url::getStoreInvalidRewriteCategoryIds() looks up the rewrites of a store for one
 * category at a time. Without this index MySQL reads every rewrite of the store instead.
 * Stores that already added an index on exactly these columns keep it and get no second one.
 */

/** @var Mage_Catalog_Model_Resource_Setup $this */
$installer = $this;
$installer->startSetup();

$connection = $installer->getConnection();
$table      = $installer->getTable('core/url_rewrite');
$columns    = ['store_id', 'category_id'];

$hasIndex = false;
foreach ($connection->getIndexList($table) as $index) {
    if (array_map(strtolower(...), $index['COLUMNS_LIST']) === $columns) {
        $hasIndex = true;
        break;
    }
}

if (!$hasIndex) {
    $connection->addIndex($table, $installer->getIdxName('core/url_rewrite', $columns), $columns);
}

$installer->endSetup();
