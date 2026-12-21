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
 * category at a time. Without this index MySQL reads every rewrite of the store instead, which is slower than the
 * cleanup this index was added for. On a large core_url_rewrite, build the index before deploying the code: the
 * upgrade keeps an index that already exists on exactly these columns, whatever its name, and adds no second one.
 *
 * IDX_CORE_URL_REWRITE_STORE_ID stays. It is a prefix of this index, but it also returns a store's rewrites in
 * url_rewrite_id order, which the URL rewrite grid sorts by.
 */

/** @var Mage_Catalog_Model_Resource_Setup $this */
$installer = $this;
$installer->startSetup();

$connection = $installer->getConnection();
$table      = $installer->getTable('core/url_rewrite');
$columns    = ['store_id', 'category_id'];

$hasIndex = false;
foreach ($connection->getIndexList($table) as $index) {
    // A functional index has no column name for its expression
    if ($index['INDEX_TYPE'] === Varien_Db_Adapter_Interface::INDEX_TYPE_INDEX
        && !in_array(null, $index['COLUMNS_LIST'], true)
        && array_map(strtolower(...), $index['COLUMNS_LIST']) === $columns
    ) {
        $hasIndex = true;
        break;
    }
}

if (!$hasIndex) {
    $connection->addIndex($table, $installer->getIdxName('core/url_rewrite', $columns), $columns);
}

$installer->endSetup();
