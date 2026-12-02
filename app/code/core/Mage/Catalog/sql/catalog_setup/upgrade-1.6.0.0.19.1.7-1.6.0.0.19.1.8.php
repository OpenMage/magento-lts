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
 *
 * The index on store_id alone is then a prefix of it and is dropped. The store_id foreign key uses the new one.
 */

/** @var Mage_Catalog_Model_Resource_Setup $this */
$installer = $this;
$installer->startSetup();

$connection = $installer->getConnection();
$table      = $installer->getTable('core/url_rewrite');
$columns    = ['store_id', 'category_id'];

/**
 * @param  string[] $columns
 * @return string[] names of the non-unique indexes on exactly these columns, in this order
 */
$findIndexes = static function (array $columns) use ($connection, $table): array {
    $connection->resetDdlCache($table);
    $names = [];
    foreach ($connection->getIndexList($table) as $index) {
        if ($index['INDEX_TYPE'] === Varien_Db_Adapter_Interface::INDEX_TYPE_INDEX
            && array_map(strtolower(...), $index['COLUMNS_LIST']) === $columns
        ) {
            $names[] = $index['KEY_NAME'];
        }
    }

    return $names;
};

if ($findIndexes($columns) === []) {
    $connection->addIndex($table, $installer->getIdxName('core/url_rewrite', $columns), $columns);
}

// Only once the wider index is there, so the foreign key always has one to use
if ($findIndexes($columns) !== []) {
    foreach ($findIndexes(['store_id']) as $keyName) {
        $connection->dropIndex($table, $keyName);
    }
}

$installer->endSetup();
